@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Dashboard</h2>
            <p class="muted">
                @if ($department)
                    Fact sheet overview for <strong>{{ $department->name }}</strong>
                @else
                    Fact sheet overview
                @endif
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('fact-sheets.create') }}" class="btn btn-primary">+ Add Fact Sheet</a>
        </div>
    </div>

    <div class="dashboard-stats">
        <div class="dashboard-stat">
            <div class="dashboard-stat__icon dashboard-stat__icon--campaigns">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
            </div>
            <div>
                <p class="dashboard-stat__label">Total entries</p>
                <p class="dashboard-stat__value">{{ $stats['total_entries'] }}</p>
                <p class="dashboard-stat__meta">All fact sheets</p>
            </div>
        </div>

        <div class="dashboard-stat">
            <div class="dashboard-stat__icon dashboard-stat__icon--locations">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
            </div>
            <div>
                <p class="dashboard-stat__label">This month</p>
                <p class="dashboard-stat__value">{{ $stats['entries_this_month'] }}</p>
                <p class="dashboard-stat__meta">Entries submitted</p>
            </div>
        </div>

        <div class="dashboard-stat">
            <div class="dashboard-stat__icon dashboard-stat__icon--status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
            </div>
            <div>
                <p class="dashboard-stat__label">Today</p>
                <p class="dashboard-stat__value dashboard-stat__value--badge">
                    <span class="badge badge-{{ $stats['today_filled'] ? 'active' : 'inactive' }}">
                        {{ $stats['today_filled'] ? 'Filled' : 'Pending' }}
                    </span>
                </p>
                <p class="dashboard-stat__meta">
                    @if ($todayEntry)
                        <a href="{{ route('fact-sheets.edit', $todayEntry) }}">Edit today’s entry</a>
                    @else
                        Not submitted yet
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="card card--table" style="margin-top: 1.5rem;">
        <div class="dashboard-section-header">
            <div>
                <h3>Recent Fact Sheets</h3>
                <p class="muted">Your latest department submissions</p>
            </div>
            @if ($recentEntries->isNotEmpty())
                <a href="{{ route('fact-sheets.index') }}" class="btn btn-secondary btn-sm">View all</a>
            @endif
        </div>

        @if ($recentEntries->isEmpty())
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
                    <p>No fact sheet entries yet</p>
                    <span>Start by adding today’s department data.</span>
                    <a href="{{ route('fact-sheets.create') }}" class="btn btn-primary">+ Add Fact Sheet</a>
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Department</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentEntries as $entry)
                            <tr>
                                <td data-label="Date"><strong>{{ \App\Support\DateFormat::date($entry->entry_date) }}</strong></td>
                                <td data-label="Department">{{ $entry->department?->name ?? '—' }}</td>
                                <td data-label="Updated">{{ \App\Support\DateFormat::dateTime($entry->updated_at) }}</td>
                                <td data-label="Actions" class="actions">
                                    <a href="{{ route('fact-sheets.edit', $entry) }}" class="btn btn-icon btn-icon--secondary" aria-label="Edit" title="Edit">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                        <span class="sr-only">Edit</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
