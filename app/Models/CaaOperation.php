<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CaaOperation extends Model
{
    use SoftDeletes;

    public const STATUS_UNDER_PROCESS = 'under_process';

    public const STATUS_FRESH_APPLICATION = 'fresh_application';

    public const PROCESS_HEARING_SCHEDULED = 'hearing_scheduled';

    public const PROCESS_HEARING_DONE = 'hearing_done';

    public const PROCESS_HEARING_NOT_ATTEND = 'hearing_not_attend';

    public const PROCESS_OATH_DOCUMENT_FORWARDED = 'oath_document_upload_forwarded_sp_sib';

    public const PROCESS_RECEIVED_FROM_SP = 'received_from_sp';

    public const PROCESS_RECEIVED_FROM_SIB = 'received_from_sib';

    public const PROCESS_SCRUTINIZED_SEND_BACK_DM = 'scrutinized_send_back_to_dm';

    public const PROCESS_GRANTED = 'granted';

    public const PROCESS_DEFICIENCY = 'deficiency';

    public const PROCESS_FRESH_ONLINE = 'online_submitted_appointment_scheduled_deficiency';

    protected $fillable = [
        'file_no',
        'form_section',
        'applicant_name',
        'address',
        'form_submission_date',
        'nationality',
        'date_of_birth',
        'mobile_number',
        'email_id',
        'file_status_raw',
        'status_group',
        'process_status',
        'allotted_userid',
        'allotted_username',
        'import_batch',
        'imported_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'form_submission_date' => 'date',
            'date_of_birth' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $operation): void {
            if ($operation->isForceDeleting()) {
                return;
            }

            // Free unique file_no so soft-deleted rows are ignored on re-import.
            if (filled($operation->file_no) && ! str_contains((string) $operation->file_no, '__deleted_')) {
                $operation->file_no = $operation->file_no.'__deleted_'.$operation->getKey();
                $operation->saveQuietly();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public static function statusGroupOptions(): array
    {
        return [
            self::STATUS_UNDER_PROCESS => 'Under Process',
            self::STATUS_FRESH_APPLICATION => 'Fresh Application',
        ];
    }

    /**
     * Detailed statuses available under "Under Process".
     *
     * @return array<string, string>
     */
    public static function underProcessStatusOptions(): array
    {
        return [
            self::PROCESS_HEARING_SCHEDULED => 'Hearing Scheduled',
            self::PROCESS_HEARING_DONE => 'Hearing Done',
            self::PROCESS_HEARING_NOT_ATTEND => 'Hearing Not Attend',
            self::PROCESS_OATH_DOCUMENT_FORWARDED => 'Oath/Document upload & forwarded to SP/SIB',
            self::PROCESS_RECEIVED_FROM_SP => 'Received from SP',
            self::PROCESS_RECEIVED_FROM_SIB => 'Received from SIB',
            self::PROCESS_SCRUTINIZED_SEND_BACK_DM => 'Scrutinized & send back to DM',
            self::PROCESS_GRANTED => 'Granted',
            self::PROCESS_DEFICIENCY => 'Deficiency',
        ];
    }

    /**
     * Detailed statuses available under "Fresh Application".
     *
     * @return array<string, string>
     */
    public static function freshApplicationStatusOptions(): array
    {
        return [
            self::PROCESS_FRESH_ONLINE => 'Online Submitted/Appointment Scheduled/Deficiency',
        ];
    }

    /**
     * Options shown in bulk File Status update.
     *
     * @return array<string, string>
     */
    public static function bulkStatusOptions(): array
    {
        return self::underProcessStatusOptions() + self::freshApplicationStatusOptions();
    }

    /**
     * @return array<string, string>
     */
    public static function allProcessStatusOptions(): array
    {
        return self::bulkStatusOptions();
    }

    public function statusGroupLabel(): string
    {
        return self::statusGroupOptions()[$this->status_group] ?? ucfirst(str_replace('_', ' ', (string) $this->status_group));
    }

    public function processStatusLabel(): string
    {
        if (! filled($this->process_status)) {
            return 'Not set';
        }

        return self::allProcessStatusOptions()[$this->process_status]
            ?? ucfirst(str_replace('_', ' ', (string) $this->process_status));
    }

    public function displayStatusLabel(): string
    {
        if (filled($this->process_status)) {
            return $this->processStatusLabel();
        }

        return $this->statusGroupLabel();
    }

    public function statusPillClass(): string
    {
        if (filled($this->process_status)) {
            return 'caa-pill--'.$this->process_status;
        }

        return 'caa-pill--'.$this->status_group;
    }

    /**
     * Inline SVG markup for a File Status icon by process/status key.
     */
    public static function statusIconSvg(string $key, string $class = 'caa-pill__icon'): string
    {
        $paths = match ($key) {
            self::PROCESS_HEARING_SCHEDULED => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
            self::PROCESS_HEARING_DONE => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            self::PROCESS_HEARING_NOT_ATTEND => '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
            self::PROCESS_OATH_DOCUMENT_FORWARDED => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/>',
            self::PROCESS_RECEIVED_FROM_SP, self::PROCESS_RECEIVED_FROM_SIB => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
            self::PROCESS_SCRUTINIZED_SEND_BACK_DM => '<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>',
            self::PROCESS_GRANTED => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            self::PROCESS_DEFICIENCY => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
            self::PROCESS_FRESH_ONLINE, self::STATUS_FRESH_APPLICATION => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
            default => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        };

        return '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
    }

    /**
     * Inline SVG markup for the File Status badge icon.
     */
    public function statusPillIconSvg(): string
    {
        $key = filled($this->process_status) ? (string) $this->process_status : (string) $this->status_group;

        return self::statusIconSvg($key);
    }

    public function isUnderProcess(): bool
    {
        return $this->status_group === self::STATUS_UNDER_PROCESS;
    }

    public function isFreshApplication(): bool
    {
        return $this->status_group === self::STATUS_FRESH_APPLICATION;
    }

    /**
     * Map a process_status value to its parent status_group.
     */
    public static function statusGroupForProcessStatus(string $processStatus): string
    {
        if (array_key_exists($processStatus, self::freshApplicationStatusOptions())) {
            return self::STATUS_FRESH_APPLICATION;
        }

        return self::STATUS_UNDER_PROCESS;
    }

    /**
     * Map raw CSV "File Status" into status_group + default process_status.
     *
     * @return array{status_group: string, process_status: ?string}
     */
    public static function mapFileStatus(string $rawStatus): array
    {
        $normalized = strtolower(trim($rawStatus));

        if (str_starts_with($normalized, 'fresh application')) {
            return [
                'status_group' => self::STATUS_FRESH_APPLICATION,
                'process_status' => self::PROCESS_FRESH_ONLINE,
            ];
        }

        if (str_starts_with($normalized, 'under process')) {
            return [
                'status_group' => self::STATUS_UNDER_PROCESS,
                'process_status' => null,
            ];
        }

        return [
            'status_group' => self::STATUS_UNDER_PROCESS,
            'process_status' => null,
        ];
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeStatusGroup(Builder $query, string $group): Builder
    {
        return $query->where('status_group', $group);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! filled($term)) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $inner) use ($like) {
            $inner->where('file_no', 'like', $like)
                ->orWhere('applicant_name', 'like', $like)
                ->orWhere('mobile_number', 'like', $like)
                ->orWhere('email_id', 'like', $like)
                ->orWhere('address', 'like', $like)
                ->orWhere('allotted_username', 'like', $like)
                ->orWhere('form_section', 'like', $like);
        });
    }

    public function scopeFileNos(Builder $query, ?string $rawFileNos): Builder
    {
        // Comma-separated File Nos from the text filter / OCR apply; also allow newlines/semicolons.
        $fileNos = collect(preg_split('/[,;\n\r|]+/', (string) $rawFileNos) ?: [])
            ->map(fn ($value) => preg_replace('/\s+/', '', trim((string) $value)))
            ->filter()
            ->unique()
            ->values();

        if ($fileNos->isEmpty()) {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($fileNos) {
            foreach ($fileNos as $fileNo) {
                $inner->orWhere('file_no', 'like', '%'.$fileNo.'%');
            }
        });
    }

    public function scopeProcessStatus(Builder $query, ?string $processStatus): Builder
    {
        if (! filled($processStatus)) {
            return $query;
        }

        if ($processStatus === 'not_set') {
            return $query->whereNull('process_status');
        }

        return $query->where('process_status', $processStatus);
    }

    public function scopeSubmittedBetween(Builder $query, ?string $fromDate, ?string $toDate): Builder
    {
        return $query
            ->when(filled($fromDate), fn (Builder $q) => $q->whereDate('form_submission_date', '>=', $fromDate))
            ->when(filled($toDate), fn (Builder $q) => $q->whereDate('form_submission_date', '<=', $toDate));
    }

    public function scopeAllottedTo(Builder $query, ?string $officerUserId): Builder
    {
        if (! filled($officerUserId)) {
            return $query;
        }

        return $query->where('allotted_userid', $officerUserId);
    }
}
