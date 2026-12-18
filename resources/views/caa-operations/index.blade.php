@extends('layouts.admin')

@section('title', 'CAA Form')

@section('content')
@php
    $forceImportModal = $errors->has('sheet');
@endphp
<div class="caa-page">
    <div class="page-header page-header--caa">
        <div>
            <h2>CAA Form</h2>
            <p class="muted">
                @if ($isCaaOfficer ?? false)
                    Review your allotted CAA files and update File Status in bulk
                @else
                    Import CAA report sheets and track Under Process / Fresh Application status
                @endif
            </p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-secondary btn-with-icon" data-open-caa-ocr-modal>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <path d="M21 15l-5-5L5 21"/>
                </svg>
                Image Scan
            </button>
            <a
                href="{{ route('caa-operations.export', request()->only(['tab', 'q', 'file_nos', 'from_date', 'to_date', 'officer', 'process_status'])) }}"
                class="btn btn-secondary btn-with-icon"
                title="Export the currently filtered CAA records as CSV"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Export
            </a>
            @if ($canManage)
                <button type="button" class="btn btn-primary btn-with-icon" data-open-caa-import-modal>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    Import
                </button>
            @endif
        </div>
    </div>

    <form class="filters filters--daily filters--caa card" method="GET" action="{{ route('caa-operations.index') }}">
        <div class="filters__row filters__row--caa-file">
            <label class="filters__field--wide">
                File No.
                <input
                    type="text"
                    name="file_nos"
                    data-caa-file-nos
                    value="{{ $filters['file_nos'] }}"
                    placeholder="Enter File No. (comma separated, or use Image Scan)"
                    autocomplete="off"
                >
            </label>
        </div>
        <div class="filters__row filters__row--caa">
            <label>
                From date
                <input type="date" name="from_date" value="{{ $filters['from_date'] }}">
            </label>
            <label>
                To date
                <input type="date" name="to_date" value="{{ $filters['to_date'] }}">
            </label>
            @unless ($isCaaOfficer ?? false)
                <label>
                    Allotted Officer
                    <select name="officer">
                        <option value="">All officers</option>
                        @foreach ($officerOptions as $officerOption)
                            <option value="{{ $officerOption->allotted_userid }}" @selected($filters['officer'] === $officerOption->allotted_userid)>
                                {{ $officerOption->allotted_username ?: $officerOption->allotted_userid }}
                                @if ($officerOption->allotted_username && $officerOption->allotted_userid)
                                    ({{ $officerOption->allotted_userid }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </label>
            @endunless
            <label>
                Status
                <select name="process_status">
                    <option value="">All statuses</option>
                    <optgroup label="Under Process">
                        @foreach ($underProcessStatuses as $value => $label)
                            <option value="{{ $value }}" @selected($filters['process_status'] === $value)>{{ $label }}</option>
                        @endforeach
                        <option value="not_set" @selected($filters['process_status'] === 'not_set')>Under Process (Not set)</option>
                    </optgroup>
                    <optgroup label="Fresh Application">
                        @foreach ($freshApplicationStatuses as $value => $label)
                            <option value="{{ $value }}" @selected($filters['process_status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </optgroup>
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
            <a href="{{ route('caa-operations.index') }}" class="btn btn-secondary btn-with-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"/>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                </svg>
                Reset
            </a>
        </div>
    </form>

    <div class="card card--table caa-table-card" style="margin-top:1rem">
        @if ($records->total() === 0)
            <div class="empty">
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                    </div>
                    <p>{{ $hasFilters ? 'No CAA records match your filters' : 'No CAA records yet' }}</p>
                    <span>
                        @if ($hasFilters)
                            Try adjusting filters or reset to see more records.
                        @elseif ($canManage)
                            Import a report sheet such as Report_YYYYMMDD_HHMMSS.csv to begin.
                        @else
                            Imported CAA applications will appear here.
                        @endif
                    </span>
                </div>
            </div>
        @else
            <div
                class="caa-bulk-bar"
                data-caa-bulk-bar
                data-page-count="{{ $records->count() }}"
                data-filtered-total="{{ $filteredTotal }}"
                hidden
            >
                <div class="caa-bulk-bar__row">
                    <div class="caa-bulk-bar__info">
                        <div class="caa-bulk-bar__count">
                            <strong data-caa-selected-count>0</strong> selected
                        </div>
                        <div class="caa-bulk-bar__gmail" data-caa-select-prompt hidden>
                            <p class="caa-bulk-bar__line" data-caa-select-page-msg>
                                All <strong data-caa-page-count>{{ $records->count() }}</strong> records on this page are selected.
                            </p>
                            @if ($filteredTotal > $records->count())
                                <p class="caa-bulk-bar__line">
                                    <button type="button" class="caa-bulk-bar__link" data-caa-select-all-matching>
                                        Select all <strong data-caa-filtered-total>{{ number_format($filteredTotal) }}</strong> matching records
                                    </button>
                                </p>
                            @endif
                            <div class="caa-bulk-bar__all-selected" data-caa-select-all-msg hidden>
                                <p class="caa-bulk-bar__line">
                                    All <strong data-caa-filtered-total-active>{{ number_format($filteredTotal) }}</strong> matching records are selected.
                                </p>
                                <p class="caa-bulk-bar__line">
                                    <button type="button" class="caa-bulk-bar__link" data-caa-clear-selection>Clear selection</button>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="caa-bulk-bar__actions">
                        @if ($canUpdateStatus ?? false)
                            <form
                                method="POST"
                                action="{{ route('caa-operations.bulk-status') }}"
                                class="caa-bulk-bar__status"
                                data-caa-bulk-status-form
                            >
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="tab" value="{{ $tab }}">
                                <input type="hidden" name="file_nos" value="{{ $filters['file_nos'] }}">
                                <input type="hidden" name="from_date" value="{{ $filters['from_date'] }}">
                                <input type="hidden" name="to_date" value="{{ $filters['to_date'] }}">
                                <input type="hidden" name="officer" value="{{ $filters['officer'] }}">
                                <input type="hidden" name="filter_process_status" value="{{ $filters['process_status'] }}">
                                <input type="hidden" name="select_all" value="0" data-caa-select-all-input>
                                <select
                                    name="process_status"
                                    class="caa-table__status-select"
                                    data-caa-bulk-status-select
                                    required
                                >
                                    <option value="" disabled selected>Update File Status…</option>
                                    <optgroup label="Under Process">
                                        @foreach ($underProcessStatuses as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Fresh Application">
                                        @foreach ($freshApplicationStatuses as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                                <div data-caa-bulk-ids></div>
                                <button
                                    type="submit"
                                    class="btn btn-sm btn-caa-status btn-with-icon"
                                    data-caa-bulk-status-btn
                                    disabled
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                        <line x1="7" y1="7" x2="7.01" y2="7"/>
                                    </svg>
                                    Update Status
                                </button>
                            </form>
                        @endif
                        @if ($canManage)
                            <form
                                method="POST"
                                action="{{ route('caa-operations.bulk-destroy') }}"
                                class="inline-form"
                                data-caa-bulk-destroy-form
                                data-confirm="Delete the selected CAA records?"
                                data-confirm-title="Delete Selected?"
                                data-confirm-danger="true"
                            >
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="tab" value="{{ $tab }}">
                                <input type="hidden" name="file_nos" value="{{ $filters['file_nos'] }}">
                                <input type="hidden" name="from_date" value="{{ $filters['from_date'] }}">
                                <input type="hidden" name="to_date" value="{{ $filters['to_date'] }}">
                                <input type="hidden" name="officer" value="{{ $filters['officer'] }}">
                                <input type="hidden" name="filter_process_status" value="{{ $filters['process_status'] }}">
                                <input type="hidden" name="select_all" value="0" data-caa-select-all-input>
                                <div data-caa-bulk-ids></div>
                                <button type="submit" class="btn btn-sm btn-danger btn-with-icon" data-caa-bulk-destroy-btn disabled>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    </svg>
                                    Delete
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <div class="caa-scroll" data-caa-scroll>
                <div class="table-wrap caa-table-wrap" data-caa-scroll-pane>
                    <table class="table caa-table" data-caa-select-table>
                        <thead>
                            <tr>
                                <th class="caa-table__check">
                                    <label class="caa-check">
                                        <input type="checkbox" data-caa-select-all aria-label="Select all rows">
                                    </label>
                                </th>
                                <th>File No.</th>
                                <th>Form / Section</th>
                                <th>Applicant Name</th>
                                <th>Address</th>
                                <th>Form Submission Date</th>
                                <th>Nationality</th>
                                <th>Date of Birth</th>
                                <th>Mobile Number</th>
                                <th>Email Id</th>
                                <th>File Status</th>
                                @unless ($isCaaOfficer ?? false)
                                    <th>Alloted Userid</th>
                                    <th>Alloted UserName</th>
                                @endunless
                                @if ($canManage)
                                    <th class="caa-table__actions">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <td class="caa-table__check">
                                        <label class="caa-check">
                                            <input
                                                type="checkbox"
                                                name="selected[]"
                                                value="{{ $record->id }}"
                                                data-caa-row-check
                                                aria-label="Select file {{ $record->file_no }}"
                                            >
                                        </label>
                                    </td>
                                    <td class="cell-nowrap">
                                        <span class="caa-table__file">{{ $record->file_no }}</span>
                                    </td>
                                    <td class="cell-nowrap">{{ $record->form_section ?: '—' }}</td>
                                    <td>
                                        <span class="caa-table__primary">{{ $record->applicant_name }}</span>
                                    </td>
                                    <td>
                                        <span class="caa-table__address" title="{{ $record->address }}">{{ $record->address ?: '—' }}</span>
                                    </td>
                                    <td class="cell-nowrap">
                                        {{ $record->form_submission_date ? \App\Support\DateFormat::date($record->form_submission_date) : '—' }}
                                    </td>
                                    <td class="cell-nowrap">{{ $record->nationality ?: '—' }}</td>
                                    <td class="cell-nowrap">
                                        {{ $record->date_of_birth ? \App\Support\DateFormat::date($record->date_of_birth) : '—' }}
                                    </td>
                                    <td class="cell-nowrap">{{ $record->mobile_number ?: '—' }}</td>
                                    <td>
                                        <span class="caa-table__email" title="{{ $record->email_id }}">{{ $record->email_id ?: '—' }}</span>
                                    </td>
                                    <td>
                                        <span class="caa-pill {{ $record->statusPillClass() }}">
                                            {!! $record->statusPillIconSvg() !!}
                                            {{ $record->displayStatusLabel() }}
                                        </span>
                                    </td>
                                    @unless ($isCaaOfficer ?? false)
                                        <td class="cell-nowrap">
                                            <code class="caa-table__code">{{ $record->allotted_userid ?: '—' }}</code>
                                        </td>
                                        <td class="cell-nowrap">{{ $record->allotted_username ?: '—' }}</td>
                                    @endunless
                                    @if ($canManage)
                                        <td class="caa-table__actions cell-nowrap">
                                            <form
                                                method="POST"
                                                action="{{ route('caa-operations.destroy', $record) }}"
                                                class="inline-form"
                                                data-confirm="Remove file “{{ $record->file_no }}” from CAA Operation?"
                                                data-confirm-title="Delete Record?"
                                                data-confirm-danger="true"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="tab" value="{{ $tab }}">
                                                <input type="hidden" name="file_nos" value="{{ $filters['file_nos'] }}">
                                                <input type="hidden" name="from_date" value="{{ $filters['from_date'] }}">
                                                <input type="hidden" name="to_date" value="{{ $filters['to_date'] }}">
                                                <input type="hidden" name="officer" value="{{ $filters['officer'] }}">
                                                <input type="hidden" name="filter_process_status" value="{{ $filters['process_status'] }}">
                                                <button type="submit" class="btn btn-icon btn-icon--danger" title="Delete" aria-label="Delete record">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polyline points="3 6 5 6 21 6"/>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <x-pagination :paginator="$records" />
        @endif
    </div>

    <div class="modal-overlay" data-caa-ocr-modal hidden>
        <div class="modal card modal--caa-ocr" onclick="event.stopPropagation()">
            <div class="modal__header">
                <h3>Image Scan (OCR)</h3>
                <p class="muted" style="margin:0.35rem 0 0">Upload a clear photo of handwritten File Nos. OCR cleans spaces/noise and fills comma-separated values — please verify digits before applying.</p>
            </div>

            <div class="modal__body">
                <div class="file-upload-label">
                    <span class="file-upload-label__title">Scan image</span>
                    <span class="file-upload-label__info">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        <span>Supported: JPG, PNG, WEBP. Clear, well-lit images give better OCR results.</span>
                    </span>
                </div>

                <div class="file-upload" data-caa-ocr-upload>
                    <input
                        type="file"
                        accept="image/png,image/jpeg,image/jpg,image/webp,image/gif"
                        class="file-upload__input"
                        data-caa-ocr-input
                    >
                    <div class="file-upload__content">
                        <div class="file-upload__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="M21 15l-5-5L5 21"/>
                            </svg>
                        </div>
                        <p class="file-upload__name" data-caa-ocr-file-name data-empty-name="Choose an image to scan">Choose an image to scan</p>
                        <p class="file-upload__meta" data-caa-ocr-file-meta data-empty-meta="OCR runs in your browser — no sheet import is changed">OCR runs in your browser — no sheet import is changed</p>
                        <button type="button" class="file-upload__clear" data-caa-ocr-clear hidden>Remove image</button>
                    </div>
                </div>

                <div class="caa-ocr-preview" data-caa-ocr-preview hidden>
                    <img src="" alt="Selected scan preview" data-caa-ocr-preview-img>
                </div>

                <div class="caa-ocr-progress" data-caa-ocr-progress hidden>
                    <div class="caa-ocr-progress__bar"><span data-caa-ocr-progress-bar></span></div>
                    <p class="muted" data-caa-ocr-progress-text>Scanning image…</p>
                </div>

                <div class="caa-ocr-result" data-caa-ocr-result hidden>
                    <div class="caa-ocr-result__header">
                        <label for="caa-ocr-text">Extracted text</label>
                        <button type="button" class="btn btn-sm btn-secondary btn-with-icon" data-caa-ocr-copy>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="9" y="9" width="13" height="13" rx="2"/>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                            </svg>
                            Copy
                        </button>
                    </div>
                    <textarea id="caa-ocr-text" rows="4" data-caa-ocr-text placeholder="Scanned File No. values will appear here as comma-separated text…"></textarea>
                </div>
            </div>

            <div class="modal__footer form-actions">
                <button type="button" class="btn btn-secondary" data-close-caa-ocr-modal>Cancel</button>
                <button type="button" class="btn btn-primary btn-with-icon" data-caa-ocr-submit disabled>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <path d="M21 15l-5-5L5 21"/>
                    </svg>
                    Scan Image
                </button>
                <button type="button" class="btn btn-caa-status btn-with-icon" data-caa-ocr-apply hidden>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    Use in File No.
                </button>
            </div>
        </div>
    </div>

    @if ($canManage)
        <div
            class="modal-overlay"
            data-caa-import-modal
            data-force-open="{{ $forceImportModal ? '1' : '0' }}"
            @if (! $forceImportModal) hidden @endif
        >
            <form
                class="modal card modal--caa-import"
                method="POST"
                action="{{ route('caa-operations.import') }}"
                enctype="multipart/form-data"
                data-caa-import-form
                novalidate
                onclick="event.stopPropagation()"
            >
                @csrf

                <div class="modal__header caa-import-header">
                    <div class="caa-import-header__top">
                        <span class="caa-import-header__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <path d="M12 18v-6"/>
                                <path d="M9 15l3 3 3-3"/>
                            </svg>
                        </span>
                        <div>
                            <h3>Import CAA Sheet</h3>
                            <p class="muted">Upload a CSV or Excel report. File Status maps to Under Process or Fresh Application.</p>
                        </div>
                    </div>

                    <div class="caa-import-columns">
                        <div class="caa-import-columns__title">Expected columns</div>
                        <div class="caa-import-columns__list">
                            @foreach ([
                                'File No.',
                                'Form/Section',
                                'Applicant Name',
                                'Address',
                                'Form Submission Date',
                                'Nationality',
                                'Date of Birth',
                                'Mobile Number',
                                'Email Id',
                                'File Status',
                                'Alloted Userid',
                                'Alloted UserName',
                            ] as $column)
                                <span class="caa-import-columns__chip">{{ $column }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="modal__body">
                    <div>
                        <div class="file-upload-label">
                            <span class="file-upload-label__title">Choose sheet file</span>
                            <span class="file-upload-label__info">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                <span>Accepted formats: .csv, .xlsx, .xls</span>
                            </span>
                        </div>

                        <div class="file-upload{{ $errors->has('sheet') ? ' is-invalid' : '' }}" data-file-upload>
                            <input
                                type="file"
                                name="sheet"
                                accept=".csv,.txt,.xlsx,.xls"
                                class="file-upload__input"
                                required
                                aria-invalid="{{ $errors->has('sheet') ? 'true' : 'false' }}"
                                aria-describedby="error-caa-sheet"
                            >
                            <div class="file-upload__content">
                                <div class="file-upload__icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                        <polyline points="17 8 12 3 7 8" />
                                        <line x1="12" y1="3" x2="12" y2="15" />
                                    </svg>
                                </div>
                                <p class="file-upload__name" data-file-name data-empty-name="Choose .csv or .xlsx file">Choose .csv or .xlsx file</p>
                                <p class="file-upload__meta" data-file-meta data-empty-meta="File Status maps to Under Process or Fresh Application">File Status maps to Under Process or Fresh Application</p>
                                <button type="button" class="file-upload__clear" data-file-clear hidden>Remove file</button>
                            </div>
                        </div>
                        <span id="error-caa-sheet" class="field-error{{ $errors->has('sheet') ? ' field-error--active' : '' }}" data-error-for="sheet">@error('sheet'){{ $message }}@enderror</span>
                    </div>
                </div>

                <div class="modal__footer form-actions">
                    <button type="button" class="btn btn-secondary" data-close-caa-import-modal>Cancel</button>
                    <button type="submit" class="btn btn-primary btn-with-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                        Import Sheet
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
