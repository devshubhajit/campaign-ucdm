@extends('layouts.admin')

@section('title', 'Pending Tasks')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Pending Tasks</h2>
            <p class="muted">Monitor officer assignments with days pending — similar to Reminders / To Do</p>
        </div>
        <div class="header-actions">
            @if ($canManage)
                <a href="{{ route('pending-tasks.create') }}" class="btn btn-primary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    Add Task
                </a>
            @endif
        </div>
    </div>

    <div class="task-tabs card">
        @foreach ([
            'pending' => 'Pending',
            'today' => 'Today',
            'overdue' => 'Overdue',
            'completed' => 'Completed',
            'all' => 'All',
        ] as $key => $label)
            <a
                href="{{ route('pending-tasks.index', array_merge(request()->except('page'), ['tab' => $key])) }}"
                class="task-tab{{ $tab === $key ? ' task-tab--active' : '' }}{{ $key === 'overdue' && ($counts['overdue'] ?? 0) > 0 ? ' task-tab--alert' : '' }}"
            >
                <span>{{ $label }}</span>
                <strong>{{ $counts[$key] ?? 0 }}</strong>
            </a>
        @endforeach
    </div>

    <form class="filters filters--daily card" method="GET" action="{{ route('pending-tasks.index') }}" style="margin-top:1rem">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="filters__row{{ $canViewAll ? ' filters__row--admin' : ' filters__row--dates' }}">
            <label>
                Search
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Title, notes, or officer">
            </label>
            @if ($canViewAll)
                <label>
                    Department
                    <select name="department_id">
                        <option value="">All departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" @selected((string) request('department_id') === (string) $dept->id)>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>
                    Assigned to
                    <select name="assigned_to">
                        <option value="">All officers</option>
                        @foreach ($officers as $officer)
                            <option value="{{ $officer->id }}" @selected((string) request('assigned_to') === (string) $officer->id)>
                                {{ $officer->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label>
                Priority
                <select name="priority">
                    <option value="">All priorities</option>
                    @foreach ($priorities as $value => $label)
                        <option value="{{ $value }}" @selected(request('priority') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="filters__actions">
            <button type="submit" class="btn btn-primary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Filter
            </button>
            <a href="{{ route('pending-tasks.index', ['tab' => $tab]) }}" class="btn btn-secondary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"/>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                </svg>
                Reset
            </a>
        </div>
    </form>

    <div class="card task-list-card" style="margin-top:1rem">
        @if ($tasks->total() === 0)
            <div class="empty">
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 11l3 3L22 4"/>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                    </div>
                    <p>{{ $hasFilters ? 'No tasks match your filters' : 'No tasks here yet' }}</p>
                    <span>
                        @if ($hasFilters)
                            Try adjusting filters or reset to see more tasks.
                        @elseif ($canManage)
                            Assign a task to an officer to start monitoring pending days.
                        @else
                            Tasks assigned to you will appear here.
                        @endif
                    </span>
                    @if ($hasFilters)
                        <a href="{{ route('pending-tasks.index', ['tab' => $tab]) }}" class="btn btn-secondary">Reset filters</a>
                    @elseif ($canManage)
                        <a href="{{ route('pending-tasks.create') }}" class="btn btn-primary">+ Add Task</a>
                    @endif
                </div>
            </div>
        @else
            <ul class="task-list">
                @foreach ($tasks as $task)
                    <li class="task-item{{ $task->isCompleted() ? ' task-item--done' : '' }}{{ $task->isOverdue() ? ' task-item--overdue' : '' }}">
                        <form method="POST" action="{{ route('pending-tasks.toggle', $task) }}" class="task-item__check-form">
                            @csrf
                            <button
                                type="submit"
                                class="task-check{{ $task->isCompleted() ? ' task-check--done' : '' }}"
                                aria-label="{{ $task->isCompleted() ? 'Mark as pending' : 'Mark as completed' }}"
                                title="{{ $task->isCompleted() ? 'Mark as pending' : 'Mark as completed' }}"
                            >
                                @if ($task->isCompleted())
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                @endif
                            </button>
                        </form>

                        <a href="{{ route('pending-tasks.show', $task) }}" class="task-item__body">
                            <div class="task-item__title-row">
                                <strong class="task-item__title">{{ $task->title }}</strong>
                                <span class="task-priority task-priority--{{ $task->priority }}">{{ $task->priorityLabel() }}</span>
                            </div>
                            <div class="task-item__meta">
                                @if ($canViewAll)
                                    <span>{{ $task->assignee?->name ?? 'Unassigned' }}</span>
                                    <span aria-hidden="true">·</span>
                                @endif
                                <span>{{ $task->department?->name ?? 'General' }}</span>
                                <span aria-hidden="true">·</span>
                                <span class="{{ $task->isOverdue() ? 'task-meta--danger' : ($task->isDueToday() ? 'task-meta--today' : '') }}">
                                    {{ $task->dueLabel() }}
                                </span>
                                <span aria-hidden="true">·</span>
                                <span class="task-meta--pending">{{ $task->daysPendingLabel() }}</span>
                            </div>
                        </a>

                        <div class="task-item__actions">
                            <a href="{{ route('pending-tasks.show', $task) }}" class="btn btn-icon btn-icon--secondary" title="View" aria-label="View task">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </a>
                            @if ($canManage)
                                <a href="{{ route('pending-tasks.edit', $task) }}" class="btn btn-icon btn-icon--secondary" title="Edit" aria-label="Edit task">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('pending-tasks.destroy', $task) }}"
                                    class="inline-form"
                                    data-confirm="Delete task “{{ $task->title }}”?"
                                    data-confirm-title="Delete Task?"
                                    data-confirm-danger="true"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-icon--danger" title="Delete" aria-label="Delete task">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <x-pagination :paginator="$tasks" />
        @endif
    </div>
</div>
@endsection
