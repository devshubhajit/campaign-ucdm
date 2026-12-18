@extends('layouts.admin')

@section('title', 'Task Details')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Task Details</h2>
            <a href="{{ route('pending-tasks.index') }}" class="muted">← Back to pending tasks</a>
        </div>
        <div class="header-actions">
            @if ($canToggle)
                <form method="POST" action="{{ route('pending-tasks.toggle', $task) }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn {{ $task->isCompleted() ? 'btn-secondary' : 'btn-primary' }} btn-with-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 11l3 3L22 4"/>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                        {{ $task->isCompleted() ? 'Mark Pending' : 'Mark Completed' }}
                    </button>
                </form>
            @endif
            @if ($canManage)
                <a href="{{ route('pending-tasks.edit', $task) }}" class="btn btn-secondary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    Edit
                </a>
            @endif
        </div>
    </div>

    <div class="card task-detail">
        <div class="task-detail__head">
            <div>
                <p class="muted small" style="margin:0 0 0.35rem">Assigned task</p>
                <h3 class="task-detail__title{{ $task->isCompleted() ? ' task-detail__title--done' : '' }}">{{ $task->title }}</h3>
            </div>
            <div class="task-detail__badges">
                <span class="badge badge-{{ $task->isCompleted() ? 'active' : 'inactive' }}">{{ $task->statusLabel() }}</span>
                <span class="task-priority task-priority--{{ $task->priority }}">{{ $task->priorityLabel() }}</span>
            </div>
        </div>

        <dl class="detail-list">
            <div>
                <dt>Assigned to</dt>
                <dd>{{ $task->assignee?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt>Department</dt>
                <dd>{{ $task->department?->name ?? 'General' }}</dd>
            </div>
            <div>
                <dt>Due date</dt>
                <dd class="{{ $task->isOverdue() ? 'task-meta--danger' : ($task->isDueToday() ? 'task-meta--today' : '') }}">
                    {{ $task->due_date ? \App\Support\DateFormat::date($task->due_date) : '—' }}
                    <span class="muted small">({{ $task->dueLabel() }})</span>
                </dd>
            </div>
            <div>
                <dt>Days pending</dt>
                <dd><strong>{{ $task->daysPendingLabel() }}</strong></dd>
            </div>
            <div>
                <dt>Created</dt>
                <dd>{{ \App\Support\DateFormat::dateTime($task->created_at) }}</dd>
            </div>
            <div>
                <dt>Created by</dt>
                <dd>{{ $task->creator?->name ?? '—' }}</dd>
            </div>
            @if ($task->isCompleted())
                <div>
                    <dt>Completed at</dt>
                    <dd>{{ \App\Support\DateFormat::dateTime($task->completed_at) }}</dd>
                </div>
            @endif
            <div>
                <dt>Last updated</dt>
                <dd>{{ \App\Support\DateFormat::dateTime($task->updated_at) }}@if ($task->updater) · {{ $task->updater->name }}@endif</dd>
            </div>
        </dl>

        @if (filled($task->description))
            <section class="task-detail__notes">
                <h4>Notes</h4>
                <p>{{ $task->description }}</p>
            </section>
        @endif
    </div>
</div>
@endsection
