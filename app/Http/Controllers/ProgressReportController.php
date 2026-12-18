<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\DepartmentParameter;
use App\Models\ProgressReportActivity;
use App\Models\ProgressReportEntry;
use App\Models\ProgressReportValue;
use App\Models\User;
use App\Support\DateFormat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProgressReportController extends Controller
{
    /** Upper bound on rows rendered into a single exported PDF. */
    private const PDF_MAX_ENTRIES = 300;

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $canManage = $user->canManageProgressReports();
        $isAdminViewer = $user->canViewAllProgressReports();
        $isAdditionalAccount = $user->isAdditionalAccount();

        $entries = $this->filteredEntriesQuery($request, $user)
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        $needsDepartment = $isAdditionalAccount && ! $user->department_id;

        return view('progress-reports.index', [
            'entries' => $entries,
            'department' => $user->department,
            'isAdditionalAccount' => $isAdditionalAccount,
            'isAdminViewer' => $isAdminViewer,
            'canManage' => $canManage,
            'needsDepartment' => $needsDepartment,
            'departments' => $isAdminViewer
                ? Department::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'submitters' => $isAdminViewer
                ? User::query()
                    ->where('role', User::ROLE_ADDITIONAL_ACCOUNT)
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
            'hasFilters' => $request->filled('q')
                || $request->filled('department_id')
                || $request->filled('user_id')
                || $request->filled('entry_date_from')
                || $request->filled('entry_date_to'),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $isAdminViewer = $user->canViewAllProgressReports();

        $query = $this->filteredEntriesQuery($request, $user);
        $matchedTotal = (clone $query)->count();

        $entries = $query
            ->with(['values.parameter'])
            ->limit(self::PDF_MAX_ENTRIES)
            ->get();

        $parametersByDepartment = [];
        foreach ($entries->pluck('department_id')->filter()->unique() as $departmentId) {
            $parametersByDepartment[(int) $departmentId] = $this->activeParameters((int) $departmentId);
        }

        $dates = $entries->pluck('entry_date')->filter()->sort()->values();

        return $this->streamPdf('progress-reports.pdf.report', [
            'entries' => $entries,
            'parametersByDepartment' => $parametersByDepartment,
            'isAdminViewer' => $isAdminViewer,
            'matchedTotal' => $matchedTotal,
            'isTruncated' => $matchedTotal > $entries->count(),
            'maxEntries' => self::PDF_MAX_ENTRIES,
            'departmentCount' => $entries->pluck('department_id')->filter()->unique()->count(),
            'contributorCount' => $entries->pluck('user_id')->filter()->unique()->count(),
            'dayCount' => $dates->map(fn ($date) => $date->toDateString())->unique()->count(),
            'rangeFrom' => $dates->first(),
            'rangeTo' => $dates->last(),
            'filters' => $this->appliedFilterSummary($request, $user),
            'scopeLabel' => $isAdminViewer
                ? 'All departments'
                : ($user->department?->name ?? 'My submissions'),
            'generatedBy' => $user->name,
            'generatedAt' => DateFormat::dateTime(now()),
        ], 'progress-report-'.now()->timezone(DateFormat::TIMEZONE)->format('Y-m-d-His').'.pdf');
    }

    public function downloadPdf(Request $request, ProgressReportEntry $progressReport): Response
    {
        $user = $request->user();
        $this->ensureCanAccess($user);
        $this->ensureCanViewEntry($user, $progressReport);

        $progressReport->load(['department', 'user', 'creator', 'updater', 'values.parameter']);

        $slug = str($progressReport->department?->name ?? 'progress-report')->slug();

        return $this->streamPdf('progress-reports.pdf.entry', [
            'entry' => $progressReport,
            'parameters' => $this->activeParameters((int) $progressReport->department_id),
            'valuesByKey' => $progressReport->values->keyBy('field_key'),
            'generatedBy' => $user->name,
            'generatedAt' => DateFormat::dateTime(now()),
        ], $slug.'-'.optional($progressReport->entry_date)?->format('Y-m-d').'.pdf');
    }

    /**
     * Render a PDF view and stamp the shared footer rule, credit line and page
     * numbers onto every page — dompdf has no CSS page counter of its own.
     *
     * @param  array<string, mixed>  $data
     */
    private function streamPdf(string $view, array $data, string $filename): Response
    {
        $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'portrait');
        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $fontMetrics = $dompdf->getFontMetrics();
        $font = $fontMetrics->getFont('DejaVu Sans', 'normal');

        $size = 6.5;
        $marginX = 25.5; // 34px page margin from the PDF layout, in points
        $ruleY = $canvas->get_height() - 42;
        $textY = $ruleY + 7;

        $canvas->line($marginX, $ruleY, $canvas->get_width() - $marginX, $ruleY, [0.886, 0.91, 0.941], 0.6);

        $canvas->page_text(
            $marginX,
            $textY,
            'Campaign Finder · Generated by '.$data['generatedBy'].' · Confidential, for internal use only',
            $font,
            $size,
            [0.58, 0.64, 0.72]
        );

        $pageLabelWidth = $fontMetrics->getTextWidth('Page 88 of 88', $font, $size);
        $canvas->page_text(
            $canvas->get_width() - $marginX - $pageLabelWidth,
            $textY,
            'Page {PAGE_NUM} of {PAGE_COUNT}',
            $font,
            $size,
            [0.39, 0.45, 0.55]
        );

        return $pdf->download($filename);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        if ($user->isAdditionalAccount()) {
            $department = $user->department;
            if (! $department) {
                return redirect()
                    ->route('progress-reports.index')
                    ->with('error', 'No department is assigned to your account. Please contact the administrator.');
            }

            $parameters = $this->activeParameters($department->id);
            if ($parameters->isEmpty()) {
                return redirect()
                    ->route('progress-reports.index')
                    ->with('error', 'No active form fields are configured for your department yet.');
            }

            return view('progress-reports.form', [
                'entry' => new ProgressReportEntry([
                    'entry_date' => DateFormat::inputDate(today()),
                    'department_id' => $department->id,
                    'user_id' => $user->id,
                ]),
                'department' => $department,
                'parameters' => $parameters,
                'values' => [],
                'isEdit' => false,
                'isAdmin' => false,
                'departments' => collect(),
                'submitters' => collect(),
            ]);
        }

        $departments = Department::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);
        if ($departments->isEmpty()) {
            return redirect()
                ->route('progress-reports.index')
                ->with('error', 'No active departments are available.');
        }

        $selectedDepartmentId = (int) old('department_id', $request->integer('department_id') ?: $departments->first()->id);
        $department = $departments->firstWhere('id', $selectedDepartmentId) ?? $departments->first();
        $parameters = $this->activeParameters($department->id);

        $submitters = User::query()
            ->where('role', User::ROLE_ADDITIONAL_ACCOUNT)
            ->where('department_id', $department->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'department_id']);

        return view('progress-reports.form', [
            'entry' => new ProgressReportEntry([
                'entry_date' => DateFormat::inputDate(today()),
                'department_id' => $department->id,
            ]),
            'department' => $department,
            'parameters' => $parameters,
            'values' => [],
            'isEdit' => false,
            'isAdmin' => true,
            'departments' => $departments,
            'submitters' => $submitters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        if ($user->isAdditionalAccount()) {
            $department = $user->department;
            if (! $department) {
                return redirect()
                    ->route('progress-reports.index')
                    ->with('error', 'No department is assigned to your account.');
            }

            $ownerId = $user->id;
            $departmentId = $department->id;
        } else {
            $ownerMeta = $request->validate([
                'department_id' => ['required', 'integer', 'exists:departments,id'],
                'user_id' => [
                    'required',
                    'integer',
                    Rule::exists('users', 'id')->where(function ($query) use ($request) {
                        $query->where('role', User::ROLE_ADDITIONAL_ACCOUNT)
                            ->where('department_id', $request->integer('department_id'));
                    }),
                ],
            ]);
            $departmentId = (int) $ownerMeta['department_id'];
            $ownerId = (int) $ownerMeta['user_id'];
            $department = Department::query()->findOrFail($departmentId);
        }

        $parameters = $this->activeParameters($departmentId);
        if ($parameters->isEmpty()) {
            return redirect()
                ->route('progress-reports.index')
                ->with('error', 'No active form fields are configured for this department yet.');
        }

        $validated = $this->validateEntry($request, $parameters);

        $exists = ProgressReportEntry::query()
            ->where('department_id', $departmentId)
            ->where('user_id', $ownerId)
            ->whereDate('entry_date', $validated['entry_date'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'entry_date' => 'A progress report for this date already exists. Please edit the existing entry.',
            ]);
        }

        $entry = DB::transaction(function () use ($user, $departmentId, $ownerId, $validated, $parameters, $request) {
            $entry = ProgressReportEntry::create([
                'department_id' => $departmentId,
                'user_id' => $ownerId,
                'entry_date' => $validated['entry_date'],
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $storedValues = $this->syncValues($entry, $parameters, $request, []);

            ProgressReportActivity::create([
                'progress_report_entry_id' => $entry->id,
                'user_id' => $user->id,
                'action' => ProgressReportActivity::ACTION_CREATED,
                'changes' => [
                    'entry_date' => $entry->entry_date->toDateString(),
                    'values' => $storedValues,
                ],
            ]);

            return $entry;
        });

        return redirect()
            ->route('progress-reports.index')
            ->with('success', 'Progress report saved for '.DateFormat::date($entry->entry_date).'.')
            ->with('success_title', 'Progress Report Added');
    }

    public function show(Request $request, ProgressReportEntry $progressReport): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);
        $this->ensureCanViewEntry($user, $progressReport);

        $progressReport->load(['department', 'user', 'creator', 'updater', 'values.parameter']);
        $parameters = $this->activeParameters((int) $progressReport->department_id);
        $valuesByKey = $progressReport->values->keyBy('field_key');

        return view('progress-reports.show', [
            'entry' => $progressReport,
            'parameters' => $parameters,
            'valuesByKey' => $valuesByKey,
            'canManage' => $user->canManageProgressReports() && (
                $user->isAdmin() || (int) $progressReport->user_id === (int) $user->id
            ),
        ]);
    }

    public function edit(Request $request, ProgressReportEntry $progressReport): View|RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);
        $this->ensureOwnsEntry($user, $progressReport);

        $department = $progressReport->department ?? $user->department;
        if (! $department) {
            return redirect()
                ->route('progress-reports.index')
                ->with('error', 'Department not found for this entry.');
        }

        $parameters = $this->activeParameters($department->id);
        $progressReport->load('values');

        return view('progress-reports.form', [
            'entry' => $progressReport,
            'department' => $department,
            'parameters' => $parameters,
            'values' => $progressReport->valuesByFieldKey(),
            'isEdit' => true,
            'isAdmin' => $user->isAdmin(),
            'departments' => collect(),
            'submitters' => collect(),
            'activities' => $progressReport->activities()->with('user')->limit(20)->get(),
        ]);
    }

    public function update(Request $request, ProgressReportEntry $progressReport): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);
        $this->ensureOwnsEntry($user, $progressReport);

        $department = $progressReport->department;
        if (! $department) {
            return redirect()
                ->route('progress-reports.index')
                ->with('error', 'Department not found for this entry.');
        }

        $parameters = $this->activeParameters($department->id);
        $progressReport->load('values');
        $validated = $this->validateEntry($request, $parameters, $progressReport);

        $duplicate = ProgressReportEntry::query()
            ->where('department_id', $progressReport->department_id)
            ->where('user_id', $progressReport->user_id)
            ->whereDate('entry_date', $validated['entry_date'])
            ->where('id', '!=', $progressReport->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'entry_date' => 'Another progress report for this date already exists.',
            ]);
        }

        DB::transaction(function () use ($user, $progressReport, $validated, $parameters, $request) {
            $progressReport->load('values');
            $before = [
                'entry_date' => optional($progressReport->entry_date)?->toDateString(),
                'values' => $progressReport->valuesByFieldKey(),
            ];

            $existingFiles = $progressReport->values
                ->filter(fn (ProgressReportValue $value) => filled($value->file_path))
                ->mapWithKeys(fn (ProgressReportValue $value) => [$value->field_key => $value->file_path])
                ->all();

            $progressReport->update([
                'entry_date' => $validated['entry_date'],
                'updated_by' => $user->id,
            ]);

            $afterValues = $this->syncValues($progressReport, $parameters, $request, $existingFiles);

            ProgressReportActivity::create([
                'progress_report_entry_id' => $progressReport->id,
                'user_id' => $user->id,
                'action' => ProgressReportActivity::ACTION_UPDATED,
                'changes' => [
                    'before' => $before,
                    'after' => [
                        'entry_date' => $validated['entry_date'],
                        'values' => $afterValues,
                    ],
                ],
            ]);
        });

        return redirect()
            ->route('progress-reports.show', $progressReport)
            ->with('success', 'Progress report updated successfully.')
            ->with('success_title', 'Progress Report Updated');
    }

    public function destroy(Request $request, ProgressReportEntry $progressReport): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);
        $this->ensureOwnsEntry($user, $progressReport);

        DB::transaction(function () use ($user, $progressReport) {
            $progressReport->load('values');

            ProgressReportActivity::create([
                'progress_report_entry_id' => $progressReport->id,
                'user_id' => $user->id,
                'action' => ProgressReportActivity::ACTION_DELETED,
                'changes' => [
                    'entry_date' => optional($progressReport->entry_date)?->toDateString(),
                    'values' => $progressReport->valuesByFieldKey(),
                ],
            ]);

            $progressReport->update([
                'deleted_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $progressReport->delete();
        });

        return redirect()
            ->route('progress-reports.index')
            ->with('success', 'Progress report deleted successfully.')
            ->with('success_title', 'Progress Report Deleted');
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function appliedFilterSummary(Request $request, User $user): array
    {
        $isAdminViewer = $user->canViewAllProgressReports();
        $filters = [];

        if ($isAdminViewer && $request->filled('q')) {
            $filters[] = ['label' => 'Search', 'value' => (string) $request->input('q')];
        }

        if ($isAdminViewer && $request->filled('department_id')) {
            $department = Department::query()->find($request->integer('department_id'));
            $filters[] = ['label' => 'Department', 'value' => $department?->name ?? 'Unknown'];
        }

        if ($isAdminViewer && $request->filled('user_id')) {
            $submitter = User::query()->find($request->integer('user_id'));
            $filters[] = ['label' => 'Submitted by', 'value' => $submitter?->name ?? 'Unknown'];
        }

        if ($request->filled('entry_date_from')) {
            $filters[] = ['label' => 'Date from', 'value' => DateFormat::date($request->input('entry_date_from'))];
        }

        if ($request->filled('entry_date_to')) {
            $filters[] = ['label' => 'Date to', 'value' => DateFormat::date($request->input('entry_date_to'))];
        }

        return $filters;
    }

    /**
     * Shared listing query used by the table view and the PDF export so both
     * always honour the exact same filters and visibility rules.
     */
    private function filteredEntriesQuery(Request $request, User $user)
    {
        $isAdminViewer = $user->canViewAllProgressReports();
        $isAdditionalAccount = $user->isAdditionalAccount();

        return ProgressReportEntry::query()
            ->with(['department', 'user', 'creator', 'updater'])
            ->when(
                $isAdditionalAccount,
                fn ($query) => $query->where('user_id', $user->id)
            )
            ->when(
                $isAdminViewer && $request->filled('department_id'),
                fn ($query) => $query->where('department_id', $request->integer('department_id'))
            )
            ->when(
                $isAdminViewer && $request->filled('user_id'),
                fn ($query) => $query->where('user_id', $request->integer('user_id'))
            )
            ->when(
                $request->filled('entry_date_from'),
                fn ($query) => $query->whereDate('entry_date', '>=', $request->input('entry_date_from'))
            )
            ->when(
                $request->filled('entry_date_to'),
                fn ($query) => $query->whereDate('entry_date', '<=', $request->input('entry_date_to'))
            )
            ->when(
                $isAdminViewer && $request->filled('q'),
                function ($query) use ($request) {
                    $q = '%'.$request->input('q').'%';
                    $query->where(function ($inner) use ($q) {
                        $inner->whereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', $q)->orWhere('email', 'like', $q))
                            ->orWhereHas('department', fn ($deptQuery) => $deptQuery->where('name', 'like', $q))
                            ->orWhereHas('creator', fn ($creatorQuery) => $creatorQuery->where('name', 'like', $q));
                    });
                }
            )
            ->latest('entry_date')
            ->latest('id');
    }

    private function ensureCanAccess(?User $user): void
    {
        abort_unless($user && $user->canAccessProgressReports(), 403);
    }

    private function ensureCanManage(?User $user): void
    {
        abort_unless($user && $user->canManageProgressReports(), 403);
    }

    private function ensureCanViewEntry(User $user, ProgressReportEntry $entry): void
    {
        if ($user->canViewAllProgressReports()) {
            return;
        }

        abort_unless((int) $entry->user_id === (int) $user->id, 403);
    }

    private function ensureOwnsEntry(User $user, ProgressReportEntry $entry): void
    {
        if ($user->isAdmin()) {
            return;
        }

        abort_unless((int) $entry->user_id === (int) $user->id, 403);
    }

    /**
     * @return \Illuminate\Support\Collection<int, DepartmentParameter>
     */
    private function activeParameters(int $departmentId)
    {
        return DepartmentParameter::query()
            ->where('department_id', $departmentId)
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, DepartmentParameter>  $parameters
     * @return array{entry_date: string}
     */
    private function validateEntry(Request $request, $parameters, ?ProgressReportEntry $entry = null): array
    {
        $rules = [
            'entry_date' => ['required', 'date'],
        ];

        foreach ($parameters as $parameter) {
            $key = 'fields.'.$parameter->field_key;
            $fieldRules = [$parameter->is_required ? 'required' : 'nullable'];

            switch ($parameter->field_type) {
                case 'number':
                    $fieldRules[] = 'numeric';
                    break;
                case 'email':
                    $fieldRules[] = 'email';
                    break;
                case 'date':
                    $fieldRules[] = 'date';
                    break;
                case 'select':
                case 'radio':
                    $fieldRules[] = Rule::in($parameter->options ?? []);
                    break;
                case 'checkbox':
                    $fieldRules = [$parameter->is_required ? 'required' : 'nullable', 'array'];
                    $rules[$key.'.*'] = [Rule::in($parameter->options ?? [])];
                    break;
                case 'file':
                    $hasExisting = $entry
                        && $entry->values->firstWhere('field_key', $parameter->field_key)?->file_path;
                    $fieldRules = [
                        ($parameter->is_required && ! $hasExisting) ? 'required' : 'nullable',
                        'file',
                        'max:10240',
                    ];
                    break;
                default:
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:5000';
                    break;
            }

            $rules[$key] = $fieldRules;
        }

        return $request->validate($rules);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, DepartmentParameter>  $parameters
     * @param  array<string, string>  $existingFiles
     * @return array<string, mixed>
     */
    private function syncValues(ProgressReportEntry $entry, $parameters, Request $request, array $existingFiles): array
    {
        $stored = [];
        $keepKeys = [];

        foreach ($parameters as $parameter) {
            $fieldKey = $parameter->field_key;
            $keepKeys[] = $fieldKey;
            $inputName = 'fields.'.$fieldKey;
            $filePath = $existingFiles[$fieldKey] ?? null;
            $rawValue = null;

            if ($parameter->field_type === 'file') {
                if ($request->hasFile($inputName)) {
                    if ($filePath) {
                        Storage::disk('public')->delete($filePath);
                    }
                    $filePath = $request->file($inputName)->store(
                        'progress-reports/'.$entry->id,
                        'public'
                    );
                }
                $rawValue = null;
            } elseif ($parameter->field_type === 'checkbox') {
                $rawValue = array_values(array_filter((array) $request->input($inputName, [])));
            } else {
                $rawValue = $request->input($inputName);
            }

            $encoded = is_array($rawValue) ? json_encode(array_values($rawValue)) : $rawValue;

            ProgressReportValue::updateOrCreate(
                [
                    'progress_report_entry_id' => $entry->id,
                    'field_key' => $fieldKey,
                ],
                [
                    'department_parameter_id' => $parameter->id,
                    'value' => $parameter->field_type === 'file' ? null : $encoded,
                    'file_path' => $parameter->field_type === 'file' ? $filePath : null,
                ]
            );

            $stored[$fieldKey] = $parameter->field_type === 'file'
                ? $filePath
                : (is_array($rawValue) ? $rawValue : $rawValue);
        }

        $obsolete = $entry->values()->whereNotIn('field_key', $keepKeys)->get();
        foreach ($obsolete as $value) {
            if ($value->file_path) {
                Storage::disk('public')->delete($value->file_path);
            }
            $value->delete();
        }

        return $stored;
    }
}
