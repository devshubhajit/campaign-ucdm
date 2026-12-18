@extends('layouts.admin')

@section('title', 'Fact Sheet')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Fact Sheet</h2>
            <p class="muted">
                @if ($isAdmin)
                    View all department fact sheet submissions
                @elseif ($department)
                    Daily data entry for <strong>{{ $department->name }}</strong>
                @else
                    Daily department data entry
                @endif
            </p>
        </div>
        <div class="header-actions">
            @if ($isAdditionalAccount && ! $needsDepartment)
                <a href="{{ route('fact-sheets.create') }}" class="btn btn-primary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    Add Today’s Entry
                </a>
            @endif
        </div>
    </div>

    @if ($needsDepartment)
        <div class="card">
            <div class="empty-state">
                <div class="empty-state__icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18" />
                        <path d="M5 21V7l8-4v18" />
                        <path d="M19 21V11l-6-4" />
                    </svg>
                </div>
                <p>No department assigned</p>
                <span>Ask a Super Admin to assign a department to your Office Login account.</span>
            </div>
        </div>
    @else
        <form class="filters filters--daily card" method="GET" action="{{ route('fact-sheets.index') }}">
            <div class="filters__row{{ $isAdmin ? ' filters__row--admin' : ' filters__row--dates' }}">
                @if ($isAdmin)
                    <label>
                        Search
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="User name, email, or department">
                    </label>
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
                        Submitted by
                        <select name="user_id">
                            <option value="">All users</option>
                            @foreach ($submitters as $submitter)
                                <option value="{{ $submitter->id }}" @selected((string) request('user_id') === (string) $submitter->id)>
                                    {{ $submitter->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label>
                    Date from
                    <input type="date" name="entry_date_from" value="{{ request('entry_date_from') }}">
                </label>
                <label>
                    Date to
                    <input type="date" name="entry_date_to" value="{{ request('entry_date_to') }}">
                </label>
            </div>
            <div class="filters__actions">
                <button type="submit" class="btn btn-primary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    Filter
                </button>
                <a href="{{ route('fact-sheets.index') }}" class="btn btn-secondary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="1 4 1 10 7 10"/>
                        <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                    </svg>
                    Reset
                </a>
            </div>
        </form>

        <div class="card card--table" style="margin-top:1rem">
            @if ($entries->total() === 0)
                <div class="empty">
                    <div class="empty-state">
                        <div class="empty-state__icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="8" y1="13" x2="16" y2="13"/>
                                <line x1="8" y1="17" x2="16" y2="17"/>
                            </svg>
                        </div>
                        <p>{{ $hasFilters ? 'No fact sheet entries found' : 'No fact sheet entries yet' }}</p>
                        <span>
                            @if ($hasFilters)
                                Try adjusting your filters or reset to see all entries.
                            @elseif ($isAdmin)
                                Entries submitted by Additional Account users will appear here.
                            @else
                                Fill your department parameters for today’s date.
                            @endif
                        </span>
                        @if ($hasFilters)
                            <a href="{{ route('fact-sheets.index') }}" class="btn btn-secondary">Reset filters</a>
                        @elseif ($isAdditionalAccount)
                            <a href="{{ route('fact-sheets.create') }}" class="btn btn-primary">+ Add Today’s Entry</a>
                        @endif
                    </div>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table table--stack">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Department</th>
                                @if ($isAdmin)
                                    <th>Submitted By</th>
                                @endif
                                <th>Added By</th>
                                <th>Last Edited By</th>
                                <th>Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($entries as $entry)
                                <tr>
                                    <td data-label="Date" class="cell-nowrap"><strong>{{ \App\Support\DateFormat::date($entry->entry_date) }}</strong></td>
                                    <td data-label="Department">{{ $entry->department?->name ?? '—' }}</td>
                                    @if ($isAdmin)
                                        <td data-label="Submitted By">{{ $entry->user?->name ?? '—' }}</td>
                                    @endif
                                    <td data-label="Added By">{{ $entry->creator?->name ?? '—' }}</td>
                                    <td data-label="Last Edited By">{{ $entry->updater?->name ?? '—' }}</td>
                                    <td data-label="Updated" class="cell-nowrap">{{ \App\Support\DateFormat::dateTime($entry->updated_at) }}</td>
                                    <td data-label="Actions" class="actions">
                                        <a
                                            href="{{ route('fact-sheets.edit', $entry) }}"
                                            class="btn btn-icon btn-icon--secondary"
                                            aria-label="{{ $isAdmin ? 'View / edit fact sheet' : 'Edit fact sheet' }}"
                                            title="{{ $isAdmin ? 'View / edit fact sheet' : 'Edit fact sheet' }}"
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                            <span class="sr-only">Edit</span>
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('fact-sheets.destroy', $entry) }}"
                                            class="inline-form"
                                            data-confirm="Delete fact sheet for {{ \App\Support\DateFormat::date($entry->entry_date) }}? This will be tracked in the activity log."
                                            data-confirm-title="Delete Fact Sheet?"
                                            data-confirm-danger="true"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-icon btn-icon--danger" aria-label="Delete fact sheet" title="Delete fact sheet">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                <span class="sr-only">Delete</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-pagination :paginator="$entries" />
            @endif
        </div>
    @endif
</div>
@endsection
