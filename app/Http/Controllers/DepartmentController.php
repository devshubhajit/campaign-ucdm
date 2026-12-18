<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $departments = Department::query()
            ->withCount('users')
            ->when(
                $request->filled('q'),
                function ($query) use ($request) {
                    $q = '%'.$request->input('q').'%';
                    $query->where(function ($inner) use ($q) {
                        $inner->where('name', 'like', $q)
                            ->orWhere('description', 'like', $q);
                    });
                }
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->input('status'))
            )
            ->when(
                $request->filled('created_from'),
                fn ($query) => $query->whereDate('created_at', '>=', $request->input('created_from'))
            )
            ->when(
                $request->filled('created_to'),
                fn ($query) => $query->whereDate('created_at', '<=', $request->input('created_to'))
            )
            ->latest()
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return view('departments.index', [
            'departments' => $departments,
            'hasFilters' => $request->filled('q')
                || $request->filled('status')
                || $request->filled('created_from')
                || $request->filled('created_to'),
        ]);
    }

    public function create(): View
    {
        return view('departments.form', [
            'department' => new Department([
                'status' => 'active',
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDepartment($request);

        Department::create($validated);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department created successfully.')
            ->with('success_title', 'Department Created');
    }

    public function edit(Department $department): View
    {
        return view('departments.form', [
            'department' => $department,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $this->validateDepartment($request, $department);

        $department->update($validated);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department updated successfully.')
            ->with('success_title', 'Department Updated');
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->users()->exists()) {
            return redirect()
                ->route('departments.index')
                ->with('error', 'Cannot delete a department that still has office logins assigned.');
        }

        $department->delete();

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department deleted successfully.');
    }

    private function validateDepartment(Request $request, ?Department $department = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }
}
