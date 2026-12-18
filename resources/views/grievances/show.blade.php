@extends('layouts.admin')

@section('title', $ticket->ticket_number)
@section('inline_errors', '1')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>{{ $ticket->ticket_number }}</h2>
            <a href="{{ route('grievances.index') }}" class="muted">← Back to grievances</a>
            <p class="muted" style="margin-top:0.35rem">{{ $ticket->subject }}</p>
        </div>
        <div class="header-actions">
            <span class="badge badge-{{ in_array($ticket->status, ['resolved', 'closed'], true) ? 'active' : 'inactive' }}">
                {{ $ticket->statusLabel() }}
            </span>
        </div>
    </div>

    <div class="grievance-detail-grid">
        <div class="card">
            <h3 class="profile-card__title">Complaint details</h3>
            <dl class="detail-list">
                <div>
                    <dt>Citizen</dt>
                    <dd>{{ $ticket->citizen_name }}</dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd>{{ $ticket->citizen_email }}</dd>
                </div>
                <div>
                    <dt>Phone</dt>
                    <dd>{{ $ticket->citizen_phone ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Department</dt>
                    <dd>{{ $ticket->department?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Assigned to</dt>
                    <dd>{{ $ticket->assignee?->name ?? 'Unassigned' }}</dd>
                </div>
                <div>
                    <dt>Submitted</dt>
                    <dd>{{ \App\Support\DateFormat::dateTime($ticket->created_at) }}</dd>
                </div>
                @if ($ticket->resolved_at)
                    <div>
                        <dt>Resolved</dt>
                        <dd>{{ \App\Support\DateFormat::dateTime($ticket->resolved_at) }}</dd>
                    </div>
                @endif
            </dl>

            <div class="grievance-description">
                <h4>Description</h4>
                <p>{{ $ticket->description }}</p>
            </div>
        </div>

        <form
            class="card form-grid"
            method="POST"
            action="{{ route('grievances.update', $ticket) }}"
            novalidate
        >
            @csrf
            @method('PUT')

            <h3 class="full-width profile-card__title">Update ticket</h3>

            <label>
                Status<span class="required-mark" aria-hidden="true">*</span>
                <select
                    name="status"
                    class="{{ $errors->has('status') ? 'is-invalid' : '' }}"
                >
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $ticket->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="field-error{{ $errors->has('status') ? ' field-error--active' : '' }}">@error('status'){{ $message }}@enderror</span>
            </label>

            @if ($canManageAll)
                <label>
                    Assign to
                    <select
                        name="assigned_to"
                        class="{{ $errors->has('assigned_to') ? 'is-invalid' : '' }}"
                    >
                        <option value="">Unassigned</option>
                        @foreach ($assignees as $assignee)
                            <option value="{{ $assignee->id }}" @selected((string) old('assigned_to', $ticket->assigned_to) === (string) $assignee->id)>
                                {{ $assignee->name }}{{ $assignee->status === 'inactive' ? ' (inactive)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <span class="muted small">Additional Account users of this department</span>
                    <span class="field-error{{ $errors->has('assigned_to') ? ' field-error--active' : '' }}">@error('assigned_to'){{ $message }}@enderror</span>
                </label>
            @endif

            <label class="full-width">
                Remarks / update for citizen
                <textarea
                    name="admin_remarks"
                    rows="4"
                    class="{{ $errors->has('admin_remarks') ? 'is-invalid' : '' }}"
                    placeholder="Visible when the citizen tracks this ticket"
                >{{ old('admin_remarks', $ticket->admin_remarks) }}</textarea>
                <span class="field-error{{ $errors->has('admin_remarks') ? ' field-error--active' : '' }}">@error('admin_remarks'){{ $message }}@enderror</span>
            </label>

            <div class="form-actions full-width">
                <a href="{{ route('grievances.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
