@extends('layouts.admin')

@section('title', ($department->name ?? 'Department').' Parameters')
@section('inline_errors', '1')

@section('content')
@php
    $isEditing = (bool) $editing;
    $forceOpen = $errors->any() && (old('_parameter_form') || $isEditing);
    $oldType = old('field_type', $editing->field_type ?? 'text');
    $showOptions = in_array($oldType, \App\Models\DepartmentParameter::OPTION_FIELD_TYPES, true);
    $optionsText = old('options_text', $editing && is_array($editing->options) ? implode("\n", $editing->options) : '');
@endphp
<div>
    <div class="page-header">
        <div>
            <h2>{{ $department->name }} — Parameters</h2>
            <a href="{{ route('departments.index') }}" class="muted">← Back to departments</a>
            <p class="muted" style="margin-top:0.35rem">Create dynamic form fields for this department</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-primary" data-open-parameter-modal>+ Add Parameter</button>
        </div>
    </div>

    <div class="card card--table">
        <div class="table-wrap">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Label</th>
                        <th>Field Key</th>
                        <th>Type</th>
                        <th>Required</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($parameters as $parameter)
                        <tr>
                            <td data-label="Order">{{ $parameter->sort_order }}</td>
                            <td data-label="Label">
                                <strong>{{ $parameter->label }}</strong>
                                @if ($parameter->help_text)
                                    <div class="muted small table-cell-note">{{ $parameter->help_text }}</div>
                                @endif
                            </td>
                            <td data-label="Field Key"><code>{{ $parameter->field_key }}</code></td>
                            <td data-label="Type">{{ $parameter->fieldTypeLabel() }}</td>
                            <td data-label="Required">{{ $parameter->is_required ? 'Yes' : 'No' }}</td>
                            <td data-label="Status">
                                <span class="badge badge-{{ $parameter->status }}">{{ $parameter->status }}</span>
                            </td>
                            <td data-label="Actions" class="actions">
                                <a
                                    href="{{ route('departments.parameters.index', array_filter(['department' => $department, 'edit' => $parameter->id, 'page' => request('page')])) }}"
                                    class="btn btn-icon btn-icon--secondary"
                                    aria-label="Edit parameter"
                                    title="Edit parameter"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    <span class="sr-only">Edit parameter</span>
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('departments.parameters.destroy', [$department, $parameter]) }}"
                                    class="inline-form"
                                    data-confirm="Delete parameter &quot;{{ $parameter->label }}&quot;? This cannot be undone."
                                    data-confirm-title="Delete Parameter?"
                                    data-confirm-danger="true"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-icon--danger" aria-label="Delete parameter" title="Delete parameter">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        <span class="sr-only">Delete parameter</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">
                                <div class="empty-state">
                                    <div class="empty-state__icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                            <polyline points="14 2 14 8 20 8"/>
                                            <line x1="8" y1="13" x2="16" y2="13"/>
                                            <line x1="8" y1="17" x2="16" y2="17"/>
                                            <line x1="8" y1="9" x2="10" y2="9"/>
                                        </svg>
                                    </div>
                                    <p>No parameters yet</p>
                                    <span>Add form fields that belong to this department.</span>
                                    <button type="button" class="btn btn-primary" data-open-parameter-modal>+ Add Parameter</button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($parameters->total() > 0)
            <x-pagination :paginator="$parameters" />
        @endif
    </div>

    <div
        class="modal-overlay"
        data-parameter-modal
        data-editing="{{ $isEditing ? '1' : '0' }}"
        data-force-open="{{ $forceOpen ? '1' : '0' }}"
        data-close-url="{{ route('departments.parameters.index', array_filter(['department' => $department, 'page' => request('page')])) }}"
        @if (! $isEditing && ! $forceOpen) hidden @endif
    >
        <form
            class="modal card"
            method="POST"
            action="{{ $isEditing ? route('departments.parameters.update', [$department, $editing]) : route('departments.parameters.store', $department) }}"
            data-parameter-form
            novalidate
            onclick="event.stopPropagation()"
        >
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif
            <input type="hidden" name="_parameter_form" value="1">

            <div class="modal__header">
                <h3>{{ $isEditing ? 'Edit Parameter' : 'Add Parameter' }}</h3>
            </div>
            <div class="modal__body">
                <label>
                    Label<span class="required-mark" aria-hidden="true">*</span>
                    <input
                        name="label"
                        value="{{ old('label', $editing->label ?? '') }}"
                        class="{{ $errors->has('label') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('label') ? 'true' : 'false' }}"
                        aria-describedby="error-label"
                    >
                    <span id="error-label" class="field-error{{ $errors->has('label') ? ' field-error--active' : '' }}" data-error-for="label">@error('label'){{ $message }}@enderror</span>
                </label>
                <label>
                    Field Key
                    <input
                        name="field_key"
                        value="{{ old('field_key', $editing->field_key ?? '') }}"
                        placeholder="Auto from label if empty"
                        class="{{ $errors->has('field_key') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('field_key') ? 'true' : 'false' }}"
                        aria-describedby="error-field_key"
                    >
                    <small class="form-hint">Lowercase letters, numbers, underscores. Used when saving form data.</small>
                    <span id="error-field_key" class="field-error{{ $errors->has('field_key') ? ' field-error--active' : '' }}" data-error-for="field_key">@error('field_key'){{ $message }}@enderror</span>
                </label>
                <label>
                    Field Type<span class="required-mark" aria-hidden="true">*</span>
                    <select
                        name="field_type"
                        data-parameter-field-type
                        class="{{ $errors->has('field_type') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('field_type') ? 'true' : 'false' }}"
                        aria-describedby="error-field_type"
                    >
                        @foreach ($fieldTypes as $value => $label)
                            <option value="{{ $value }}" @selected($oldType === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span id="error-field_type" class="field-error{{ $errors->has('field_type') ? ' field-error--active' : '' }}" data-error-for="field_type">@error('field_type'){{ $message }}@enderror</span>
                </label>
                <label data-parameter-options-wrap @if (! $showOptions) hidden @endif>
                    Options<span class="required-mark" aria-hidden="true">*</span>
                    <textarea
                        name="options_text"
                        rows="4"
                        placeholder="One option per line"
                        class="{{ $errors->has('options_text') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('options_text') ? 'true' : 'false' }}"
                        aria-describedby="error-options_text"
                    >{{ $optionsText }}</textarea>
                    <small class="form-hint">Required for Dropdown, Radio, and Checkbox. One option per line.</small>
                    <span id="error-options_text" class="field-error{{ $errors->has('options_text') ? ' field-error--active' : '' }}" data-error-for="options_text">@error('options_text'){{ $message }}@enderror</span>
                </label>
                <label hidden>
                    Placeholder
                    <input
                        name="placeholder"
                        value="{{ old('placeholder', $editing->placeholder ?? '') }}"
                        class="{{ $errors->has('placeholder') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('placeholder') ? 'true' : 'false' }}"
                        aria-describedby="error-placeholder"
                    >
                    <span id="error-placeholder" class="field-error{{ $errors->has('placeholder') ? ' field-error--active' : '' }}" data-error-for="placeholder">@error('placeholder'){{ $message }}@enderror</span>
                </label>
                <label hidden>
                    Help Text
                    <input
                        name="help_text"
                        value="{{ old('help_text', $editing->help_text ?? '') }}"
                        class="{{ $errors->has('help_text') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('help_text') ? 'true' : 'false' }}"
                        aria-describedby="error-help_text"
                    >
                    <span id="error-help_text" class="field-error{{ $errors->has('help_text') ? ' field-error--active' : '' }}" data-error-for="help_text">@error('help_text'){{ $message }}@enderror</span>
                </label>
                <label hidden>
                    Default Value
                    <input
                        name="default_value"
                        value="{{ old('default_value', $editing->default_value ?? '') }}"
                        class="{{ $errors->has('default_value') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('default_value') ? 'true' : 'false' }}"
                        aria-describedby="error-default_value"
                    >
                    <span id="error-default_value" class="field-error{{ $errors->has('default_value') ? ' field-error--active' : '' }}" data-error-for="default_value">@error('default_value'){{ $message }}@enderror</span>
                </label>
                <label hidden>
                    Sort Order
                    <input
                        type="number"
                        min="0"
                        max="9999"
                        name="sort_order"
                        value="{{ old('sort_order', $editing->sort_order ?? '') }}"
                        placeholder="Auto"
                        class="{{ $errors->has('sort_order') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}"
                        aria-describedby="error-sort_order"
                    >
                    <span id="error-sort_order" class="field-error{{ $errors->has('sort_order') ? ' field-error--active' : '' }}" data-error-for="sort_order">@error('sort_order'){{ $message }}@enderror</span>
                </label>
                <label>
                    Status<span class="required-mark" aria-hidden="true">*</span>
                    <select
                        name="status"
                        class="{{ $errors->has('status') ? 'is-invalid' : '' }}"
                        aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}"
                        aria-describedby="error-status"
                    >
                        <option value="active" @selected(old('status', $editing->status ?? 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $editing->status ?? 'active') === 'inactive')>Inactive</option>
                    </select>
                    <span id="error-status" class="field-error{{ $errors->has('status') ? ' field-error--active' : '' }}" data-error-for="status">@error('status'){{ $message }}@enderror</span>
                </label>
                <label class="checkbox-inline">
                    <input
                        type="checkbox"
                        name="is_required"
                        value="1"
                        @checked(old('is_required', $editing->is_required ?? false))
                    >
                    Required field
                </label>
            </div>
            <div class="modal__footer form-actions">
                <button type="button" class="btn btn-secondary" data-close-parameter-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
