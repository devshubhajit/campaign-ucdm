@extends('layouts.admin')

@section('title', 'Office Logins')
@section('inline_errors', '1')

@php
    $forceOfficeLoginModal = $errors->any() && filled(old('_office_login_mode'));
    $forceOfficeLoginMode = old('_office_login_mode', 'create');
    $forceOfficeLoginId = old('_office_login_id');
@endphp

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Office Logins</h2>
            <p class="muted">Create users by role and department</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-primary btn-with-icon" data-open-office-login-modal>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                New Office Login
            </button>
        </div>
    </div>

    <form class="filters filters--daily card" method="GET" action="{{ route('office-logins.index') }}">
        <div class="filters__row filters__row--office-logins">
            <label>
                Search
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, username, or email">
            </label>
            <label>
                Department
                <select name="department_id">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) request('department_id') === (string) $department->id)>
                            {{ $department->name }}{{ $department->status === 'inactive' ? ' (inactive)' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                Role
                <select name="role">
                    <option value="">All roles</option>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Status
                <select name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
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
            <a href="{{ route('office-logins.index') }}" class="btn btn-secondary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"/>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                </svg>
                Reset
            </a>
        </div>
    </form>

    <div class="card card--table" style="margin-top:1rem">
        @if ($users->total() === 0)
            <div class="empty">
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                    </div>
                    <p>{{ $hasFilters ? 'No office logins found' : 'No office logins yet' }}</p>
                    <span>
                        @if ($hasFilters)
                            Try adjusting your filters or reset to see all users.
                        @else
                            Create users and assign them by role and department.
                        @endif
                    </span>
                    @if ($hasFilters)
                        <a href="{{ route('office-logins.index') }}" class="btn btn-secondary">Reset filters</a>
                    @else
                        <button type="button" class="btn btn-primary" data-open-office-login-modal>+ New Office Login</button>
                    @endif
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $officeUser)
                            <tr>
                                <td data-label="Name"><strong>{{ $officeUser->name }}</strong></td>
                                <td data-label="Username" class="cell-nowrap">
                                    @if (filled($officeUser->allotted_userid))
                                        <code class="caa-table__code">{{ $officeUser->allotted_userid }}</code>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-label="Email">{{ $officeUser->email ?: '—' }}</td>
                                <td data-label="Department">{{ $officeUser->department?->name ?: '—' }}</td>
                                <td data-label="Role" class="cell-nowrap">{{ $officeUser->roleLabel() }}</td>
                                <td data-label="Status" class="cell-nowrap">
                                    <span
                                        class="badge badge-{{ $officeUser->status }}"
                                        data-user-status="{{ $officeUser->id }}"
                                    >{{ $officeUser->status }}</span>
                                </td>
                                <td data-label="Actions" class="actions">
                                    <button
                                        type="button"
                                        class="btn btn-icon btn-icon--secondary"
                                        data-edit-office-login
                                        data-id="{{ $officeUser->id }}"
                                        data-name="{{ $officeUser->name }}"
                                        data-allotted-userid="{{ $officeUser->allotted_userid }}"
                                        data-email="{{ $officeUser->email }}"
                                        data-department-id="{{ $officeUser->department_id }}"
                                        data-role="{{ $officeUser->role }}"
                                        data-status="{{ $officeUser->status }}"
                                        data-update-url="{{ route('office-logins.update', $officeUser) }}"
                                        aria-label="Edit office login"
                                        title="Edit office login"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                        <span class="sr-only">Edit office login</span>
                                    </button>
                                    @if (! auth()->user()->is($officeUser))
                                        @php
                                            $nextStatus = $officeUser->status === 'active' ? 'inactive' : 'active';
                                            $statusAction = $nextStatus === 'active' ? 'Enable' : 'Disable';
                                        @endphp
                                        <button
                                            type="button"
                                            class="btn btn-icon {{ $nextStatus === 'active' ? 'btn-icon--success' : 'btn-icon--warning' }}"
                                            data-user-status-toggle
                                            data-url="{{ route('office-logins.status', $officeUser) }}"
                                            data-user-id="{{ $officeUser->id }}"
                                            data-user-name="{{ $officeUser->name }}"
                                            data-next-status="{{ $nextStatus }}"
                                            aria-label="{{ $statusAction }} {{ $officeUser->name }}"
                                            title="{{ $statusAction }} office login"
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M18.36 6.64a9 9 0 1 1-12.73 0"/>
                                                <line x1="12" y1="2" x2="12" y2="12"/>
                                            </svg>
                                            <span class="sr-only">{{ $statusAction }} office login</span>
                                        </button>
                                        <form
                                            method="POST"
                                            action="{{ route('office-logins.destroy', $officeUser) }}"
                                            class="inline-form"
                                            data-confirm="Delete office login &quot;{{ $officeUser->name }}&quot;? This cannot be undone."
                                            data-confirm-title="Delete Office Login?"
                                            data-confirm-danger="true"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-icon btn-icon--danger" aria-label="Delete office login" title="Delete office login">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                <span class="sr-only">Delete office login</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$users" />
        @endif
    </div>

    <div
        class="modal-overlay"
        data-office-login-modal
        data-store-url="{{ route('office-logins.store') }}"
        data-force-open="{{ $forceOfficeLoginModal ? '1' : '0' }}"
        data-force-mode="{{ $forceOfficeLoginMode }}"
        data-force-id="{{ $forceOfficeLoginId }}"
        @unless ($forceOfficeLoginModal) hidden @endunless
    >
        <form
            class="modal card modal--office-login"
            method="POST"
            action="{{ $forceOfficeLoginMode === 'edit' && filled($forceOfficeLoginId) ? route('office-logins.update', $forceOfficeLoginId) : route('office-logins.store') }}"
            data-office-login-form
            data-is-edit="{{ $forceOfficeLoginMode === 'edit' ? '1' : '0' }}"
            novalidate
            onclick="event.stopPropagation()"
        >
            @csrf
            <input type="hidden" name="_method" value="{{ $forceOfficeLoginMode === 'edit' ? 'PUT' : 'POST' }}" data-office-login-method>
            <input type="hidden" name="_office_login_mode" value="{{ $forceOfficeLoginMode }}" data-office-login-mode>
            <input type="hidden" name="_office_login_id" value="{{ $forceOfficeLoginId }}" data-office-login-id>

            <div class="modal__header">
                <h3 data-office-login-title>{{ $forceOfficeLoginMode === 'edit' ? 'Edit Office Login' : 'New Office Login' }}</h3>
                <p class="muted" style="margin:0.35rem 0 0">Assign role and department for portal access.</p>
            </div>

            <div class="modal__body form-grid">
                <label>
                    Name<span class="required-mark" aria-hidden="true">*</span>
                    <input
                        name="name"
                        value="{{ old('name') }}"
                        class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
                        data-office-login-name
                        autocomplete="name"
                        required
                    >
                    <span class="field-error{{ $errors->has('name') ? ' field-error--active' : '' }}" data-error-for="name">@error('name'){{ $message }}@enderror</span>
                </label>

                <label>
                    Username<span class="required-mark" aria-hidden="true">*</span>
                    <input
                        name="allotted_userid"
                        value="{{ old('allotted_userid') }}"
                        class="{{ $errors->has('allotted_userid') ? 'is-invalid' : '' }}"
                        data-office-login-userid
                        autocomplete="username"
                        placeholder="Used as login username"
                        required
                    >
                    <span class="field-error{{ $errors->has('allotted_userid') ? ' field-error--active' : '' }}" data-error-for="allotted_userid">@error('allotted_userid'){{ $message }}@enderror</span>
                </label>

                <label>
                    Email
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="{{ $errors->has('email') ? 'is-invalid' : '' }}"
                        data-office-login-email
                        autocomplete="email"
                        placeholder="Optional"
                    >
                    <span class="field-error{{ $errors->has('email') ? ' field-error--active' : '' }}" data-error-for="email">@error('email'){{ $message }}@enderror</span>
                </label>

                <label>
                    Department
                    <span class="required-mark" data-department-required-mark @if (old('role', 'adm') !== \App\Models\User::ROLE_ADDITIONAL_ACCOUNT) hidden @endif aria-hidden="true">*</span>
                    <select
                        name="department_id"
                        data-office-login-department
                        class="{{ $errors->has('department_id') ? 'is-invalid' : '' }}"
                    >
                        <option value="">No department</option>
                        @foreach ($formDepartments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                                {{ $department->name }}{{ $department->status === 'inactive' ? ' (inactive)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <span class="field-error{{ $errors->has('department_id') ? ' field-error--active' : '' }}" data-error-for="department_id">@error('department_id'){{ $message }}@enderror</span>
                </label>

                <label>
                    Role<span class="required-mark" aria-hidden="true">*</span>
                    <select
                        name="role"
                        data-office-login-role
                        class="{{ $errors->has('role') ? 'is-invalid' : '' }}"
                        required
                    >
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', 'adm') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="field-error{{ $errors->has('role') ? ' field-error--active' : '' }}" data-error-for="role">@error('role'){{ $message }}@enderror</span>
                </label>

                <label>
                    Status<span class="required-mark" aria-hidden="true">*</span>
                    <select
                        name="status"
                        data-office-login-status
                        class="{{ $errors->has('status') ? 'is-invalid' : '' }}"
                        required
                    >
                        <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', 'active') === 'inactive')>Inactive</option>
                    </select>
                    <span class="field-error{{ $errors->has('status') ? ' field-error--active' : '' }}" data-error-for="status">@error('status'){{ $message }}@enderror</span>
                </label>

                <label>
                    Password<span class="required-mark" data-office-login-password-required aria-hidden="true">*</span>
                    <input
                        type="password"
                        name="password"
                        class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                        data-office-login-password
                        autocomplete="new-password"
                        placeholder="{{ $forceOfficeLoginMode === 'edit' ? 'Leave blank to keep current password' : '' }}"
                    >
                    <span class="field-error{{ $errors->has('password') ? ' field-error--active' : '' }}" data-error-for="password">@error('password'){{ $message }}@enderror</span>
                </label>

                <label>
                    Confirm password<span class="required-mark" data-office-login-password-required aria-hidden="true">*</span>
                    <input
                        type="password"
                        name="password_confirmation"
                        class="{{ $errors->has('password_confirmation') ? 'is-invalid' : '' }}"
                        data-office-login-password-confirmation
                        autocomplete="new-password"
                    >
                    <span class="field-error{{ $errors->has('password_confirmation') ? ' field-error--active' : '' }}" data-error-for="password_confirmation">@error('password_confirmation'){{ $message }}@enderror</span>
                </label>
            </div>

            <div class="modal__footer form-actions">
                <button type="button" class="btn btn-secondary" data-close-office-login-modal>Cancel</button>
                <button type="submit" class="btn btn-primary" data-office-login-submit>
                    {{ $forceOfficeLoginMode === 'edit' ? 'Update Office Login' : 'Create Office Login' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
