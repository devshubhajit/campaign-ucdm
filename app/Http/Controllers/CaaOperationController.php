<?php

namespace App\Http\Controllers;

use App\Imports\CaaOperationsImport;
use App\Models\CaaOperation;
use App\Models\Department;
use App\Models\User;
use App\Support\DateFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CaaOperationController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $filters = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'officer' => ['nullable', 'string', 'max:120'],
        ]);

        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;
        $officer = $user->isCaaOfficer()
            ? $user->caaAssignedUserid()
            : ($filters['officer'] ?? null);

        $base = CaaOperation::query()
            ->submittedBetween($fromDate, $toDate)
            ->allottedTo($officer);

        $underProcessTotal = (clone $base)->statusGroup(CaaOperation::STATUS_UNDER_PROCESS)->count();
        $freshApplicationTotal = (clone $base)->statusGroup(CaaOperation::STATUS_FRESH_APPLICATION)->count();
        $total = (clone $base)->count();

        $stats = [
            'total' => $total,
            'under_process' => $underProcessTotal,
            'fresh_application' => $freshApplicationTotal,
            'officers' => (int) (clone $base)
                ->whereNotNull('allotted_userid')
                ->where('allotted_userid', '!=', '')
                ->selectRaw('COUNT(DISTINCT allotted_userid) as aggregate')
                ->value('aggregate'),
        ];

        $processCounts = (clone $base)
            ->selectRaw('status_group, process_status, COUNT(*) as total')
            ->groupBy('status_group', 'process_status')
            ->get()
            ->groupBy(fn ($row) => ($row->process_status ?: 'not_set').'|'.$row->status_group);

        $statusColors = $this->processStatusColors();
        $processStatusBreakdown = [];

        foreach (CaaOperation::underProcessStatusOptions() as $key => $label) {
            $count = (int) optional($processCounts->get($key.'|'.CaaOperation::STATUS_UNDER_PROCESS)?->first())->total;
            $processStatusBreakdown[] = [
                'key' => $key,
                'group' => CaaOperation::STATUS_UNDER_PROCESS,
                'group_label' => 'Under Process',
                'label' => $label,
                'total' => $count,
                'percent' => $this->percentOf($count, $total),
                'color' => $statusColors[$key] ?? '#0f766e',
            ];
        }

        $underProcessNotSet = (int) optional(
            $processCounts->get('not_set|'.CaaOperation::STATUS_UNDER_PROCESS)?->first()
        )->total;
        if ($underProcessNotSet > 0) {
            $processStatusBreakdown[] = [
                'key' => 'not_set',
                'group' => CaaOperation::STATUS_UNDER_PROCESS,
                'group_label' => 'Under Process',
                'label' => 'Under Process (Not set)',
                'total' => $underProcessNotSet,
                'percent' => $this->percentOf($underProcessNotSet, $total),
                'color' => $statusColors['not_set'],
            ];
        }

        foreach (CaaOperation::freshApplicationStatusOptions() as $key => $label) {
            $count = (int) optional($processCounts->get($key.'|'.CaaOperation::STATUS_FRESH_APPLICATION)?->first())->total;
            $processStatusBreakdown[] = [
                'key' => $key,
                'group' => CaaOperation::STATUS_FRESH_APPLICATION,
                'group_label' => 'Fresh Application',
                'label' => $label,
                'total' => $count,
                'percent' => $this->percentOf($count, $total),
                'color' => $statusColors[$key] ?? '#1d4ed8',
            ];
        }

        $groupBreakdown = [
            [
                'group' => CaaOperation::STATUS_UNDER_PROCESS,
                'label' => 'Under Process',
                'total' => $underProcessTotal,
                'percent' => $this->percentOf($underProcessTotal, $total),
                'color' => $statusColors['under_process'],
            ],
            [
                'group' => CaaOperation::STATUS_FRESH_APPLICATION,
                'label' => 'Fresh Application',
                'total' => $freshApplicationTotal,
                'percent' => $this->percentOf($freshApplicationTotal, $total),
                'color' => $statusColors['fresh_application'],
            ],
        ];

        $officerOptions = $user->isCaaOfficer()
            ? collect()
            : CaaOperation::query()
                ->select('allotted_userid', 'allotted_username')
                ->whereNotNull('allotted_userid')
                ->where('allotted_userid', '!=', '')
                ->groupBy('allotted_userid', 'allotted_username')
                ->orderBy('allotted_username')
                ->get();

        $filterQuery = array_filter([
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'officer' => $user->isCaaOfficer() ? null : $officer,
        ], fn ($value) => filled($value));

        $chartStatuses = collect($processStatusBreakdown)
            ->filter(fn (array $row) => $row['total'] > 0)
            ->values()
            ->all();

        return view('caa-operations.dashboard', [
            'stats' => $stats,
            'groupBreakdown' => $groupBreakdown,
            'processStatusBreakdown' => $processStatusBreakdown,
            'chartData' => [
                'groups' => $groupBreakdown,
                'statuses' => $chartStatuses !== [] ? $chartStatuses : $processStatusBreakdown,
            ],
            'officerOptions' => $officerOptions,
            'filters' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'officer' => $officer,
            ],
            'filterQuery' => $filterQuery,
            'hasFilters' => filled($fromDate) || filled($toDate) || (! $user->isCaaOfficer() && filled($officer)),
            'canManage' => $user->canManageCaaOperations(),
            'isCaaOfficer' => $user->isCaaOfficer(),
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $tab = $this->normalizeTab($request->input('tab', 'all'));
        $filters = $this->indexFilters($request);
        $filteredQuery = $this->filteredRecordsQuery($tab, $filters, $user);

        $records = (clone $filteredQuery)
            ->latest('id')
            ->paginate($request->integer('per_page', 25))
            ->withQueryString();

        $baseCounts = $this->recordsForUser(CaaOperation::query(), $user);
        $counts = [
            'all' => (clone $baseCounts)->count(),
            'under_process' => (clone $baseCounts)->statusGroup(CaaOperation::STATUS_UNDER_PROCESS)->count(),
            'fresh_application' => (clone $baseCounts)->statusGroup(CaaOperation::STATUS_FRESH_APPLICATION)->count(),
        ];

        $officerOptions = $user->isCaaOfficer()
            ? collect()
            : CaaOperation::query()
                ->select('allotted_userid', 'allotted_username')
                ->whereNotNull('allotted_userid')
                ->where('allotted_userid', '!=', '')
                ->groupBy('allotted_userid', 'allotted_username')
                ->orderBy('allotted_username')
                ->get();

        return view('caa-operations.index', [
            'records' => $records,
            'tab' => $tab,
            'counts' => $counts,
            'filters' => $filters,
            'filteredTotal' => (clone $filteredQuery)->count(),
            'officerOptions' => $officerOptions,
            'statusGroups' => CaaOperation::statusGroupOptions(),
            'bulkStatusOptions' => CaaOperation::bulkStatusOptions(),
            'underProcessStatuses' => CaaOperation::underProcessStatusOptions(),
            'freshApplicationStatuses' => CaaOperation::freshApplicationStatusOptions(),
            'processStatusFilterOptions' => CaaOperation::underProcessStatusOptions()
                + ['not_set' => 'Under Process (Not set)']
                + CaaOperation::freshApplicationStatusOptions(),
            'hasFilters' => filled($filters['file_nos'])
                || filled($filters['from_date'])
                || filled($filters['to_date'])
                || (! $user->isCaaOfficer() && filled($filters['officer']))
                || filled($filters['process_status']),
            'canManage' => $user->canManageCaaOperations(),
            'canUpdateStatus' => $user->canUpdateCaaStatus(),
            'isCaaOfficer' => $user->isCaaOfficer(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $tab = $this->normalizeTab($request->input('tab', 'all'));
        $filters = $this->indexFilters($request);
        $query = $this->filteredRecordsQuery($tab, $filters, $user);

        $filename = 'caa-operations-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');

            // UTF-8 BOM keeps names and special characters readable in Excel.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'File No.',
                'Form / Section',
                'Applicant Name',
                'Address',
                'Form Submission Date',
                'Nationality',
                'Date of Birth',
                'Mobile Number',
                'Email Id',
                'File Status',
                'Alloted Userid',
                'Alloted UserName',
            ]);

            $query->chunkById(500, function ($records) use ($output) {
                foreach ($records as $record) {
                    /** @var CaaOperation $record */
                    fputcsv($output, [
                        $this->csvValue($record->file_no),
                        $this->csvValue($record->form_section),
                        $this->csvValue($record->applicant_name),
                        $this->csvValue($record->address),
                        $record->form_submission_date ? DateFormat::date($record->form_submission_date) : '',
                        $this->csvValue($record->nationality),
                        $record->date_of_birth ? DateFormat::date($record->date_of_birth) : '',
                        $this->csvValue($record->mobile_number),
                        $this->csvValue($record->email_id),
                        $this->csvValue($record->displayStatusLabel()),
                        $this->csvValue($record->allotted_userid),
                        $this->csvValue($record->allotted_username),
                    ]);
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function officers(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);
        abort_if($user->isCaaOfficer(), 403);

        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status');
        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = null;
        }

        $officers = User::query()
            ->with('department:id,name,status')
            ->where('role', User::ROLE_CAA_OFFICER)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('allotted_userid', 'like', $like);
                });
            })
            ->when(filled($status), fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25))
            ->withQueryString();

        $userIds = $officers->getCollection()
            ->pluck('allotted_userid')
            ->filter()
            ->unique()
            ->values();

        $fileStats = $userIds->isEmpty()
            ? collect()
            : CaaOperation::query()
                ->selectRaw('allotted_userid, COUNT(*) as total_files')
                ->selectRaw('SUM(CASE WHEN status_group = ? THEN 1 ELSE 0 END) as under_process_count', [CaaOperation::STATUS_UNDER_PROCESS])
                ->selectRaw('SUM(CASE WHEN status_group = ? THEN 1 ELSE 0 END) as fresh_application_count', [CaaOperation::STATUS_FRESH_APPLICATION])
                ->whereIn('allotted_userid', $userIds)
                ->groupBy('allotted_userid')
                ->get()
                ->keyBy('allotted_userid');

        return view('caa-operations.officers', [
            'officers' => $officers,
            'fileStats' => $fileStats,
            'departments' => $this->officerDepartments(),
            'filters' => [
                'q' => $search !== '' ? $search : null,
                'status' => $status,
            ],
            'hasFilters' => $search !== '' || filled($status),
            'canManage' => $user->canManageCaaOperations(),
        ]);
    }

    public function storeOfficer(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $this->validateCaaOfficer($request);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'allotted_userid' => $validated['allotted_userid'],
            'password' => $validated['password'],
            'role' => User::ROLE_CAA_OFFICER,
            'status' => $validated['status'],
            'department_id' => $validated['department_id'] ?? null,
        ]);

        return redirect()
            ->route('caa-operations.officers')
            ->with('success', 'CAA officer created successfully.')
            ->with('success_title', 'Officer Created');
    }

    public function updateOfficer(Request $request, User $officer): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $this->ensureCaaOfficer($officer);

        $validated = $this->validateCaaOfficer($request, $officer);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'allotted_userid' => $validated['allotted_userid'],
            'role' => User::ROLE_CAA_OFFICER,
            'status' => $validated['status'],
            'department_id' => $validated['department_id'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $previousUserId = $officer->allotted_userid;
        $shouldSyncFiles = filled($previousUserId) && (
            $previousUserId !== $validated['allotted_userid']
            || $officer->name !== $validated['name']
        );

        $officer->update($payload);

        // Keep CAA allotment labels in sync when userid/name changes.
        if ($shouldSyncFiles) {
            CaaOperation::query()
                ->where('allotted_userid', $previousUserId)
                ->update([
                    'allotted_userid' => $validated['allotted_userid'],
                    'allotted_username' => $validated['name'],
                ]);
        }

        return redirect()
            ->route('caa-operations.officers')
            ->with('success', 'CAA officer updated successfully.')
            ->with('success_title', 'Officer Updated');
    }

    public function destroyOfficer(Request $request, User $officer): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $this->ensureCaaOfficer($officer);

        if ($request->user()?->is($officer)) {
            return redirect()
                ->route('caa-operations.officers')
                ->with('error', 'You cannot delete your own officer account.');
        }

        $name = $officer->name;
        // Soft-delete the officer login only — CAA operation records are kept.
        $officer->delete();

        return redirect()
            ->route('caa-operations.officers')
            ->with('success', "Deleted CAA officer “{$name}”. CAA file records were not removed.")
            ->with('success_title', 'Officer Deleted');
    }

    public function import(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $request->validate([
            'sheet' => 'required|file|mimes:csv,txt,xlsx,xls|max:20480',
        ], [
            'sheet.required' => 'Please choose a CAA report sheet to import.',
            'sheet.mimes' => 'The sheet must be a CSV or Excel file.',
        ]);

        $batch = 'CAA_'.now(DateFormat::TIMEZONE)->format('Ymd_His');
        $import = new CaaOperationsImport($user->id, $batch);

        Excel::import($import, $request->file('sheet'));

        $totalHandled = $import->imported + $import->updated;

        if ($totalHandled > 0) {
            $parts = [];
            if ($import->imported > 0) {
                $parts[] = "{$import->imported} new";
            }
            if ($import->updated > 0) {
                $parts[] = "{$import->updated} updated";
            }
            if ($import->skipped > 0) {
                $parts[] = "{$import->skipped} skipped";
            }
            if ($import->officersCreated > 0) {
                $parts[] = "{$import->officersCreated} allotted officer".($import->officersCreated === 1 ? '' : 's').' added';
            }

            return redirect()
                ->route('caa-operations.index')
                ->with('success', 'CAA sheet imported: '.implode(', ', $parts).'.')
                ->with('success_title', 'Import Successful');
        }

        $warning = $import->errors[0]
            ?? 'No valid rows were imported. Check that the sheet has File No., Applicant Name, and File Status columns.';

        return redirect()
            ->route('caa-operations.index')
            ->with('warning', $warning)
            ->with('warning_title', 'Import Warning');
    }

    public function destroy(Request $request, CaaOperation $caaOperation): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $this->ensureRecordAccessible($user, $caaOperation);

        $fileNo = $caaOperation->file_no;
        // Soft-delete the CAA record — allotted officer users are kept.
        $caaOperation->delete();

        return redirect()
            ->route('caa-operations.index', $this->indexRedirectParams($request))
            ->with('success', "Removed file {$fileNo} from CAA Operation.")
            ->with('success_title', 'Record Deleted');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $targetQuery = $this->resolveBulkTargetQuery($request);
        // Soft-delete via models so unique keys are freed and rows stay hidden everywhere.
        $deleted = 0;
        (clone $targetQuery)->orderBy('id')->chunkById(100, function ($records) use (&$deleted) {
            foreach ($records as $record) {
                $record->delete();
                $deleted++;
            }
        });

        return redirect()
            ->route('caa-operations.index', $this->indexRedirectParams($request))
            ->with('success', "Deleted {$deleted} selected CAA record".($deleted === 1 ? '' : 's').'.')
            ->with('success_title', 'Records Deleted');
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanUpdateStatus($user);

        $validated = $request->validate([
            'process_status' => ['required', Rule::in(array_keys(CaaOperation::bulkStatusOptions()))],
            'select_all' => ['nullable', 'in:0,1'],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'distinct', 'exists:caa_operations,id'],
            'tab' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:255'],
            'file_nos' => ['nullable', 'string', 'max:5000'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'officer' => ['nullable', 'string', 'max:120'],
            'filter_process_status' => ['nullable', 'string'],
        ]);

        $processStatus = $validated['process_status'];
        $statusGroup = CaaOperation::statusGroupForProcessStatus($processStatus);
        $label = CaaOperation::bulkStatusOptions()[$processStatus];

        $targetQuery = $this->resolveBulkTargetQuery($request);
        $updated = (clone $targetQuery)->update([
            'status_group' => $statusGroup,
            'process_status' => $processStatus,
            'file_status_raw' => $label,
            'updated_by' => $user->id,
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('caa-operations.index', $this->indexRedirectParams($request))
            ->with('success', "Updated File Status to “{$label}” for {$updated} record".($updated === 1 ? '' : 's').'.')
            ->with('success_title', 'Status Updated');
    }

    private function ensureCanAccess(?User $user): void
    {
        abort_unless($user?->canAccessCaaOperations(), 403);
    }

    private function ensureCanManage(?User $user): void
    {
        abort_unless($user?->canManageCaaOperations(), 403);
    }

    private function ensureCanUpdateStatus(?User $user): void
    {
        abort_unless($user?->canUpdateCaaStatus(), 403);
    }

    private function ensureCaaOfficer(User $officer): void
    {
        abort_unless($officer->isCaaOfficer(), 404);
    }

    /**
     * @return array{name: string, email: ?string, allotted_userid: string, department_id: ?int, status: string, password?: string}
     */
    private function validateCaaOfficer(Request $request, ?User $officer = null): array
    {
        $isEdit = $officer !== null;

        $request->merge([
            'email' => filled($request->input('email'))
                ? strtolower(trim((string) $request->input('email')))
                : null,
            'allotted_userid' => trim((string) $request->input('allotted_userid', '')),
            'department_id' => filled($request->input('department_id'))
                ? $request->integer('department_id')
                : null,
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'allotted_userid' => [
                'required',
                'string',
                'max:120',
                Rule::unique('users', 'allotted_userid')->ignore($officer?->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($officer?->id),
            ],
            'department_id' => ['nullable', 'exists:departments,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => [
                $isEdit ? 'nullable' : 'required',
                'confirmed',
                Password::defaults(),
            ],
        ], [
            'allotted_userid.required' => 'Username (Allotted Userid) is required.',
            'allotted_userid.unique' => 'This username is already assigned to another officer.',
        ]);
    }

    /**
     * @return Collection<int, Department>
     */
    private function officerDepartments(): Collection
    {
        return Department::query()
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    private function normalizeTab(mixed $tab): string
    {
        $tab = is_string($tab) ? $tab : 'all';

        return in_array($tab, ['all', 'under_process', 'fresh_application'], true) ? $tab : 'all';
    }

    /**
     * @return array{q: ?string, file_nos: ?string, from_date: ?string, to_date: ?string, officer: ?string, process_status: ?string}
     */
    private function indexFilters(Request $request): array
    {
        $allowedProcessStatuses = array_merge(
            array_keys(CaaOperation::allProcessStatusOptions()),
            ['not_set']
        );

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'file_nos' => ['nullable', 'string', 'max:5000'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'officer' => ['nullable', 'string', 'max:120'],
            'process_status' => ['nullable', 'string'],
            'filter_process_status' => ['nullable', 'string', Rule::in($allowedProcessStatuses)],
        ]);

        // GET list uses process_status. Bulk/delete forms use filter_process_status
        // so it does not clash with the bulk Update Status field named process_status.
        $processStatus = $validated['filter_process_status']
            ?? ($request->isMethod('GET') ? ($validated['process_status'] ?? null) : null);

        if (filled($processStatus) && ! in_array($processStatus, $allowedProcessStatuses, true)) {
            $processStatus = null;
        }

        $officer = $validated['officer'] ?? null;
        if ($request->user()?->isCaaOfficer()) {
            $officer = $request->user()->caaAssignedUserid();
        }

        return [
            'q' => $validated['q'] ?? null,
            'file_nos' => $validated['file_nos'] ?? null,
            'from_date' => $validated['from_date'] ?? null,
            'to_date' => $validated['to_date'] ?? null,
            'officer' => $officer,
            'process_status' => $processStatus,
        ];
    }

    /**
     * @param  array{q: ?string, file_nos: ?string, from_date: ?string, to_date: ?string, officer: ?string, process_status: ?string}  $filters
     */
    private function filteredRecordsQuery(string $tab, array $filters, ?User $user = null): Builder
    {
        $query = CaaOperation::query()
            ->when(
                $tab === 'under_process',
                fn ($query) => $query->statusGroup(CaaOperation::STATUS_UNDER_PROCESS)
            )
            ->when(
                $tab === 'fresh_application',
                fn ($query) => $query->statusGroup(CaaOperation::STATUS_FRESH_APPLICATION)
            )
            ->search($filters['q'] ?? null)
            ->fileNos($filters['file_nos'] ?? null)
            ->submittedBetween($filters['from_date'] ?? null, $filters['to_date'] ?? null)
            ->allottedTo($filters['officer'] ?? null)
            ->processStatus($filters['process_status'] ?? null);

        return $this->recordsForUser($query, $user);
    }

    private function recordsForUser(Builder $query, ?User $user): Builder
    {
        if (! $user?->isCaaOfficer()) {
            return $query;
        }

        $assignedUserid = $user->caaAssignedUserid();

        if (! filled($assignedUserid)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('allotted_userid', $assignedUserid);
    }

    private function ensureRecordAccessible(?User $user, CaaOperation $record): void
    {
        if (! $user?->isCaaOfficer()) {
            return;
        }

        abort_unless(
            filled($user->caaAssignedUserid())
            && $record->allotted_userid === $user->caaAssignedUserid(),
            403
        );
    }

    private function resolveBulkTargetQuery(Request $request): Builder
    {
        $selectAll = $request->boolean('select_all');
        $user = $request->user();

        if ($selectAll) {
            return $this->filteredRecordsQuery(
                $this->normalizeTab($request->input('tab', 'all')),
                $this->indexFilters($request),
                $user
            );
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct', 'exists:caa_operations,id'],
        ]);

        return $this->recordsForUser(
            CaaOperation::query()->whereIn('id', $validated['ids']),
            $user
        );
    }

    /**
     * @return array<string, string>
     */
    private function indexRedirectParams(Request $request): array
    {
        $params = $request->only(['tab', 'q', 'file_nos', 'from_date', 'to_date', 'officer']);

        $processStatus = $request->input('filter_process_status');
        if (! filled($processStatus) && $request->isMethod('GET')) {
            $processStatus = $request->input('process_status');
        }
        if (filled($processStatus)) {
            $params['process_status'] = $processStatus;
        }

        return array_filter($params, fn ($value) => filled($value));
    }

    private function csvValue(mixed $value): string
    {
        $value = (string) ($value ?? '');

        // Prevent spreadsheet applications from evaluating user-entered formulas.
        if (preg_match('/^[=\-+@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function percentOf(int $part, int $whole): float
    {
        if ($whole <= 0) {
            return 0.0;
        }

        return round(($part / $whole) * 100, 1);
    }

    /**
     * @return array<string, string>
     */
    private function processStatusColors(): array
    {
        return [
            'under_process' => '#0f766e',
            'fresh_application' => '#1d4ed8',
            CaaOperation::PROCESS_HEARING_SCHEDULED => '#3730a3',
            CaaOperation::PROCESS_HEARING_DONE => '#047857',
            CaaOperation::PROCESS_HEARING_NOT_ATTEND => '#b91c1c',
            CaaOperation::PROCESS_OATH_DOCUMENT_FORWARDED => '#6b21a8',
            CaaOperation::PROCESS_RECEIVED_FROM_SP => '#0e7490',
            CaaOperation::PROCESS_RECEIVED_FROM_SIB => '#4338ca',
            CaaOperation::PROCESS_SCRUTINIZED_SEND_BACK_DM => '#b45309',
            CaaOperation::PROCESS_GRANTED => '#15803d',
            CaaOperation::PROCESS_DEFICIENCY => '#c2410c',
            CaaOperation::PROCESS_FRESH_ONLINE => '#1d4ed8',
            'not_set' => '#64748b',
        ];
    }
}
