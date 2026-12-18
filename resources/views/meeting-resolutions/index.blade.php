@extends('layouts.admin')

@section('title', 'Meeting Resolution')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Meeting Resolution</h2>
            <p class="muted">Record meeting points & attendance, generate resolutions, and upload PDF copies</p>
        </div>
        <div class="header-actions">
            @if ($canManage)
                <a href="{{ route('meeting-resolutions.create') }}" class="btn btn-primary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    Add Meeting
                </a>
            @endif
        </div>
    </div>

    <form class="filters filters--daily card" method="GET" action="{{ route('meeting-resolutions.index') }}">
        <div class="filters__row filters__row--admin">
            <label>
                Search
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Title, venue, chairperson, department">
            </label>
            @if ($isAdminViewer)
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
            @endif
            <label>
                Status
                <select name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Date from
                <input type="date" name="meeting_date_from" value="{{ request('meeting_date_from') }}">
            </label>
            <label>
                Date to
                <input type="date" name="meeting_date_to" value="{{ request('meeting_date_to') }}">
            </label>
        </div>
        <div class="filters__actions">
            <button type="submit" class="btn btn-primary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Filter
            </button>
            <a href="{{ route('meeting-resolutions.index') }}" class="btn btn-secondary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"/>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                </svg>
                Reset
            </a>
        </div>
    </form>

    <div class="card card--table" style="margin-top:1rem">
        @if ($meetings->total() === 0)
            <div class="empty">
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                    </div>
                    <p>{{ $hasFilters ? 'No meeting resolutions found' : 'No meeting resolutions yet' }}</p>
                    <span>
                        @if ($hasFilters)
                            Try adjusting your filters or reset to see all meetings.
                        @elseif ($canManage)
                            Create a meeting, add points & attendance, then generate the resolution.
                        @else
                            Meeting resolutions shared with your login will appear here.
                        @endif
                    </span>
                    @if ($hasFilters)
                        <a href="{{ route('meeting-resolutions.index') }}" class="btn btn-secondary">Reset filters</a>
                    @elseif ($canManage)
                        <a href="{{ route('meeting-resolutions.create') }}" class="btn btn-primary">+ Add Meeting</a>
                    @endif
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Title</th>
                            <th>Department</th>
                            <th>Points</th>
                            <th>Attendance</th>
                            <th>Status</th>
                            <th>PDF</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($meetings as $meeting)
                            <tr>
                                <td data-label="Date" class="cell-nowrap"><strong>{{ \App\Support\DateFormat::date($meeting->meeting_date) }}</strong></td>
                                <td data-label="Title">{{ $meeting->title }}</td>
                                <td data-label="Department">{{ $meeting->department?->name ?? 'General' }}</td>
                                <td data-label="Points">{{ $meeting->points_count }}</td>
                                <td data-label="Attendance">{{ $meeting->attendees_count }}</td>
                                <td data-label="Status">
                                    <span class="badge badge-{{ $meeting->status === 'finalized' ? 'active' : 'inactive' }}">
                                        {{ $meeting->statusLabel() }}
                                    </span>
                                </td>
                                <td data-label="PDF">{{ $meeting->hasUploadedPdf() ? 'Yes' : '—' }}</td>
                                <td data-label="Updated" class="cell-nowrap">{{ \App\Support\DateFormat::dateTime($meeting->updated_at) }}</td>
                                <td data-label="Actions" class="actions">
                                    <a
                                        href="{{ route('meeting-resolutions.show', $meeting) }}"
                                        class="btn btn-icon btn-icon--secondary"
                                        aria-label="View meeting resolution"
                                        title="View resolution"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <span class="sr-only">View</span>
                                    </a>
                                    @if ($canManage)
                                        <a
                                            href="{{ route('meeting-resolutions.edit', $meeting) }}"
                                            class="btn btn-icon btn-icon--secondary"
                                            aria-label="Edit meeting resolution"
                                            title="Edit meeting"
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                            <span class="sr-only">Edit</span>
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('meeting-resolutions.destroy', $meeting) }}"
                                            class="inline-form"
                                            data-confirm="Delete meeting resolution “{{ $meeting->title }}”?"
                                            data-confirm-title="Delete Meeting Resolution?"
                                            data-confirm-danger="true"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-icon btn-icon--danger" aria-label="Delete meeting resolution" title="Delete">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                <span class="sr-only">Delete</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$meetings" />
        @endif
    </div>
</div>
@endsection
