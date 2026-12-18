@extends('layouts.admin')

@section('title', 'Campaigns')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Campaigns</h2>
            <p class="muted">Manage government campaigns and booth data</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('campaigns.create') }}" class="btn btn-primary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                New Campaign
            </a>
        </div>
    </div>

    <form class="filters filters--campaigns card" method="GET" action="{{ route('campaigns.index') }}">
        <label>
            Search
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Campaign name or description">
        </label>
        <label>
            Status
            <select name="status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </label>
        <label>
            Start date from
            <input type="date" name="start_date" value="{{ request('start_date') }}">
        </label>
        <label>
            End date to
            <input type="date" name="end_date" value="{{ request('end_date') }}">
        </label>
        <div class="header-actions" style="align-self:end">
            <button type="submit" class="btn btn-primary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Filter
            </button>
            <a href="{{ route('campaigns.index') }}" class="btn btn-secondary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"/>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                </svg>
                Reset
            </a>
        </div>
    </form>

    <div class="card card--table" style="margin-top:1rem">
        @if ($campaigns->total() === 0)
            <div class="empty">
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 10v4h4l7 7V3L8 10H4z" />
                            <path d="M16 8.5a4.5 4.5 0 0 1 0 7" />
                        </svg>
                    </div>
                    <p>{{ $hasFilters ? 'No campaigns found' : 'No campaigns yet' }}</p>
                    <span>
                        @if ($hasFilters)
                            Try adjusting your filters or reset to see all campaigns.
                        @else
                            Create your first campaign to get started.
                        @endif
                    </span>
                    @if ($hasFilters)
                        <a href="{{ route('campaigns.index') }}" class="btn btn-secondary">Reset filters</a>
                    @else
                        <a href="{{ route('campaigns.create') }}" class="btn btn-primary">+ New Campaign</a>
                    @endif
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Locations</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($campaigns as $campaign)
                            <tr>
                                <td data-label="Name">
                                    <strong>{{ $campaign->name }}</strong>
                                    @if ($campaign->description && $campaign->description !== $campaign->name)
                                        <div class="muted small table-cell-note">{{ $campaign->description }}</div>
                                    @endif
                                </td>
                                <td data-label="Status" class="cell-nowrap">
                                    <span class="badge badge-{{ $campaign->status }}">{{ $campaign->status }}</span>
                                </td>
                                <td data-label="Start Date" class="cell-nowrap">{{ \App\Support\DateFormat::date($campaign->start_date) }}</td>
                                <td data-label="End Date" class="cell-nowrap">{{ \App\Support\DateFormat::date($campaign->end_date) }}</td>
                                <td data-label="Locations">{{ $campaign->locations_count ?? 0 }}</td>
                                <td data-label="Actions" class="actions">
                                    <a href="{{ route('campaigns.locations.index', $campaign) }}" class="btn btn-icon btn-icon--secondary" aria-label="View locations" title="View locations">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <span class="sr-only">View locations</span>
                                    </a>
                                    <a href="{{ route('campaigns.edit', $campaign) }}" class="btn btn-icon btn-icon--secondary" aria-label="Edit campaign" title="Edit campaign">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                        <span class="sr-only">Edit campaign</span>
                                    </a>
                                    @if ($campaign->status === 'active')
                                        <form method="POST" action="{{ route('campaigns.deactivate', $campaign) }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="btn btn-icon btn-icon--warning" aria-label="Deactivate campaign" title="Deactivate campaign">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                                                <span class="sr-only">Deactivate campaign</span>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('campaigns.activate', $campaign) }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="btn btn-icon btn-icon--success" aria-label="Activate campaign" title="Activate campaign">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                                <span class="sr-only">Activate campaign</span>
                                            </button>
                                        </form>
                                    @endif
                                    <form
                                        method="POST"
                                        action="{{ route('campaigns.destroy', $campaign) }}"
                                        class="inline-form"
                                        data-confirm="Delete &quot;{{ $campaign->name }}&quot; and all its locations? This cannot be undone."
                                        data-confirm-title="Delete Campaign?"
                                        data-confirm-danger="true"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-icon btn-icon--danger" aria-label="Delete campaign" title="Delete campaign">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                            <span class="sr-only">Delete campaign</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$campaigns" />
        @endif
    </div>
</div>
@endsection
