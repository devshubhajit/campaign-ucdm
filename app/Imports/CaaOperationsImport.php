<?php

namespace App\Imports;

use App\Models\CaaOperation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class CaaOperationsImport implements ToCollection, WithHeadingRow
{
    /**
     * Unique allotted officers discovered during this import.
     *
     * @var array<string, string>
     */
    private array $pendingOfficers = [];

    public function __construct(
        private int $importedBy,
        private string $importBatch,
        public array $errors = [],
        public int $imported = 0,
        public int $updated = 0,
        public int $skipped = 0,
        public int $officersCreated = 0,
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $fileNo = $this->getValue($row, ['file_no', 'file no', 'fileno']);
            $applicantName = $this->getValue($row, ['applicant_name', 'applicant name', 'applicantname']);

            if (! filled($fileNo) || ! filled($applicantName)) {
                $this->errors[] = "Row {$rowNumber}: File No. and Applicant Name are required.";
                $this->skipped++;

                continue;
            }

            $rawStatus = $this->getValue($row, ['file_status', 'file status', 'filestatus']) ?? '';
            $mapped = CaaOperation::mapFileStatus($rawStatus);
            $allottedUserId = $this->getValue($row, ['alloted_userid', 'allotted_userid', 'alloted userid', 'allotted userid']);
            $allottedUserName = $this->getValue($row, ['alloted_username', 'allotted_username', 'alloted username', 'allotted username']);

            $payload = [
                'form_section' => $this->getValue($row, [
                    'form_section',
                    'form/section',
                    'form section',
                    'formsection',
                    'form-section',
                ]),
                'applicant_name' => $applicantName,
                'address' => $this->getValue($row, ['address']),
                'form_submission_date' => $this->parseDate(
                    $this->getValue($row, ['form_submission_date', 'form submission date'])
                ),
                'nationality' => $this->getValue($row, ['nationality']),
                'date_of_birth' => $this->parseDate(
                    $this->getValue($row, ['date_of_birth', 'date of birth', 'dob'])
                ),
                'mobile_number' => $this->getValue($row, ['mobile_number', 'mobile number', 'mobile']),
                'email_id' => $this->getValue($row, ['email_id', 'email id', 'email']),
                'file_status_raw' => $rawStatus !== '' ? $rawStatus : null,
                'status_group' => $mapped['status_group'],
                'process_status' => $mapped['process_status'],
                'allotted_userid' => $allottedUserId,
                'allotted_username' => $allottedUserName,
                'import_batch' => $this->importBatch,
                'imported_by' => $this->importedBy,
            ];

            if (filled($allottedUserId)) {
                $this->pendingOfficers[$allottedUserId] = filled($allottedUserName)
                    ? $allottedUserName
                    : $allottedUserId;
            }

            $existing = CaaOperation::query()->where('file_no', $fileNo)->first();

            if ($existing) {
                // Keep manually set Under Process marks on re-import.
                if (
                    $mapped['status_group'] === CaaOperation::STATUS_UNDER_PROCESS
                    && filled($existing->process_status)
                    && array_key_exists($existing->process_status, CaaOperation::underProcessStatusOptions())
                ) {
                    $payload['process_status'] = $existing->process_status;
                }

                $payload['updated_by'] = $this->importedBy;
                $existing->update($payload);
                $this->updated++;

                continue;
            }

            $payload['file_no'] = $fileNo;
            CaaOperation::create($payload);
            $this->imported++;
        }

        $this->syncAllottedOfficers();
    }

    /**
     * Upsert Allotted Officers into users. Existing users keep their password.
     * Deleting CAA operation rows never removes these user accounts.
     */
    private function syncAllottedOfficers(): void
    {
        foreach ($this->pendingOfficers as $allottedUserId => $allottedUserName) {
            $existing = User::query()
                ->where('allotted_userid', $allottedUserId)
                ->first();

            if ($existing) {
                if (filled($allottedUserName) && $existing->name !== $allottedUserName) {
                    $existing->update(['name' => $allottedUserName]);
                }

                continue;
            }

            User::create([
                'name' => $allottedUserName,
                'email' => null,
                'allotted_userid' => $allottedUserId,
                // Cast as hashed on User model. Login uses allotted_userid.
                'password' => Str::password(16),
                'role' => User::ROLE_CAA_OFFICER,
                'status' => 'active',
                'department_id' => null,
            ]);

            $this->officersCreated++;
        }
    }

    private function parseDate(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim($value);

        $formats = [
            'd-m-Y',
            'd/m/Y',
            'd M Y',
            'j M Y',
            'Y-m-d',
            'm/d/Y',
        ];

        foreach ($formats as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $value);

                if ($parsed !== false && $parsed->format($format) === $value) {
                    return $parsed->format('Y-m-d');
                }

                if ($parsed !== false) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function getValue(Collection $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            $normalizedKey = $this->normalizeHeaderKey($key);

            foreach ($row as $rowKey => $value) {
                if ($value === null || trim((string) $value) === '') {
                    continue;
                }

                $normalizedRowKey = $this->normalizeHeaderKey((string) $rowKey);

                if ($normalizedRowKey === $normalizedKey) {
                    return trim((string) $value);
                }

                // Excel slug("Form/Section") => "formsection" (slash removed, no underscore).
                if ($this->compactHeaderKey($normalizedRowKey) === $this->compactHeaderKey($normalizedKey)) {
                    return trim((string) $value);
                }
            }
        }

        return null;
    }

    private function normalizeHeaderKey(string $key): string
    {
        return strtolower(str_replace([' ', '/', '.', '-'], ['_', '_', '', '_'], trim($key)));
    }

    private function compactHeaderKey(string $key): string
    {
        return str_replace('_', '', $key);
    }
}
