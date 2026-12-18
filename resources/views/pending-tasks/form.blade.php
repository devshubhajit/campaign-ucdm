@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Task' : 'Add Task')
@section('inline_errors', '1')

@section('content')
@php
    $dueDateValue = old('due_date', $isEdit
        ? \App\Support\DateFormat::inputDate($task->due_date)
        : \App\Support\DateFormat::inputDate($task->due_date ?: today()));
@endphp
<div>
    <div class="page-header">
        <div>
            <h2>{{ $isEdit ? 'Edit Task' : 'Add Task' }}</h2>
            <a href="{{ route('pending-tasks.index') }}" class="muted">← Back to pending tasks</a>
            <p class="muted" style="margin-top:0.35rem">Assign a task to an officer and track days pending until completion.</p>
        </div>
    </div>

    <form
        class="card form-grid"
        method="POST"
        action="{{ $isEdit ? route('pending-tasks.update', $task) : route('pending-tasks.store') }}"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <label class="full-width">
            Title<span class="required-mark" aria-hidden="true">*</span>
            <input
                type="text"
                name="title"
                value="{{ old('title', $task->title) }}"
                placeholder="What needs to be done?"
                class="{{ $errors->has('title') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}"
                aria-describedby="error-title"
            >
            <span id="error-title" class="field-error{{ $errors->has('title') ? ' field-error--active' : '' }}" data-error-for="title">@error('title'){{ $message }}@enderror</span>
        </label>

        <label class="full-width">
            Notes
            <textarea name="description" rows="4" placeholder="Optional details">{{ old('description', $task->description) }}</textarea>
            <span class="field-error{{ $errors->has('description') ? ' field-error--active' : '' }}" data-error-for="description">@error('description'){{ $message }}@enderror</span>
        </label>

        <label>
            Assign to officer<span class="required-mark" aria-hidden="true">*</span>
            <select name="assigned_to" class="{{ $errors->has('assigned_to') ? 'is-invalid' : '' }}">
                <option value="">Select officer…</option>
                @foreach ($officers as $officer)
                    <option value="{{ $officer->id }}" @selected((string) old('assigned_to', $task->assigned_to) === (string) $officer->id)>
                        {{ $officer->name }} ({{ $officer->roleLabel() }})
                    </option>
                @endforeach
            </select>
            <span class="field-error{{ $errors->has('assigned_to') ? ' field-error--active' : '' }}" data-error-for="assigned_to">@error('assigned_to'){{ $message }}@enderror</span>
        </label>

        <label>
            Department
            <select name="department_id">
                <option value="">General / All</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) old('department_id', $task->department_id) === (string) $dept->id)>
                        {{ $dept->name }}
                    </option>
                @endforeach
            </select>
            <span class="field-error{{ $errors->has('department_id') ? ' field-error--active' : '' }}" data-error-for="department_id">@error('department_id'){{ $message }}@enderror</span>
        </label>

        <label>
            Due date
            <input type="date" name="due_date" value="{{ $dueDateValue }}" class="{{ $errors->has('due_date') ? 'is-invalid' : '' }}">
            <span class="field-error{{ $errors->has('due_date') ? ' field-error--active' : '' }}" data-error-for="due_date">@error('due_date'){{ $message }}@enderror</span>
        </label>

        <label>
            Priority<span class="required-mark" aria-hidden="true">*</span>
            <select name="priority" class="{{ $errors->has('priority') ? 'is-invalid' : '' }}">
                @foreach (\App\Models\PendingTask::priorityOptions() as $value => $label)
                    <option value="{{ $value }}" @selected(old('priority', $task->priority ?: 'medium') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="field-error{{ $errors->has('priority') ? ' field-error--active' : '' }}" data-error-for="priority">@error('priority'){{ $message }}@enderror</span>
        </label>

        @if ($isEdit)
            <label>
                Status
                <select name="status">
                    @foreach (\App\Models\PendingTask::statusOptions() as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $task->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="field-error{{ $errors->has('status') ? ' field-error--active' : '' }}" data-error-for="status">@error('status'){{ $message }}@enderror</span>
            </label>
        @endif

        <div class="form-actions full-width">
            <a href="{{ route('pending-tasks.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                {{ $isEdit ? 'Update Task' : 'Save Task' }}
            </button>
        </div>
    </form>
</div>
@endsection
