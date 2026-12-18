<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\DepartmentParameter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentParameterController extends Controller
{
    public function index(Request $request, Department $department): View
    {
        $parameters = $department->parameters()
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        $editing = null;
        if ($editId = $request->query('edit')) {
            $editing = $department->parameters()->find($editId);
        }

        return view('departments.parameters', [
            'department' => $department,
            'parameters' => $parameters,
            'editing' => $editing,
            'fieldTypes' => DepartmentParameter::FIELD_TYPES,
        ]);
    }

    public function store(Request $request, Department $department): RedirectResponse
    {
        $validated = $this->validateParameter($request, $department);

        if ($validated['sort_order'] === null) {
            $validated['sort_order'] = ((int) $department->parameters()->max('sort_order')) + 1;
        }

        $validated['department_id'] = $department->id;

        DepartmentParameter::create($validated);

        return redirect()
            ->route('departments.parameters.index', $department)
            ->with('success', 'Parameter created successfully.')
            ->with('success_title', 'Parameter Created');
    }

    public function update(Request $request, Department $department, DepartmentParameter $parameter): RedirectResponse
    {
        abort_unless($parameter->department_id === $department->id, 404);

        $validated = $this->validateParameter($request, $department, $parameter);

        if ($validated['sort_order'] === null) {
            unset($validated['sort_order']);
        }

        $parameter->update($validated);

        return redirect()
            ->route('departments.parameters.index', array_filter([
                'department' => $department,
                'page' => $request->query('page'),
            ]))
            ->with('success', 'Parameter updated successfully.')
            ->with('success_title', 'Parameter Updated');
    }

    public function destroy(Department $department, DepartmentParameter $parameter): RedirectResponse
    {
        abort_unless($parameter->department_id === $department->id, 404);

        $parameter->delete();

        return redirect()
            ->route('departments.parameters.index', $department)
            ->with('success', 'Parameter deleted successfully.');
    }

    private function validateParameter(Request $request, Department $department, ?DepartmentParameter $parameter = null): array
    {
        $fieldKey = trim((string) $request->input('field_key'));
        if ($fieldKey === '') {
            $fieldKey = Str::slug((string) $request->input('label'), '_');
        } else {
            $fieldKey = Str::slug($fieldKey, '_');
        }

        $request->merge([
            'field_key' => $fieldKey,
            'is_required' => $request->boolean('is_required'),
        ]);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'field_key' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('department_parameters', 'field_key')
                    ->where(fn ($query) => $query->where('department_id', $department->id))
                    ->ignore($parameter?->id),
            ],
            'field_type' => ['required', Rule::in(array_keys(DepartmentParameter::FIELD_TYPES))],
            'options_text' => [
                Rule::requiredIf(fn () => in_array($request->input('field_type'), DepartmentParameter::OPTION_FIELD_TYPES, true)),
                'nullable',
                'string',
            ],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'help_text' => ['nullable', 'string', 'max:500'],
            'default_value' => ['nullable', 'string', 'max:255'],
            'is_required' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'field_key.regex' => 'Field key may only contain lowercase letters, numbers, and underscores.',
            'options_text.required' => 'Please enter at least one option for this field type.',
        ]);

        $options = null;
        if (in_array($validated['field_type'], DepartmentParameter::OPTION_FIELD_TYPES, true)) {
            $options = collect(preg_split('/\r\n|\r|\n|,/', (string) ($validated['options_text'] ?? '')))
                ->map(fn ($item) => trim($item))
                ->filter()
                ->values()
                ->all();

            if ($options === []) {
                throw ValidationException::withMessages([
                    'options_text' => 'Please enter at least one option for this field type.',
                ]);
            }
        }

        unset($validated['options_text']);
        $validated['options'] = $options;
        $validated['is_required'] = (bool) ($validated['is_required'] ?? false);
        $validated['sort_order'] = array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
            ? (int) $validated['sort_order']
            : null;

        return $validated;
    }
}
