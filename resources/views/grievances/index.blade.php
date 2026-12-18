@extends('layouts.admin')

@section('title', 'Public Grievance')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Public Grievance</h2>
            <p class="muted">Support tickets raised by the public against departments</p>
        </div>
        <div class="header-actions">
            <a
                href="{{ route('public-grievance.support') }}"
                class="btn btn-primary btn-with-icon"
                target="_blank"
                rel="noopener noreferrer"
                title="Open the public support form in a new tab"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 3h7v7"/>
                    <path d="M10 14L21 3"/>
                    <path d="M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/>
                </svg>
                Open Support Form
            </a>
            <button
                type="button"
                class="btn btn-secondary btn-with-icon"
                data-copy="public-support-link"
                data-copy-label="Support form link"
                title="Copy the public support form link"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="9" y="9" width="13" height="13" rx="2"/>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                </svg>
                Copy Link
            </button>
            <input id="public-support-link" type="hidden" value="{{ route('public-grievance.support') }}">
        </div>
    </div>

    <form class="filters filters--grievance{{ $canManageAll ? ' filters--grievance-admin' : '' }} card" method="GET" action="{{ route('grievances.index') }}">
        <label>
            Search
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Ticket ID, name, email, subject">
        </label>
        <label>
            Status
            <select name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @if ($canManageAll)
            <label>
                Department
                <select name="department_id">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) request('department_id') === (string) $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </label>
        @endif
        <div class="filters__actions">
            <button type="submit" class="btn btn-primary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Filter
            </button>
            <a href="{{ route('grievances.index') }}" class="btn btn-secondary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"/>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                </svg>
                Reset
            </a>
            <a
                href="{{ route('grievances.export', request()->only(['q', 'status', 'department_id'])) }}"
                class="btn btn-secondary btn-with-icon"
                title="Export the currently filtered tickets as CSV"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Export CSV
            </a>
        </div>
    </form>

    <div class="card card--table" style="margin-top:1rem">
        @if ($tickets->total() === 0)
            <div class="empty">
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                    </div>
                    <p>No grievance tickets yet</p>
                    <span>Public submissions from the support form will appear here.</span>
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Subject</th>
                            <th>Department</th>
                            <th>Citizen</th>
                            <th>Assigned To</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr>
                                <td data-label="Ticket ID" class="cell-nowrap"><code class="ticket-id">{{ $ticket->ticket_number }}</code></td>
                                <td data-label="Subject">
                                    <strong>{{ $ticket->subject }}</strong>
                                </td>
                                <td data-label="Department">{{ $ticket->department?->name ?? '—' }}</td>
                                <td data-label="Citizen">
                                    {{ $ticket->citizen_name }}
                                    <div class="muted small table-cell-note">{{ $ticket->citizen_email }}</div>
                                </td>
                                <td data-label="Assigned To">{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
                                <td data-label="Status" class="cell-nowrap">
                                    <span class="badge badge-{{ in_array($ticket->status, ['resolved', 'closed'], true) ? 'active' : 'inactive' }}">
                                        {{ $ticket->statusLabel() }}
                                    </span>
                                </td>
                                <td data-label="Submitted">{{ \App\Support\DateFormat::dateTime($ticket->created_at) }}</td>
                                <td data-label="Actions" class="actions">
                                    <a
                                        href="{{ route('grievances.show', $ticket) }}"
                                        class="btn btn-icon btn-icon--secondary"
                                        aria-label="View ticket"
                                        title="View ticket"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <span class="sr-only">View</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$tickets" />
        @endif
    </div>
</div>
@endsection
