@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Department' : 'Create Department')
@section('inline_errors', '1')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>{{ $isEdit ? 'Edit Department' : 'Create Department' }}</h2>
            <a href="{{ route('departments.index') }}" class="muted">← Back to departments</a>
        </div>
    </div>

    <form
        class="card form-grid"
        method="POST"
        action="{{ $isEdit ? route('departments.update', $department) : route('departments.store') }}"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <label>
            Name<span class="required-mark" aria-hidden="true">*</span>
            <input
                name="name"
                value="{{ old('name', $department->name) }}"
                class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                aria-describedby="error-name"
            >
            <span id="error-name" class="field-error{{ $errors->has('name') ? ' field-error--active' : '' }}" data-error-for="name">@error('name'){{ $message }}@enderror</span>
        </label>
        <label>
            Status<span class="required-mark" aria-hidden="true">*</span>
            <select
                name="status"
                class="{{ $errors->has('status') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}"
                aria-describedby="error-status"
            >
                <option value="active" @selected(old('status', $department->status) === 'active')>Active</option>
                <option value="inactive" @selected(old('status', $department->status) === 'inactive')>Inactive</option>
            </select>
            <span id="error-status" class="field-error{{ $errors->has('status') ? ' field-error--active' : '' }}" data-error-for="status">@error('status'){{ $message }}@enderror</span>
        </label>
        <label class="full-width">
            Description
            <textarea
                name="description"
                rows="3"
                class="{{ $errors->has('description') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                aria-describedby="error-description"
            >{{ old('description', $department->description) }}</textarea>
            <span id="error-description" class="field-error{{ $errors->has('description') ? ' field-error--active' : '' }}" data-error-for="description">@error('description'){{ $message }}@enderror</span>
        </label>

        <div class="form-actions full-width">
            <a href="{{ route('departments.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                {{ $isEdit ? 'Update Department' : 'Create Department' }}
            </button>
        </div>
    </form>
</div>
@endsection
