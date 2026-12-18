@extends('layouts.admin')

@section('title', 'Alloted Officers')

@php
    $forceOfficerModal = $errors->any() && filled(old('_officer_mode'));
    $forceOfficerMode = old('_officer_mode', 'create');
    $forceOfficerId = old('_officer_id');
@endphp

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Alloted Officers</h2>
            <p class="muted">CAA Officer accounts linked to imported report sheets</p>
        </div>
        @if ($canManage)
            <div class="header-actions">
                <button type="button" class="btn btn-primary btn-with-icon" data-open-caa-officer-modal>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="8.5" cy="7" r="4"/>
                        <line x1="20" y1="8" x2="20" y2="14"/>
                        <line x1="23" y1="11" x2="17" y2="11"/>
                    </svg>
                    Add Officer
                </button>
            </div>
        @endif
    </div>

    <form class="filters filters--daily card" method="GET" action="{{ route('caa-operations.officers') }}">
        <div class="filters__row filters__row--caa-officers">
            <label>
                Search
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, username, or email">
            </label>
            <label>
                Status
                <select name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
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
            <a href="{{ route('caa-operations.officers') }}" class="btn btn-secondary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"/>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                </svg>
                Reset
            </a>
        </div>
    </form>

    <div class="card card--table caa-table-card" style="margin-top:1rem">
        @if ($officers->total() === 0)
            <div class="empty">
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <p>{{ $hasFilters ? 'No officers match your search' : 'No CAA officers yet' }}</p>
                    <span>
                        @if ($hasFilters)
                            Try another userid or officer name.
                        @elseif ($canManage)
                            Import a CAA sheet or add an officer manually.
                        @else
                            Imported or created CAA officers will appear here.
                        @endif
                    </span>
                    @if ($canManage && ! $hasFilters)
                        <button type="button" class="btn btn-primary" style="margin-top:0.85rem" data-open-caa-officer-modal>+ Add Officer</button>
                    @endif
                </div>
            </div>
        @else
            <div class="table-wrap caa-table-wrap">
                <table class="table caa-table caa-table--compact">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Total files</th>
                            <th>Under Process</th>
                            <th>Fresh Application</th>
                            <th class="caa-table__actions">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($officers as $officer)
                            @php
                                $stats = $fileStats->get($officer->allotted_userid);
                                $totalFiles = (int) ($stats->total_files ?? 0);
                                $underProcess = (int) ($stats->under_process_count ?? 0);
                                $freshApplication = (int) ($stats->fresh_application_count ?? 0);
                            @endphp
                            <tr>
                                <td data-label="Username" class="cell-nowrap">
                                    <code class="caa-table__code">{{ $officer->allotted_userid ?: '—' }}</code>
                                </td>
                                <td data-label="Name">
                                    <span class="caa-table__primary">{{ $officer->name ?: '—' }}</span>
                                </td>
                                <td data-label="Email">
                                    <span class="caa-table__email" title="{{ $officer->email }}">{{ $officer->email ?: '—' }}</span>
                                </td>
                                <td data-label="Department">
                                    {{ $officer->department?->name ?: '—' }}
                                </td>
                                <td data-label="Status" class="cell-nowrap">
                                    <span class="badge badge-{{ $officer->status }}">{{ ucfirst($officer->status) }}</span>
                                </td>
                                <td data-label="Total files">
                                    <span class="caa-table__metric">{{ number_format($totalFiles) }}</span>
                                </td>
                                <td data-label="Under Process">
                                    <span class="caa-pill caa-pill--under_process">{{ number_format($underProcess) }}</span>
                                </td>
                                <td data-label="Fresh Application">
                                    <span class="caa-pill caa-pill--fresh_application">{{ number_format($freshApplication) }}</span>
                                </td>
                                <td data-label="Action" class="caa-table__actions cell-nowrap">
                                    <a
                                        href="{{ route('caa-operations.index', ['officer' => $officer->allotted_userid]) }}"
                                        class="btn btn-icon btn-icon--secondary"
                                        aria-label="View files for this officer"
                                        title="View files"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                            <polyline points="14 2 14 8 20 8"/>
                                            <line x1="16" y1="13" x2="8" y2="13"/>
                                            <line x1="16" y1="17" x2="8" y2="17"/>
                                        </svg>
                                        <span class="sr-only">View files</span>
                                    </a>
                                    @if ($canManage)
                                        <button
                                            type="button"
                                            class="btn btn-icon btn-icon--secondary"
                                            data-edit-caa-officer
                                            data-id="{{ $officer->id }}"
                                            data-name="{{ $officer->name }}"
                                            data-allotted-userid="{{ $officer->allotted_userid }}"
                                            data-email="{{ $officer->email }}"
                                            data-department-id="{{ $officer->department_id }}"
                                            data-status="{{ $officer->status }}"
                                            data-update-url="{{ route('caa-operations.officers.update', $officer) }}"
                                            aria-label="Edit officer"
                                            title="Edit officer"
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 20h9"/>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                            </svg>
                                            <span class="sr-only">Edit officer</span>
                                        </button>
                                        @unless (auth()->user()->is($officer))
                                            <form
                                                method="POST"
                                                action="{{ route('caa-operations.officers.destroy', $officer) }}"
                                                class="inline-form"
                                                data-confirm="Delete CAA officer “{{ $officer->name }}”? CAA file records will be kept."
                                                data-confirm-title="Delete Officer?"
                                                data-confirm-danger="true"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-icon btn-icon--danger" aria-label="Delete officer" title="Delete officer">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polyline points="3 6 5 6 21 6"/>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    </svg>
                                                    <span class="sr-only">Delete officer</span>
                                                </button>
                                            </form>
                                        @endunless
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$officers" />
        @endif
    </div>

    @if ($canManage)
        <div
            class="modal-overlay"
            data-caa-officer-modal
            data-store-url="{{ route('caa-operations.officers.store') }}"
            data-force-open="{{ $forceOfficerModal ? '1' : '0' }}"
            data-force-mode="{{ $forceOfficerMode }}"
            data-force-id="{{ $forceOfficerId }}"
            @unless ($forceOfficerModal) hidden @endunless
        >
            <form
                class="modal card modal--caa-officer"
                method="POST"
                action="{{ $forceOfficerMode === 'edit' && filled($forceOfficerId) ? route('caa-operations.officers.update', $forceOfficerId) : route('caa-operations.officers.store') }}"
                data-caa-officer-form
                novalidate
                onclick="event.stopPropagation()"
            >
                @csrf
                <input type="hidden" name="_method" value="{{ $forceOfficerMode === 'edit' ? 'PUT' : 'POST' }}" data-caa-officer-method>
                <input type="hidden" name="_officer_mode" value="{{ $forceOfficerMode }}" data-caa-officer-mode>
                <input type="hidden" name="_officer_id" value="{{ $forceOfficerId }}" data-caa-officer-id>

                <div class="modal__header">
                    <h3 data-caa-officer-title>{{ $forceOfficerMode === 'edit' ? 'Edit CAA Officer' : 'Add CAA Officer' }}</h3>
                    <p class="muted" style="margin:0.35rem 0 0">Role is always set to CAA Officer. Username is required for login.</p>
                </div>

                <div class="modal__body form-grid">
                    <label>
                        Name<span class="required-mark" aria-hidden="true">*</span>
                        <input
                            name="name"
                            value="{{ old('name') }}"
                            class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
                            data-caa-officer-name
                            autocomplete="name"
                            required
                        >
                        <span class="field-error{{ $errors->has('name') ? ' field-error--active' : '' }}" data-error-for="name">@error('name'){{ $message }}@enderror</span>
                    </label>

                    <label>
                        Username (Alloted Userid)<span class="required-mark" aria-hidden="true">*</span>
                        <input
                            name="allotted_userid"
                            value="{{ old('allotted_userid') }}"
                            class="{{ $errors->has('allotted_userid') ? 'is-invalid' : '' }}"
                            data-caa-officer-userid
                            autocomplete="username"
                            placeholder="Used as login username"
                            required
                        >
                        <span class="muted small">Required. Used to sign in with username + password.</span>
                        <span class="field-error{{ $errors->has('allotted_userid') ? ' field-error--active' : '' }}" data-error-for="allotted_userid">@error('allotted_userid'){{ $message }}@enderror</span>
                    </label>

                    <label class="full-width">
                        Email
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="{{ $errors->has('email') ? 'is-invalid' : '' }}"
                            data-caa-officer-email
                            autocomplete="email"
                            placeholder="Optional"
                        >
                        <span class="muted small">Optional. Leave blank if not needed.</span>
                        <span class="field-error{{ $errors->has('email') ? ' field-error--active' : '' }}" data-error-for="email">@error('email'){{ $message }}@enderror</span>
                    </label>

                    <label>
                        Department
                        <select
                            name="department_id"
                            data-caa-officer-department
                            class="{{ $errors->has('department_id') ? 'is-invalid' : '' }}"
                        >
                            <option value="">No department</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                                    {{ $department->name }}{{ $department->status === 'inactive' ? ' (inactive)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <span class="field-error{{ $errors->has('department_id') ? ' field-error--active' : '' }}" data-error-for="department_id">@error('department_id'){{ $message }}@enderror</span>
                    </label>

                    <label>
                        Status<span class="required-mark" aria-hidden="true">*</span>
                        <select name="status" data-caa-officer-status class="{{ $errors->has('status') ? 'is-invalid' : '' }}">
                            <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', 'active') === 'inactive')>Inactive</option>
                        </select>
                        <span class="field-error{{ $errors->has('status') ? ' field-error--active' : '' }}" data-error-for="status">@error('status'){{ $message }}@enderror</span>
                    </label>

                    <label>
                        Password<span class="required-mark" data-caa-officer-password-required aria-hidden="true">*</span>
                        <input
                            type="password"
                            name="password"
                            class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                            data-caa-officer-password
                            autocomplete="new-password"
                            placeholder="{{ $forceOfficerMode === 'edit' ? 'Leave blank to keep current password' : '' }}"
                        >
                        <span class="field-error{{ $errors->has('password') ? ' field-error--active' : '' }}" data-error-for="password">@error('password'){{ $message }}@enderror</span>
                    </label>

                    <label>
                        Confirm password<span class="required-mark" data-caa-officer-password-required aria-hidden="true">*</span>
                        <input
                            type="password"
                            name="password_confirmation"
                            class="{{ $errors->has('password_confirmation') ? 'is-invalid' : '' }}"
                            data-caa-officer-password-confirmation
                            autocomplete="new-password"
                        >
                        <span class="field-error{{ $errors->has('password_confirmation') ? ' field-error--active' : '' }}" data-error-for="password_confirmation">@error('password_confirmation'){{ $message }}@enderror</span>
                    </label>
                </div>

                <div class="modal__footer form-actions">
                    <button type="button" class="btn btn-secondary" data-close-caa-officer-modal>Cancel</button>
                    <button type="submit" class="btn btn-primary" data-caa-officer-submit>
                        {{ $forceOfficerMode === 'edit' ? 'Update Officer' : 'Create Officer' }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
