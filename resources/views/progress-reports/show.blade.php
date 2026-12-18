@extends('layouts.admin')

@section('title', 'Progress Report')

@section('content')
<div class="progress-report-view">
    <div class="page-header no-print">
        <div>
            <h2>Progress Report</h2>
            <a href="{{ route('progress-reports.index') }}" class="muted">← Back to progress reports</a>
        </div>
        <div class="header-actions">
            @if ($canManage)
                <a href="{{ route('progress-reports.edit', $entry) }}" class="btn btn-secondary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    Edit
                </a>
            @endif
            <a href="{{ route('progress-reports.pdf', $entry) }}" class="btn btn-secondary btn-with-icon" title="Download this progress report as a PDF">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <path d="M12 12v5"/>
                    <polyline points="9.5 14.5 12 17 14.5 14.5"/>
                </svg>
                Download PDF
            </a>
            <button type="button" class="btn btn-primary btn-with-icon" onclick="window.print()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>
                </svg>
                Print / Generate
            </button>
        </div>
    </div>

    <div class="card progress-report-sheet">
        <header class="progress-report-sheet__header">
            <div>
                <p class="progress-report-sheet__eyebrow">Daily Progress Report</p>
                <h3>{{ $entry->department?->name ?? 'Department' }}</h3>
            </div>
            <div class="progress-report-sheet__meta">
                <p><span>Date</span><strong>{{ \App\Support\DateFormat::date($entry->entry_date) }}</strong></p>
                <p><span>Submitted by</span><strong>{{ $entry->user?->name ?? '—' }}</strong></p>
                <p><span>Last updated</span><strong>{{ \App\Support\DateFormat::dateTime($entry->updated_at) }}</strong></p>
            </div>
        </header>

        <div class="table-wrap">
            <table class="table progress-report-sheet__table">
                <thead>
                    <tr>
                        <th style="width:40%">Parameter</th>
                        <th>Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($parameters as $parameter)
                        @php
                            $valueRow = $valuesByKey->get($parameter->field_key);
                        @endphp
                        <tr>
                            <td data-label="Parameter"><strong>{{ $parameter->label }}</strong></td>
                            <td data-label="Value">
                                @if ($parameter->field_type === 'file' && $valueRow?->file_path)
                                    <a href="{{ asset('storage/'.$valueRow->file_path) }}" target="_blank" rel="noopener">View file</a>
                                @elseif ($valueRow)
                                    {{ $valueRow->displayValue() }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2">No department parameters configured for this report format.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="progress-report-sheet__footer muted small">
            Added by {{ $entry->creator?->name ?? '—' }}
            @if ($entry->updater)
                · Last edited by {{ $entry->updater->name }}
            @endif
        </footer>
    </div>
</div>

<style>
    .progress-report-sheet__header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 1.25rem;
        margin-bottom: 1.25rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
    }
    .progress-report-sheet__eyebrow {
        margin: 0 0 0.25rem;
        font-size: 0.8rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #64748b;
    }
    .progress-report-sheet__header h3 {
        margin: 0;
        font-size: 1.35rem;
    }
    .progress-report-sheet__meta {
        display: grid;
        gap: 0.35rem;
        min-width: 220px;
    }
    .progress-report-sheet__meta p {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        margin: 0;
        font-size: 0.92rem;
    }
    .progress-report-sheet__meta span {
        color: #64748b;
    }
    .progress-report-sheet__footer {
        margin-top: 1rem;
        padding-top: 0.85rem;
        border-top: 1px solid rgba(15, 23, 42, 0.08);
    }
    @media print {
        .no-print,
        .sidebar,
        .mobile-topbar,
        .sidebar-overlay,
        .topbar,
        .sidebar__strip {
            display: none !important;
        }
        .app-shell,
        .main-wrapper,
        .content,
        .progress-report-view {
            display: block !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            box-shadow: none !important;
        }
        .progress-report-sheet {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
    }
</style>
@endsection
