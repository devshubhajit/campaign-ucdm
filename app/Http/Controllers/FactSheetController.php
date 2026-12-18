<?php

namespace App\Http\Controllers;

use App\Models\DepartmentParameter;
use App\Models\FactSheetActivity;
use App\Models\FactSheetEntry;
use App\Models\FactSheetValue;
use App\Models\User;
use App\Support\DateFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FactSheetController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanAccessFactSheet($user);

        $isAdmin = $user->isAdmin();
        $isAdditionalAccount = $user->isAdditionalAccount();

        $entries = FactSheetEntry::query()
            ->with(['department', 'user', 'creator', 'updater'])
            ->when(
                $isAdditionalAccount,
                fn ($query) => $query->where('user_id', $user->id)
            )
            ->when(
                $isAdmin && $request->filled('department_id'),
                fn ($query) => $query->where('department_id', $request->integer('department_id'))
            )
            ->when(
                $isAdmin && $request->filled('user_id'),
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
                $isAdmin && $request->filled('q'),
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
            ->latest('id')
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        $needsDepartment = $isAdditionalAccount && ! $user->department_id;

        return view('fact-sheets.index', [
            'entries' => $entries,
            'department' => $user->department,
            'isAdditionalAccount' => $isAdditionalAccount,
            'isAdmin' => $isAdmin,
            'needsDepartment' => $needsDepartment,
            'departments' => $isAdmin
                ? \App\Models\Department::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'submitters' => $isAdmin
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

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanAccessFactSheet($user);

        $department = $user->department;
        if (! $department) {
            return redirect()
                ->route('fact-sheets.index')
                ->with('error', 'No department is assigned to your account. Please contact the administrator.');
        }

        $parameters = $this->activeParameters($department->id);
        if ($parameters->isEmpty()) {
            return redirect()
                ->route('fact-sheets.index')
                ->with('error', 'No active form fields are configured for your department yet.');
        }

        return view('fact-sheets.form', [
            'entry' => new FactSheetEntry([
                'entry_date' => DateFormat::inputDate(today()),
                'department_id' => $department->id,
            ]),
            'department' => $department,
            'parameters' => $parameters,
            'values' => [],
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanAccessFactSheet($user);

        $department = $user->department;
        if (! $department) {
            return redirect()
                ->route('fact-sheets.index')
                ->with('error', 'No department is assigned to your account.');
        }

        $parameters = $this->activeParameters($department->id);
        $validated = $this->validateEntry($request, $parameters);

        $exists = FactSheetEntry::query()
            ->where('department_id', $department->id)
            ->where('user_id', $user->id)
            ->whereDate('entry_date', $validated['entry_date'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'entry_date' => 'A fact sheet for this date already exists. Please edit the existing entry.',
            ]);
        }

        $entry = DB::transaction(function () use ($user, $department, $validated, $parameters, $request) {
            $entry = FactSheetEntry::create([
                'department_id' => $department->id,
                'user_id' => $user->id,
                'entry_date' => $validated['entry_date'],
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $storedValues = $this->syncValues($entry, $parameters, $request, []);

            FactSheetActivity::create([
                'fact_sheet_entry_id' => $entry->id,
                'user_id' => $user->id,
                'action' => FactSheetActivity::ACTION_CREATED,
                'changes' => [
                    'entry_date' => $entry->entry_date->toDateString(),
                    'values' => $storedValues,
                ],
            ]);

            return $entry;
        });

        return redirect()
            ->route('fact-sheets.index')
            ->with('success', 'Fact sheet saved for '.DateFormat::date($entry->entry_date).'.')
            ->with('success_title', 'Fact Sheet Added');
    }

    public function edit(Request $request, FactSheetEntry $factSheet): View|RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanAccessFactSheet($user);
        $this->ensureOwnsEntry($user, $factSheet);

        $department = $factSheet->department ?? $user->department;
        if (! $department) {
            return redirect()
                ->route('fact-sheets.index')
                ->with('error', 'Department not found for this entry.');
        }

        $parameters = $this->activeParameters($department->id);
        $factSheet->load('values');

        return view('fact-sheets.form', [
            'entry' => $factSheet,
            'department' => $department,
            'parameters' => $parameters,
            'values' => $factSheet->valuesByFieldKey(),
            'isEdit' => true,
            'activities' => $factSheet->activities()->with('user')->limit(20)->get(),
        ]);
    }

    public function update(Request $request, FactSheetEntry $factSheet): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanAccessFactSheet($user);
        $this->ensureOwnsEntry($user, $factSheet);

        $department = $factSheet->department;
        if (! $department) {
            return redirect()
                ->route('fact-sheets.index')
                ->with('error', 'Department not found for this entry.');
        }

        $parameters = $this->activeParameters($department->id);
        $factSheet->load('values');
        $validated = $this->validateEntry($request, $parameters, $factSheet);

        $duplicate = FactSheetEntry::query()
            ->where('department_id', $factSheet->department_id)
            ->where('user_id', $factSheet->user_id)
            ->whereDate('entry_date', $validated['entry_date'])
            ->where('id', '!=', $factSheet->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'entry_date' => 'Another fact sheet for this date already exists.',
            ]);
        }

        DB::transaction(function () use ($user, $factSheet, $validated, $parameters, $request) {
            $factSheet->load('values');
            $before = [
                'entry_date' => optional($factSheet->entry_date)?->toDateString(),
                'values' => $factSheet->valuesByFieldKey(),
            ];

            $existingFiles = $factSheet->values
                ->filter(fn (FactSheetValue $value) => filled($value->file_path))
                ->mapWithKeys(fn (FactSheetValue $value) => [$value->field_key => $value->file_path])
                ->all();

            $factSheet->update([
                'entry_date' => $validated['entry_date'],
                'updated_by' => $user->id,
            ]);

            $afterValues = $this->syncValues($factSheet, $parameters, $request, $existingFiles);

            FactSheetActivity::create([
                'fact_sheet_entry_id' => $factSheet->id,
                'user_id' => $user->id,
                'action' => FactSheetActivity::ACTION_UPDATED,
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
            ->route('fact-sheets.index')
            ->with('success', 'Fact sheet updated successfully.')
            ->with('success_title', 'Fact Sheet Updated');
    }

    public function destroy(Request $request, FactSheetEntry $factSheet): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanAccessFactSheet($user);
        $this->ensureOwnsEntry($user, $factSheet);

        DB::transaction(function () use ($user, $factSheet) {
            $factSheet->load('values');

            FactSheetActivity::create([
                'fact_sheet_entry_id' => $factSheet->id,
                'user_id' => $user->id,
                'action' => FactSheetActivity::ACTION_DELETED,
                'changes' => [
                    'entry_date' => optional($factSheet->entry_date)?->toDateString(),
                    'values' => $factSheet->valuesByFieldKey(),
                ],
            ]);

            $factSheet->update([
                'deleted_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $factSheet->delete();
        });

        return redirect()
            ->route('fact-sheets.index')
            ->with('success', 'Fact sheet deleted successfully.')
            ->with('success_title', 'Fact Sheet Deleted');
    }

    private function ensureCanAccessFactSheet(?User $user): void
    {
        abort_unless(
            $user && ($user->isAdditionalAccount() || $user->isAdmin()),
            403
        );
    }

    private function ensureOwnsEntry(User $user, FactSheetEntry $entry): void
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
    private function validateEntry(Request $request, $parameters, ?FactSheetEntry $entry = null): array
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
    private function syncValues(FactSheetEntry $entry, $parameters, Request $request, array $existingFiles): array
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
                        'fact-sheets/'.$entry->id,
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

            FactSheetValue::updateOrCreate(
                [
                    'fact_sheet_entry_id' => $entry->id,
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
