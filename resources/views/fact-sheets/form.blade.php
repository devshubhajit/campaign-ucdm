@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Fact Sheet' : 'Add Fact Sheet')
@section('inline_errors', '1')

@section('content')
@php
    $entryDateValue = old('entry_date', $isEdit
        ? \App\Support\DateFormat::inputDate($entry->entry_date)
        : \App\Support\DateFormat::inputDate(today()));
@endphp
<div>
    <div class="page-header">
        <div>
            <h2>{{ $isEdit ? 'Edit Fact Sheet' : 'Add Fact Sheet' }}</h2>
            <a href="{{ route('fact-sheets.index') }}" class="muted">← Back to fact sheets</a>
            <p class="muted" style="margin-top:0.35rem">
                Department: <strong>{{ $department->name }}</strong>
            </p>
        </div>
    </div>

    <form
        class="card form-grid"
        method="POST"
        action="{{ $isEdit ? route('fact-sheets.update', $entry) : route('fact-sheets.store') }}"
        enctype="multipart/form-data"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <label>
            Entry Date<span class="required-mark" aria-hidden="true">*</span>
            <input
                type="date"
                name="entry_date"
                value="{{ $entryDateValue }}"
                class="{{ $errors->has('entry_date') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('entry_date') ? 'true' : 'false' }}"
                aria-describedby="error-entry_date"
            >
            <span id="error-entry_date" class="field-error{{ $errors->has('entry_date') ? ' field-error--active' : '' }}" data-error-for="entry_date">@error('entry_date'){{ $message }}@enderror</span>
        </label>

        @foreach ($parameters as $parameter)
            @php
                $name = 'fields['.$parameter->field_key.']';
                $errorKey = 'fields.'.$parameter->field_key;
                $current = old('fields.'.$parameter->field_key, $values[$parameter->field_key] ?? $parameter->default_value);
                $hasError = $errors->has($errorKey);
            @endphp

            @if ($parameter->field_type === 'textarea')
                <label class="full-width">
                    {{ $parameter->label }}
                    @if ($parameter->is_required)<span class="required-mark" aria-hidden="true">*</span>@endif
                    <textarea
                        name="{{ $name }}"
                        rows="3"
                        placeholder="{{ $parameter->placeholder }}"
                        class="{{ $hasError ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                        aria-describedby="error-{{ $parameter->field_key }}"
                    >{{ $current }}</textarea>
                    @if ($parameter->help_text)
                        <span class="muted small">{{ $parameter->help_text }}</span>
                    @endif
                    <span id="error-{{ $parameter->field_key }}" class="field-error{{ $hasError ? ' field-error--active' : '' }}" data-error-for="{{ $errorKey }}">@error($errorKey){{ $message }}@enderror</span>
                </label>
            @elseif ($parameter->field_type === 'select')
                <label>
                    {{ $parameter->label }}
                    @if ($parameter->is_required)<span class="required-mark" aria-hidden="true">*</span>@endif
                    <select
                        name="{{ $name }}"
                        class="{{ $hasError ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                        aria-describedby="error-{{ $parameter->field_key }}"
                    >
                        <option value="">Select…</option>
                        @foreach (($parameter->options ?? []) as $option)
                            <option value="{{ $option }}" @selected((string) $current === (string) $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                    @if ($parameter->help_text)
                        <span class="muted small">{{ $parameter->help_text }}</span>
                    @endif
                    <span id="error-{{ $parameter->field_key }}" class="field-error{{ $hasError ? ' field-error--active' : '' }}" data-error-for="{{ $errorKey }}">@error($errorKey){{ $message }}@enderror</span>
                </label>
            @elseif ($parameter->field_type === 'radio')
                <div class="full-width">
                    <span class="form-label">
                        {{ $parameter->label }}
                        @if ($parameter->is_required)<span class="required-mark" aria-hidden="true">*</span>@endif
                    </span>
                    <div class="option-list">
                        @foreach (($parameter->options ?? []) as $option)
                            <label class="checkbox-inline">
                                <input
                                    type="radio"
                                    name="{{ $name }}"
                                    value="{{ $option }}"
                                    @checked((string) $current === (string) $option)
                                >
                                <span>{{ $option }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($parameter->help_text)
                        <span class="muted small">{{ $parameter->help_text }}</span>
                    @endif
                    <span id="error-{{ $parameter->field_key }}" class="field-error{{ $hasError ? ' field-error--active' : '' }}" data-error-for="{{ $errorKey }}">@error($errorKey){{ $message }}@enderror</span>
                </div>
            @elseif ($parameter->field_type === 'checkbox')
                @php
                    $selected = is_array($current) ? $current : (filled($current) ? [$current] : []);
                @endphp
                <div class="full-width">
                    <span class="form-label">
                        {{ $parameter->label }}
                        @if ($parameter->is_required)<span class="required-mark" aria-hidden="true">*</span>@endif
                    </span>
                    <div class="option-list">
                        @foreach (($parameter->options ?? []) as $option)
                            <label class="checkbox-inline">
                                <input
                                    type="checkbox"
                                    name="{{ $name }}[]"
                                    value="{{ $option }}"
                                    @checked(in_array($option, $selected, true))
                                >
                                <span>{{ $option }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($parameter->help_text)
                        <span class="muted small">{{ $parameter->help_text }}</span>
                    @endif
                    <span id="error-{{ $parameter->field_key }}" class="field-error{{ $hasError ? ' field-error--active' : '' }}" data-error-for="{{ $errorKey }}">@error($errorKey){{ $message }}@enderror</span>
                </div>
            @elseif ($parameter->field_type === 'file')
                <label class="full-width">
                    {{ $parameter->label }}
                    @if ($parameter->is_required && empty($values[$parameter->field_key]))
                        <span class="required-mark" aria-hidden="true">*</span>
                    @endif
                    <input
                        type="file"
                        name="{{ $name }}"
                        class="{{ $hasError ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                        aria-describedby="error-{{ $parameter->field_key }}"
                    >
                    @if (! empty($values[$parameter->field_key]))
                        <span class="muted small">
                            Current file:
                            <a href="{{ asset('storage/'.$values[$parameter->field_key]) }}" target="_blank" rel="noopener">View</a>
                        </span>
                    @endif
                    @if ($parameter->help_text)
                        <span class="muted small">{{ $parameter->help_text }}</span>
                    @endif
                    <span id="error-{{ $parameter->field_key }}" class="field-error{{ $hasError ? ' field-error--active' : '' }}" data-error-for="{{ $errorKey }}">@error($errorKey){{ $message }}@enderror</span>
                </label>
            @else
                <label>
                    {{ $parameter->label }}
                    @if ($parameter->is_required)<span class="required-mark" aria-hidden="true">*</span>@endif
                    <input
                        type="{{ $parameter->field_type === 'tel' ? 'tel' : ($parameter->field_type === 'number' ? 'number' : ($parameter->field_type === 'email' ? 'email' : ($parameter->field_type === 'date' ? 'date' : 'text'))) }}"
                        name="{{ $name }}"
                        value="{{ is_array($current) ? '' : $current }}"
                        placeholder="{{ $parameter->placeholder }}"
                        class="{{ $hasError ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                        aria-describedby="error-{{ $parameter->field_key }}"
                    >
                    @if ($parameter->help_text)
                        <span class="muted small">{{ $parameter->help_text }}</span>
                    @endif
                    <span id="error-{{ $parameter->field_key }}" class="field-error{{ $hasError ? ' field-error--active' : '' }}" data-error-for="{{ $errorKey }}">@error($errorKey){{ $message }}@enderror</span>
                </label>
            @endif
        @endforeach

        <div class="form-actions full-width">
            <a href="{{ route('fact-sheets.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                {{ $isEdit ? 'Update Fact Sheet' : 'Save Fact Sheet' }}
            </button>
        </div>
    </form>

    @if ($isEdit && isset($activities) && $activities->isNotEmpty())
        <section class="activity-log">
            <div class="activity-log__header">
                <div>
                    <h3>Activity Log</h3>
                    <p class="muted">Who added, edited, or deleted this entry</p>
                </div>
                <span class="activity-log__count">{{ $activities->count() }} {{ \Illuminate\Support\Str::plural('event', $activities->count()) }}</span>
            </div>

            <ul class="activity-log__list">
                @foreach ($activities as $activity)
                    @php
                        $tone = match ($activity->action) {
                            'created' => 'success',
                            'updated' => 'info',
                            'deleted' => 'danger',
                            default => 'info',
                        };
                    @endphp
                    <li class="activity-log__item activity-log__item--{{ $tone }}">
                        <span class="activity-log__dot" aria-hidden="true"></span>
                        <div class="activity-log__body">
                            <div class="activity-log__meta">
                                <span class="badge badge-{{ $activity->action === 'deleted' ? 'inactive' : 'active' }}">
                                    {{ $activity->actionLabel() }}
                                </span>
                                <span class="activity-log__by">by <strong>{{ $activity->user?->name ?? 'Unknown' }}</strong></span>
                            </div>
                            <time class="activity-log__when" datetime="{{ $activity->created_at?->toIso8601String() }}">
                                {{ \App\Support\DateFormat::dateTime($activity->created_at) }}
                            </time>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endsection
