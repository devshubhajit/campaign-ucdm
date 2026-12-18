@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Meeting Resolution' : 'Add Meeting Resolution')
@section('inline_errors', '1')

@section('content')
@php
    $meetingDateValue = old('meeting_date', $isEdit
        ? \App\Support\DateFormat::inputDate($meeting->meeting_date)
        : \App\Support\DateFormat::inputDate(today()));
    $meetingTimeValue = old('meeting_time', $isEdit && $meeting->meeting_time
        ? substr((string) $meeting->meeting_time, 0, 5)
        : '');
    $points = old('points', $points);
    $attendees = old('attendees', $attendees);
@endphp
<div>
    <div class="page-header">
        <div>
            <h2>{{ $isEdit ? 'Edit Meeting Resolution' : 'Add Meeting Resolution' }}</h2>
            <a href="{{ route('meeting-resolutions.index') }}" class="muted">← Back to meeting resolutions</a>
            <p class="muted" style="margin-top:0.35rem">
                Update main points after the meeting. Resolution is generated automatically from points and attendance.
            </p>
        </div>
    </div>

    <form
        class="card form-grid"
        method="POST"
        action="{{ $isEdit ? route('meeting-resolutions.update', $meeting) : route('meeting-resolutions.store') }}"
        enctype="multipart/form-data"
        novalidate
        data-meeting-form
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <label class="full-width">
            Meeting Title<span class="required-mark" aria-hidden="true">*</span>
            <input
                type="text"
                name="title"
                value="{{ old('title', $meeting->title) }}"
                class="{{ $errors->has('title') ? 'is-invalid' : '' }}"
                aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}"
                aria-describedby="error-title"
                placeholder="e.g. Weekly Coordination Meeting"
            >
            <span id="error-title" class="field-error{{ $errors->has('title') ? ' field-error--active' : '' }}" data-error-for="title">@error('title'){{ $message }}@enderror</span>
        </label>

        <label>
            Meeting Date<span class="required-mark" aria-hidden="true">*</span>
            <input type="date" name="meeting_date" value="{{ $meetingDateValue }}" class="{{ $errors->has('meeting_date') ? 'is-invalid' : '' }}">
            <span class="field-error{{ $errors->has('meeting_date') ? ' field-error--active' : '' }}" data-error-for="meeting_date">@error('meeting_date'){{ $message }}@enderror</span>
        </label>

        <label>
            Meeting Time
            <input type="time" name="meeting_time" value="{{ $meetingTimeValue }}" class="{{ $errors->has('meeting_time') ? 'is-invalid' : '' }}">
            <span class="field-error{{ $errors->has('meeting_time') ? ' field-error--active' : '' }}" data-error-for="meeting_time">@error('meeting_time'){{ $message }}@enderror</span>
        </label>

        <label>
            Venue
            <input type="text" name="venue" value="{{ old('venue', $meeting->venue) }}" placeholder="Conference hall / Online">
            <span class="field-error{{ $errors->has('venue') ? ' field-error--active' : '' }}" data-error-for="venue">@error('venue'){{ $message }}@enderror</span>
        </label>

        <label>
            Department
            <select name="department_id">
                <option value="">General / All</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) old('department_id', $meeting->department_id) === (string) $dept->id)>
                        {{ $dept->name }}
                    </option>
                @endforeach
            </select>
            <span class="field-error{{ $errors->has('department_id') ? ' field-error--active' : '' }}" data-error-for="department_id">@error('department_id'){{ $message }}@enderror</span>
        </label>

        <label>
            Chairperson
            <input type="text" name="chairperson" value="{{ old('chairperson', $meeting->chairperson) }}" placeholder="Name of chairperson">
            <span class="field-error{{ $errors->has('chairperson') ? ' field-error--active' : '' }}" data-error-for="chairperson">@error('chairperson'){{ $message }}@enderror</span>
        </label>

        <label>
            Status<span class="required-mark" aria-hidden="true">*</span>
            <select name="status" class="{{ $errors->has('status') ? 'is-invalid' : '' }}">
                @foreach (\App\Models\MeetingResolution::statusOptions() as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $meeting->status ?: 'draft') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="field-error{{ $errors->has('status') ? ' field-error--active' : '' }}" data-error-for="status">@error('status'){{ $message }}@enderror</span>
        </label>

        <label class="full-width">
            Additional Notes
            <textarea name="notes" rows="3" placeholder="Optional notes about the meeting">{{ old('notes', $meeting->notes) }}</textarea>
            <span class="field-error{{ $errors->has('notes') ? ' field-error--active' : '' }}" data-error-for="notes">@error('notes'){{ $message }}@enderror</span>
        </label>

        <div class="full-width meeting-repeat-block">
            <div class="meeting-repeat-block__head">
                <div>
                    <h3>Main Points</h3>
                    <p class="muted small">Update the key points / resolutions discussed in the meeting</p>
                </div>
                <button type="button" class="btn btn-secondary btn-with-icon" data-add-point>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    Add Point
                </button>
            </div>
            @error('points')
                <span class="field-error field-error--active">{{ $message }}</span>
            @enderror
            <div class="meeting-repeat-list" data-points-list>
                @foreach ($points as $index => $pointText)
                    <div class="meeting-repeat-row" data-point-row>
                        <label class="full-width">
                            Point {{ $index + 1 }}
                            <textarea name="points[]" rows="2" placeholder="Enter main point / resolution">{{ $pointText }}</textarea>
                        </label>
                        <button type="button" class="btn btn-icon btn-icon--danger" data-remove-point aria-label="Remove point" title="Remove point">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="full-width meeting-repeat-block">
            <div class="meeting-repeat-block__head">
                <div>
                    <h3>Attendance</h3>
                    <p class="muted small">Record who attended the meeting (used for automatic resolution generation)</p>
                </div>
                <button type="button" class="btn btn-secondary btn-with-icon" data-add-attendee>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    Add Attendee
                </button>
            </div>
            <div class="meeting-repeat-list" data-attendees-list>
                @foreach ($attendees as $index => $attendee)
                    <div class="meeting-attendee-row" data-attendee-row>
                        <label>
                            Office Login
                            <select name="attendees[{{ $index }}][user_id]" data-attendee-user>
                                <option value="">Manual / External</option>
                                @foreach ($officeUsers as $officeUser)
                                    <option
                                        value="{{ $officeUser->id }}"
                                        data-name="{{ $officeUser->name }}"
                                        @selected((string) ($attendee['user_id'] ?? '') === (string) $officeUser->id)
                                    >
                                        {{ $officeUser->name }} ({{ $officeUser->roleLabel() }})
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Name
                            <input type="text" name="attendees[{{ $index }}][name]" value="{{ $attendee['name'] ?? '' }}" data-attendee-name placeholder="Attendee name">
                        </label>
                        <label>
                            Designation
                            <input type="text" name="attendees[{{ $index }}][designation]" value="{{ $attendee['designation'] ?? '' }}" placeholder="Optional">
                        </label>
                        <label>
                            Attendance
                            <select name="attendees[{{ $index }}][attendance_status]">
                                @foreach (\App\Models\MeetingResolutionAttendee::attendanceOptions() as $value => $label)
                                    <option value="{{ $value }}" @selected(($attendee['attendance_status'] ?? 'present') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="button" class="btn btn-icon btn-icon--danger" data-remove-attendee aria-label="Remove attendee" title="Remove attendee">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="full-width meeting-repeat-block">
            <div class="meeting-repeat-block__head">
                <div>
                    <h3>Upload PDF Resolution</h3>
                    <p class="muted small">Optional: upload a signed / official .pdf resolution copy</p>
                </div>
            </div>
            <label class="full-width">
                PDF File
                <input type="file" name="resolution_pdf" accept="application/pdf,.pdf" class="{{ $errors->has('resolution_pdf') ? 'is-invalid' : '' }}">
                @if ($isEdit && $meeting->hasUploadedPdf())
                    <span class="muted small">
                        Current:
                        <a href="{{ asset('storage/'.$meeting->pdf_path) }}" target="_blank" rel="noopener">{{ $meeting->pdf_original_name ?: 'View PDF' }}</a>
                    </span>
                    <label class="checkbox-inline" style="margin-top:0.5rem">
                        <input type="checkbox" name="remove_pdf" value="1" @checked(old('remove_pdf'))>
                        <span>Remove uploaded PDF</span>
                    </label>
                @endif
                <span class="field-error{{ $errors->has('resolution_pdf') ? ' field-error--active' : '' }}" data-error-for="resolution_pdf">@error('resolution_pdf'){{ $message }}@enderror</span>
            </label>
        </div>

        <div class="form-actions full-width">
            <a href="{{ route('meeting-resolutions.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                {{ $isEdit ? 'Update & Regenerate Resolution' : 'Save & Generate Resolution' }}
            </button>
        </div>
    </form>
</div>

<template id="meeting-point-template">
    <div class="meeting-repeat-row" data-point-row>
        <label class="full-width">
            Point
            <textarea name="points[]" rows="2" placeholder="Enter main point / resolution"></textarea>
        </label>
        <button type="button" class="btn btn-icon btn-icon--danger" data-remove-point aria-label="Remove point" title="Remove point">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
        </button>
    </div>
</template>

<template id="meeting-attendee-template">
    <div class="meeting-attendee-row" data-attendee-row>
        <label>
            Office Login
            <select name="attendees[__INDEX__][user_id]" data-attendee-user>
                <option value="">Manual / External</option>
                @foreach ($officeUsers as $officeUser)
                    <option value="{{ $officeUser->id }}" data-name="{{ $officeUser->name }}">
                        {{ $officeUser->name }} ({{ $officeUser->roleLabel() }})
                    </option>
                @endforeach
            </select>
        </label>
        <label>
            Name
            <input type="text" name="attendees[__INDEX__][name]" value="" data-attendee-name placeholder="Attendee name">
        </label>
        <label>
            Designation
            <input type="text" name="attendees[__INDEX__][designation]" value="" placeholder="Optional">
        </label>
        <label>
            Attendance
            <select name="attendees[__INDEX__][attendance_status]">
                @foreach (\App\Models\MeetingResolutionAttendee::attendanceOptions() as $value => $label)
                    <option value="{{ $value }}" @selected($value === 'present')>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="button" class="btn btn-icon btn-icon--danger" data-remove-attendee aria-label="Remove attendee" title="Remove attendee">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
        </button>
    </div>
</template>

<style>
    .meeting-repeat-block {
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 1rem;
        background: #f8fafc;
    }
    .meeting-repeat-block__head {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 0.75rem;
        align-items: flex-start;
        margin-bottom: 0.85rem;
    }
    .meeting-repeat-block__head h3 {
        margin: 0;
        font-size: 1rem;
    }
    .meeting-repeat-list {
        display: grid;
        gap: 0.75rem;
    }
    .meeting-repeat-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 0.65rem;
        align-items: start;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 0.65rem;
        padding: 0.75rem;
    }
    .meeting-attendee-row {
        display: grid;
        grid-template-columns: minmax(140px, 1.1fr) minmax(140px, 1fr) minmax(120px, 0.9fr) minmax(110px, 0.8fr) auto;
        gap: 0.65rem;
        align-items: end;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 0.65rem;
        padding: 0.75rem;
    }
    @media (max-width: 960px) {
        .meeting-attendee-row {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
(() => {
    const form = document.querySelector('[data-meeting-form]');
    if (!form) return;

    const pointsList = form.querySelector('[data-points-list]');
    const attendeesList = form.querySelector('[data-attendees-list]');
    const pointTemplate = document.getElementById('meeting-point-template');
    const attendeeTemplate = document.getElementById('meeting-attendee-template');
    let attendeeIndex = attendeesList ? attendeesList.querySelectorAll('[data-attendee-row]').length : 0;

    const renumberPoints = () => {
        pointsList.querySelectorAll('[data-point-row]').forEach((row, index) => {
            const labelEl = row.querySelector('label');
            if (!labelEl) return;
            const firstText = Array.from(labelEl.childNodes).find((node) => node.nodeType === Node.TEXT_NODE);
            if (firstText) {
                firstText.textContent = `Point ${index + 1}`;
            }
        });
    };

    form.querySelector('[data-add-point]')?.addEventListener('click', () => {
        const node = pointTemplate.content.cloneNode(true);
        pointsList.appendChild(node);
        renumberPoints();
    });

    pointsList?.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-remove-point]');
        if (!btn) return;
        const rows = pointsList.querySelectorAll('[data-point-row]');
        if (rows.length <= 1) {
            rows[0].querySelector('textarea').value = '';
            return;
        }
        btn.closest('[data-point-row]')?.remove();
        renumberPoints();
    });

    form.querySelector('[data-add-attendee]')?.addEventListener('click', () => {
        const html = attendeeTemplate.innerHTML.replaceAll('__INDEX__', String(attendeeIndex++));
        const wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        attendeesList.appendChild(wrap.firstElementChild);
    });

    attendeesList?.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-remove-attendee]');
        if (!btn) return;
        const rows = attendeesList.querySelectorAll('[data-attendee-row]');
        if (rows.length <= 1) {
            const row = rows[0];
            row.querySelectorAll('input').forEach((input) => { input.value = ''; });
            row.querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
            return;
        }
        btn.closest('[data-attendee-row]')?.remove();
    });

    attendeesList?.addEventListener('change', (event) => {
        const select = event.target.closest('[data-attendee-user]');
        if (!select) return;
        const option = select.selectedOptions[0];
        const nameInput = select.closest('[data-attendee-row]')?.querySelector('[data-attendee-name]');
        if (nameInput && option?.dataset?.name) {
            nameInput.value = option.dataset.name;
        }
    });
})();
</script>
@endsection
