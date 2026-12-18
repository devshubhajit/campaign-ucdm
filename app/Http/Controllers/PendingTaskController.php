<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PendingTask;
use App\Models\User;
use App\Support\DateFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PendingTaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);

        $canManage = $user->canManagePendingTasks();
        $canViewAll = $user->canViewAllPendingTasks();
        $tab = $request->input('tab', 'pending');
        if (! in_array($tab, ['pending', 'today', 'overdue', 'completed', 'all'], true)) {
            $tab = 'pending';
        }

        $tasks = PendingTask::query()
            ->with(['assignee', 'department', 'creator'])
            ->visibleTo($user)
            ->when(
                $tab === 'pending',
                fn ($query) => $query->pending()
            )
            ->when(
                $tab === 'completed',
                fn ($query) => $query->completed()
            )
            ->when(
                $tab === 'today',
                fn ($query) => $query->pending()->whereDate('due_date', now(DateFormat::TIMEZONE)->toDateString())
            )
            ->when(
                $tab === 'overdue',
                fn ($query) => $query->pending()
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', now(DateFormat::TIMEZONE)->toDateString())
            )
            ->when(
                $canViewAll && $request->filled('department_id'),
                fn ($query) => $query->where('department_id', $request->integer('department_id'))
            )
            ->when(
                $canViewAll && $request->filled('assigned_to'),
                fn ($query) => $query->where('assigned_to', $request->integer('assigned_to'))
            )
            ->when(
                $request->filled('priority'),
                fn ($query) => $query->where('priority', $request->input('priority'))
            )
            ->when(
                $request->filled('q'),
                function ($query) use ($request) {
                    $q = '%'.$request->input('q').'%';
                    $query->where(function ($inner) use ($q) {
                        $inner->where('title', 'like', $q)
                            ->orWhere('description', 'like', $q)
                            ->orWhereHas('assignee', fn ($userQuery) => $userQuery->where('name', 'like', $q));
                    });
                }
            )
            ->when(
                $tab === 'completed',
                fn ($query) => $query->latest('completed_at')->latest('id'),
                fn ($query) => $query
                    ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
                    ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('due_date')
                    ->latest('id')
            )
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        $baseCounts = PendingTask::query()->visibleTo($user);
        $counts = [
            'pending' => (clone $baseCounts)->pending()->count(),
            'today' => (clone $baseCounts)->pending()
                ->whereDate('due_date', now(DateFormat::TIMEZONE)->toDateString())
                ->count(),
            'overdue' => (clone $baseCounts)->pending()
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now(DateFormat::TIMEZONE)->toDateString())
                ->count(),
            'completed' => (clone $baseCounts)->completed()->count(),
            'all' => (clone $baseCounts)->count(),
        ];

        return view('pending-tasks.index', [
            'tasks' => $tasks,
            'tab' => $tab,
            'counts' => $counts,
            'canManage' => $canManage,
            'canViewAll' => $canViewAll,
            'departments' => $canViewAll
                ? Department::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'officers' => $canViewAll
                ? $this->assignableOfficers()
                : collect(),
            'priorities' => PendingTask::priorityOptions(),
            'hasFilters' => $request->filled('q')
                || $request->filled('department_id')
                || $request->filled('assigned_to')
                || $request->filled('priority'),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        return view('pending-tasks.form', [
            'task' => new PendingTask([
                'priority' => PendingTask::PRIORITY_MEDIUM,
                'status' => PendingTask::STATUS_PENDING,
                'due_date' => DateFormat::inputDate(today()),
            ]),
            'isEdit' => false,
            'departments' => Department::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'officers' => $this->assignableOfficers(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $validated = $this->validateTask($request);
        unset($validated['status']);

        $task = PendingTask::create([
            ...$validated,
            'status' => PendingTask::STATUS_PENDING,
            'completed_at' => null,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        return redirect()
            ->route('pending-tasks.index')
            ->with('success', 'Task “'.$task->title.'” assigned successfully.')
            ->with('success_title', 'Task Added');
    }

    public function show(Request $request, PendingTask $pendingTask): View
    {
        $user = $request->user();
        $this->ensureCanAccess($user);
        $this->ensureCanViewTask($user, $pendingTask);

        $pendingTask->load(['assignee', 'department', 'creator', 'updater']);

        return view('pending-tasks.show', [
            'task' => $pendingTask,
            'canManage' => $user->canManagePendingTasks(),
            'canToggle' => $user->canManagePendingTasks()
                || (int) $pendingTask->assigned_to === (int) $user->id,
        ]);
    }

    public function edit(Request $request, PendingTask $pendingTask): View
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        return view('pending-tasks.form', [
            'task' => $pendingTask,
            'isEdit' => true,
            'departments' => Department::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'officers' => $this->assignableOfficers(),
        ]);
    }

    public function update(Request $request, PendingTask $pendingTask): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $validated = $this->validateTask($request);
        $wasCompleted = $pendingTask->isCompleted();
        $newStatus = $validated['status'] ?? $pendingTask->status;

        $pendingTask->fill($validated);
        $pendingTask->status = $newStatus;
        $pendingTask->updated_by = $user->id;

        if ($wasCompleted && $newStatus === PendingTask::STATUS_PENDING) {
            $pendingTask->completed_at = null;
        }

        if (! $wasCompleted && $newStatus === PendingTask::STATUS_COMPLETED) {
            $pendingTask->completed_at = now();
        }

        $pendingTask->save();

        return redirect()
            ->route('pending-tasks.show', $pendingTask)
            ->with('success', 'Task updated successfully.')
            ->with('success_title', 'Task Updated');
    }

    public function toggle(Request $request, PendingTask $pendingTask): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanAccess($user);
        $this->ensureCanToggleTask($user, $pendingTask);

        if ($pendingTask->isCompleted()) {
            $pendingTask->markPending($user);
            $message = 'Task marked as pending.';
            $title = 'Task Reopened';
        } else {
            $pendingTask->markCompleted($user);
            $message = 'Task marked as completed.';
            $title = 'Task Completed';
        }

        return redirect()
            ->back()
            ->with('success', $message)
            ->with('success_title', $title);
    }

    public function destroy(Request $request, PendingTask $pendingTask): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManage($user);

        $pendingTask->update([
            'deleted_by' => $user->id,
            'updated_by' => $user->id,
        ]);
        $pendingTask->delete();

        return redirect()
            ->route('pending-tasks.index')
            ->with('success', 'Task deleted successfully.')
            ->with('success_title', 'Task Deleted');
    }

    private function ensureCanAccess(?User $user): void
    {
        abort_unless($user && $user->canAccessPendingTasks(), 403);
    }

    private function ensureCanManage(?User $user): void
    {
        abort_unless($user && $user->canManagePendingTasks(), 403);
    }

    private function ensureCanViewTask(User $user, PendingTask $task): void
    {
        if ($user->canViewAllPendingTasks()) {
            return;
        }

        abort_unless((int) $task->assigned_to === (int) $user->id, 403);
    }

    private function ensureCanToggleTask(User $user, PendingTask $task): void
    {
        if ($user->canManagePendingTasks()) {
            return;
        }

        abort_unless((int) $task->assigned_to === (int) $user->id, 403);
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function assignableOfficers()
    {
        return User::query()
            ->where('status', 'active')
            ->whereIn('role', [
                User::ROLE_ADDITIONAL_ACCOUNT,
                User::ROLE_ADM,
                User::ROLE_BM,
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'department_id']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTask(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('status', 'active')
                        ->whereIn('role', [
                            User::ROLE_ADDITIONAL_ACCOUNT,
                            User::ROLE_ADM,
                            User::ROLE_BM,
                        ]);
                }),
            ],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(array_keys(PendingTask::priorityOptions()))],
            'status' => ['nullable', Rule::in(array_keys(PendingTask::statusOptions()))],
        ]);

        $validated['department_id'] = $validated['department_id'] ?: null;
        $validated['description'] = filled($validated['description'] ?? null)
            ? $validated['description']
            : null;
        $validated['due_date'] = $validated['due_date'] ?? null;

        return $validated;
    }
}
