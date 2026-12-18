<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class OfficeLoginController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->with('department')
            ->where('role', '!=', User::ROLE_SUPER_ADMIN)
            ->when(
                $request->filled('q'),
                function ($query) use ($request) {
                    $q = '%'.$request->input('q').'%';
                    $query->where(function ($inner) use ($q) {
                        $inner->where('name', 'like', $q)
                            ->orWhere('email', 'like', $q)
                            ->orWhere('allotted_userid', 'like', $q);
                    });
                }
            )
            ->when(
                $request->filled('department_id'),
                fn ($query) => $query->where('department_id', $request->integer('department_id'))
            )
            ->when(
                $request->filled('role'),
                fn ($query) => $query->where('role', $request->input('role'))
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->input('status'))
            )
            ->latest()
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        $roles = array_filter(
            User::roleOptions(),
            fn (string $role) => $role !== User::ROLE_SUPER_ADMIN,
            ARRAY_FILTER_USE_KEY
        );

        $allDepartments = Department::query()->orderBy('name')->get(['id', 'name', 'status']);

        return view('office-logins.index', [
            'users' => $users,
            'departments' => $allDepartments,
            'formDepartments' => $allDepartments,
            'roles' => $roles,
            'hasFilters' => $request->filled('q')
                || $request->filled('department_id')
                || $request->filled('role')
                || $request->filled('status'),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('office-logins.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateOfficeLogin($request);

        User::create($validated);

        return redirect()
            ->route('office-logins.index')
            ->with('success', 'Office login created successfully.')
            ->with('success_title', 'Office Login Created');
    }

    public function edit(User $user): RedirectResponse
    {
        return redirect()->route('office-logins.index');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validateOfficeLogin($request, $user);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()
            ->route('office-logins.index')
            ->with('success', 'Office login updated successfully.')
            ->with('success_title', 'Office Login Updated');
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        if ($user->role === User::ROLE_SUPER_ADMIN) {
            return response()->json([
                'message' => 'The Super Admin status cannot be changed.',
            ], 403);
        }

        if ($request->user()?->is($user)) {
            return response()->json([
                'message' => 'You cannot change the status of your own account.',
            ], 422);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $user->update(['status' => $validated['status']]);

        $statusLabel = ucfirst($user->status);

        return response()->json([
            'message' => "{$user->name} is now {$statusLabel}.",
            'status' => $user->status,
            'status_label' => $statusLabel,
        ]);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->is($user)) {
            return redirect()
                ->route('office-logins.index')
                ->with('error', 'You cannot delete your own office login.');
        }

        $user->delete();

        return redirect()
            ->route('office-logins.index')
            ->with('success', 'Office login deleted successfully.');
    }

    /**
     * @return Collection<int, Department>
     */
    private function activeDepartments(?int $includeId = null)
    {
        return Department::query()
            ->where(function ($query) use ($includeId) {
                $query->where('status', 'active');
                if ($includeId) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    private function validateOfficeLogin(Request $request, ?User $user = null): array
    {
        $isEdit = $user !== null;
        $requiresDepartment = $request->input('role') === User::ROLE_ADDITIONAL_ACCOUNT;

        $request->merge([
            'email' => filled($request->input('email'))
                ? strtolower(trim((string) $request->input('email')))
                : null,
            'allotted_userid' => filled($request->input('allotted_userid'))
                ? trim((string) $request->input('allotted_userid'))
                : null,
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'allotted_userid' => [
                'required',
                'string',
                'max:120',
                Rule::unique('users', 'allotted_userid')->ignore($user?->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'department_id' => [
                $requiresDepartment ? 'required' : 'nullable',
                'exists:departments,id',
            ],
            'role' => [
                'required',
                Rule::in(array_keys(array_filter(
                    User::roleOptions(),
                    fn (string $role) => $role !== User::ROLE_SUPER_ADMIN,
                    ARRAY_FILTER_USE_KEY
                ))),
            ],
            'status' => ['required', 'in:active,inactive'],
            'password' => [
                $isEdit ? 'nullable' : 'required',
                'confirmed',
                Password::defaults(),
            ],
        ], [
            'department_id.required' => 'A department is required for Additional Account users.',
            'allotted_userid.required' => 'Username is required.',
            'allotted_userid.unique' => 'This username is already assigned to another user.',
        ]);
    }
}
