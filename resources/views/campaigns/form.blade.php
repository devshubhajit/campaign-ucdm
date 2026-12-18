@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Campaign' : 'Create Campaign')
@section('inline_errors', '1')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>{{ $isEdit ? 'Edit Campaign' : 'Create Campaign' }}</h2>
            <a href="{{ route('campaigns.index') }}" class="muted">← Back to campaigns</a>
        </div>
    </div>

    <form
        class="card form-grid"
        method="POST"
        action="{{ $isEdit ? route('campaigns.update', $campaign) : route('campaigns.store') }}"
        enctype="multipart/form-data"
        data-campaign-form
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
                value="{{ old('name', $campaign->name) }}"
                class="{{ $errors->has('name') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                aria-describedby="error-name"
            >
            <span id="error-name" class="field-error{{ $errors->has('name') ? ' field-error--active' : '' }}" data-error-for="name">@error('name'){{ $message }}@enderror</span>
        </label>
        <label>
            Status
            <select
                name="status"
                class="{{ $errors->has('status') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}"
                aria-describedby="error-status"
            >
                <option value="inactive" @selected(old('status', $campaign->status) === 'inactive')>Inactive</option>
                <option value="active" @selected(old('status', $campaign->status) === 'active')>Active</option>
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
            >{{ old('description', $campaign->description) }}</textarea>
            <span id="error-description" class="field-error{{ $errors->has('description') ? ' field-error--active' : '' }}" data-error-for="description">@error('description'){{ $message }}@enderror</span>
        </label>
        <label>
            Start Date
            <input
                type="date"
                name="start_date"
                value="{{ old('start_date', \App\Support\DateFormat::inputDate($campaign->start_date)) }}"
                class="{{ $errors->has('start_date') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('start_date') ? 'true' : 'false' }}"
                aria-describedby="error-start_date"
            >
            <span id="error-start_date" class="field-error{{ $errors->has('start_date') ? ' field-error--active' : '' }}" data-error-for="start_date">@error('start_date'){{ $message }}@enderror</span>
        </label>
        <label>
            End Date
            <input
                type="date"
                name="end_date"
                value="{{ old('end_date', \App\Support\DateFormat::inputDate($campaign->end_date)) }}"
                class="{{ $errors->has('end_date') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('end_date') ? 'true' : 'false' }}"
                aria-describedby="error-end_date"
            >
            <span id="error-end_date" class="field-error{{ $errors->has('end_date') ? ' field-error--active' : '' }}" data-error-for="end_date">@error('end_date'){{ $message }}@enderror</span>
        </label>
        <label>
            Nearest Location Limit
            <input
                type="number"
                min="1"
                max="20"
                name="nearest_location_limit"
                value="{{ old('nearest_location_limit', $campaign->nearest_location_limit ?? 5) }}"
                class="{{ $errors->has('nearest_location_limit') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('nearest_location_limit') ? 'true' : 'false' }}"
                aria-describedby="error-nearest_location_limit"
            >
            <span id="error-nearest_location_limit" class="field-error{{ $errors->has('nearest_location_limit') ? ' field-error--active' : '' }}" data-error-for="nearest_location_limit">@error('nearest_location_limit'){{ $message }}@enderror</span>
        </label>
        <label class="full-width">
            Default Message
            <textarea
                name="default_message"
                rows="3"
                placeholder="Optional custom welcome message"
                class="{{ $errors->has('default_message') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('default_message') ? 'true' : 'false' }}"
                aria-describedby="error-default_message"
            >{{ old('default_message', $campaign->default_message) }}</textarea>
            <span id="error-default_message" class="field-error{{ $errors->has('default_message') ? ' field-error--active' : '' }}" data-error-for="default_message">@error('default_message'){{ $message }}@enderror</span>
        </label>

        <div class="full-width">
            <div class="file-upload-label">
                <span class="file-upload-label__title">Campaign Locations File</span>
                <span class="file-upload-label__info">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span>
                        (Upload an Excel (.xlsx) or CSV file with booth locations. Expected columns: Block, Sl No., Booth Name, Latitude/Lattitude, Longitude.)
                    </span>
                </span>
            </div>
            <div
                class="file-upload{{ $errors->has('location_file') ? ' is-invalid' : '' }}"
                data-file-upload
            >
                <input
                    type="file"
                    name="location_file"
                    accept=".xlsx,.xls,.csv,.txt"
                    class="file-upload__input"
                    aria-invalid="{{ $errors->has('location_file') ? 'true' : 'false' }}"
                    aria-describedby="error-location_file"
                >
                <div class="file-upload__content">
                    <div class="file-upload__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="17 8 12 3 7 8" />
                            <line x1="12" y1="3" x2="12" y2="15" />
                        </svg>
                    </div>
                    <p class="file-upload__name" data-file-name data-empty-name="Choose .xlsx or .csv file">Choose .xlsx or .csv file</p>
                    <p class="file-upload__meta" data-file-meta data-empty-meta="Locations are saved to the database for nearest-booth WhatsApp replies">Locations are saved to the database for nearest-booth WhatsApp replies</p>
                    <button type="button" class="file-upload__clear" data-file-clear hidden>Remove file</button>
                </div>
            </div>
            <span id="error-location_file" class="field-error{{ $errors->has('location_file') ? ' field-error--active' : '' }}" data-error-for="location_file">@error('location_file'){{ $message }}@enderror</span>
        </div>

        <div class="form-actions full-width">
            <a href="{{ route('campaigns.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                {{ $isEdit ? 'Update Campaign' : 'Create Campaign' }}
            </button>
        </div>
    </form>
</div>
@endsection
