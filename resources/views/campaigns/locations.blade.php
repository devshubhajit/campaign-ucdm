@extends('layouts.admin')

@section('title', ($campaign->name ?? 'Campaign').' Locations')
@section('inline_errors', '1')

@section('content')
@php
    $isEditing = (bool) $editing;
    $forceOpen = $errors->any() && (old('_location_form') || $isEditing);
@endphp
<div>
    <div class="page-header">
        <div>
            <h2>{{ $campaign->name }} Locations</h2>
            <a href="{{ route('campaigns.index') }}" class="muted">← Back to campaigns</a>
        </div>
        <div class="header-actions">
            <form method="POST" action="{{ route('campaigns.locations.import', $campaign) }}" enctype="multipart/form-data" class="inline-form">
                @csrf
                <label class="btn btn-secondary file-btn" data-import-trigger>
                    Upload Excel/CSV
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" hidden>
                </label>
            </form>
            <a href="{{ route('campaigns.locations.export', $campaign) }}" class="btn btn-secondary">Export</a>
            <button type="button" class="btn btn-primary" data-open-location-modal>+ Add Location</button>
        </div>
    </div>

    <form class="filters card" method="GET" action="{{ route('campaigns.locations.index', $campaign) }}" data-filter-form>
        <div class="clearable-input{{ request('search') ? ' clearable-input--has-value' : '' }}">
            <input
                type="search"
                name="search"
                placeholder="Search by booth name..."
                value="{{ request('search') }}"
            >
            @if (request('search'))
                <a href="{{ route('campaigns.locations.index', array_filter(['campaign' => $campaign, 'block' => request('block')])) }}" class="clearable-input__clear" aria-label="Clear booth search" title="Clear booth search">&times;</a>
            @endif
        </div>
        <select name="block" onchange="this.form.submit()">
            <option value="">All blocks</option>
            @foreach ($blocks as $block)
                <option value="{{ $block }}" @selected(request('block') === $block)>{{ $block }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-secondary">Filter</button></noscript>
    </form>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Sl No.</th>
                        <th>Block</th>
                        <th>Booth Name</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Map</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($locations as $loc)
                        <tr>
                            <td>{{ $loc->sl_no ?: '—' }}</td>
                            <td>{{ $loc->block ?: '—' }}</td>
                            <td>{{ $loc->booth_name }}</td>
                            <td>{{ \App\Support\CoordinateFormat::format($loc->latitude) }}</td>
                            <td>{{ \App\Support\CoordinateFormat::format($loc->longitude) }}</td>
                            <td>
                                @if ($loc->google_map_link)
                                    <a href="{{ $loc->google_map_link }}" class="btn btn-icon btn-icon--secondary" target="_blank" rel="noreferrer" aria-label="Open in Google Maps" title="Open in Google Maps">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                        <span class="sr-only">Open in Google Maps</span>
                                    </a>
                                @endif
                            </td>
                            <td class="actions">
                                <a
                                    href="{{ route('campaigns.locations.index', array_filter(['campaign' => $campaign, 'edit' => $loc->id, 'search' => request('search'), 'block' => request('block'), 'page' => request('page')])) }}"
                                    class="btn btn-icon btn-icon--secondary"
                                    aria-label="Edit location"
                                    title="Edit location"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    <span class="sr-only">Edit location</span>
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('campaigns.locations.destroy', [$campaign, $loc]) }}"
                                    class="inline-form"
                                    data-confirm="This location will be permanently removed."
                                    data-confirm-title="Delete Location?"
                                    data-confirm-danger="true"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-icon--danger" aria-label="Delete location" title="Delete location">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        <span class="sr-only">Delete location</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">No locations found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($locations->total() > 0)
            <x-pagination :paginator="$locations" />
        @endif
    </div>

    <div
        class="modal-overlay"
        data-location-modal
        data-editing="{{ $isEditing ? '1' : '0' }}"
        data-force-open="{{ $forceOpen ? '1' : '0' }}"
        data-close-url="{{ route('campaigns.locations.index', array_filter(['campaign' => $campaign, 'search' => request('search'), 'block' => request('block'), 'page' => request('page')])) }}"
        @if (! $isEditing && ! $forceOpen) hidden @endif
    >
        <form
            class="modal card"
            method="POST"
            action="{{ $isEditing ? route('campaigns.locations.update', [$campaign, $editing]) : route('campaigns.locations.store', $campaign) }}"
            data-location-form
            novalidate
            onclick="event.stopPropagation()"
        >
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif
            <input type="hidden" name="_location_form" value="1">

            <div class="modal__header">
                <h3>{{ $isEditing ? 'Edit Location' : 'Add Location' }}</h3>
            </div>
            <div class="modal__body">
                <label>
                    Block
                    <input
                        name="block"
                        value="{{ old('block', $editing->block ?? '') }}"
                        class="{{ $errors->has('block') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('block') ? 'true' : 'false' }}"
                        aria-describedby="error-block"
                    >
                    <span id="error-block" class="field-error{{ $errors->has('block') ? ' field-error--active' : '' }}" data-error-for="block">@error('block'){{ $message }}@enderror</span>
                </label>
                <label>
                    Sl No.
                    <input
                        name="sl_no"
                        value="{{ old('sl_no', $editing->sl_no ?? '') }}"
                        class="{{ $errors->has('sl_no') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('sl_no') ? 'true' : 'false' }}"
                        aria-describedby="error-sl_no"
                    >
                    <span id="error-sl_no" class="field-error{{ $errors->has('sl_no') ? ' field-error--active' : '' }}" data-error-for="sl_no">@error('sl_no'){{ $message }}@enderror</span>
                </label>
                <label>
                    Booth Name<span class="required-mark" aria-hidden="true">*</span>
                    <input
                        name="booth_name"
                        value="{{ old('booth_name', $editing->booth_name ?? '') }}"
                        class="{{ $errors->has('booth_name') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('booth_name') ? 'true' : 'false' }}"
                        aria-describedby="error-booth_name"
                    >
                    <span id="error-booth_name" class="field-error{{ $errors->has('booth_name') ? ' field-error--active' : '' }}" data-error-for="booth_name">@error('booth_name'){{ $message }}@enderror</span>
                </label>
                <label>
                    Latitude<span class="required-mark" aria-hidden="true">*</span>
                    <input
                        type="text"
                        inputmode="decimal"
                        name="latitude"
                        value="{{ old('latitude', \App\Support\CoordinateFormat::input($editing->latitude ?? '')) }}"
                        class="{{ $errors->has('latitude') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('latitude') ? 'true' : 'false' }}"
                        aria-describedby="error-latitude"
                    >
                    <span id="error-latitude" class="field-error{{ $errors->has('latitude') ? ' field-error--active' : '' }}" data-error-for="latitude">@error('latitude'){{ $message }}@enderror</span>
                </label>
                <label>
                    Longitude<span class="required-mark" aria-hidden="true">*</span>
                    <input
                        type="text"
                        inputmode="decimal"
                        name="longitude"
                        value="{{ old('longitude', \App\Support\CoordinateFormat::input($editing->longitude ?? '')) }}"
                        class="{{ $errors->has('longitude') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('longitude') ? 'true' : 'false' }}"
                        aria-describedby="error-longitude"
                    >
                    <span id="error-longitude" class="field-error{{ $errors->has('longitude') ? ' field-error--active' : '' }}" data-error-for="longitude">@error('longitude'){{ $message }}@enderror</span>
                </label>
                <label>
                    Google Map Link
                    <input
                        name="google_map_link"
                        value="{{ old('google_map_link', $editing->google_map_link ?? '') }}"
                        placeholder="Auto-generated if empty"
                        class="{{ $errors->has('google_map_link') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('google_map_link') ? 'true' : 'false' }}"
                        aria-describedby="error-google_map_link"
                    >
                    <span id="error-google_map_link" class="field-error{{ $errors->has('google_map_link') ? ' field-error--active' : '' }}" data-error-for="google_map_link">@error('google_map_link'){{ $message }}@enderror</span>
                </label>
            </div>
            <div class="modal__footer form-actions">
                <button type="button" class="btn btn-secondary" data-close-location-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
