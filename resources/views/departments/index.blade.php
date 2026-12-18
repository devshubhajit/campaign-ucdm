@extends('layouts.admin')

@section('title', 'Departments')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Departments</h2>
            <p class="muted">Create and manage departments for office logins</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('departments.create') }}" class="btn btn-primary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                New Department
            </a>
        </div>
    </div>

    <form class="filters filters--departments card" method="GET" action="{{ route('departments.index') }}">
        <label>
            Search
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Department name or description">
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
            Created from
            <input type="date" name="created_from" value="{{ request('created_from') }}">
        </label>
        <label>
            Created to
            <input type="date" name="created_to" value="{{ request('created_to') }}">
        </label>
        <div class="header-actions" style="align-self:end">
            <button type="submit" class="btn btn-primary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Filter
            </button>
            <a href="{{ route('departments.index') }}" class="btn btn-secondary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"/>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                </svg>
                Reset
            </a>
        </div>
    </form>

    <div class="card card--table" style="margin-top:1rem">
        @if ($departments->total() === 0)
            <div class="empty">
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 21h18" />
                            <path d="M5 21V7l8-4v18" />
                            <path d="M19 21V11l-6-4" />
                            <path d="M9 9v.01" />
                            <path d="M9 12v.01" />
                            <path d="M9 15v.01" />
                            <path d="M9 18v.01" />
                        </svg>
                    </div>
                    <p>{{ $hasFilters ? 'No departments found' : 'No departments yet' }}</p>
                    <span>
                        @if ($hasFilters)
                            Try adjusting your filters or reset to see all departments.
                        @else
                            Create your first department to assign office logins.
                        @endif
                    </span>
                    @if ($hasFilters)
                        <a href="{{ route('departments.index') }}" class="btn btn-secondary">Reset filters</a>
                    @else
                        <a href="{{ route('departments.create') }}" class="btn btn-primary">+ New Department</a>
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
                            <th>Users</th>
                            <th>Created Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($departments as $department)
                            <tr>
                                <td data-label="Name">
                                    <strong>{{ $department->name }}</strong>
                                    @if ($department->description)
                                        <div class="muted small table-cell-note">{{ $department->description }}</div>
                                    @endif
                                </td>
                                <td data-label="Status" class="cell-nowrap">
                                    <span class="badge badge-{{ $department->status }}">{{ $department->status }}</span>
                                </td>
                                <td data-label="Users">{{ $department->users_count ?? 0 }}</td>
                                <td data-label="Created Date" class="cell-nowrap">{{ \App\Support\DateFormat::date($department->created_at) }}</td>
                                <td data-label="Actions" class="actions">
                                    <a href="{{ route('departments.parameters.index', $department) }}" class="btn btn-icon btn-icon--secondary" aria-label="Create parameter" title="Create parameter">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
                                        <span class="sr-only">Create parameter</span>
                                    </a>
                                    <a href="{{ route('departments.edit', $department) }}" class="btn btn-icon btn-icon--secondary" aria-label="Edit department" title="Edit department">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                        <span class="sr-only">Edit department</span>
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('departments.destroy', $department) }}"
                                        class="inline-form"
                                        data-confirm="Delete department &quot;{{ $department->name }}&quot;? This cannot be undone."
                                        data-confirm-title="Delete Department?"
                                        data-confirm-danger="true"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-icon btn-icon--danger" aria-label="Delete department" title="Delete department">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                            <span class="sr-only">Delete department</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$departments" />
        @endif
    </div>
</div>
@endsection
