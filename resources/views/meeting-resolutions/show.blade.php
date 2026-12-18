@extends('layouts.admin')

@section('title', 'Meeting Resolution')

@section('content')
@php
    $present = $meeting->attendees->where('attendance_status', 'present');
    $absent = $meeting->attendees->where('attendance_status', 'absent');
@endphp
<div class="meeting-resolution-view">
    <div class="page-header no-print">
        <div>
            <h2>Meeting Resolution</h2>
            <a href="{{ route('meeting-resolutions.index') }}" class="muted">← Back to meeting resolutions</a>
        </div>
        <div class="header-actions">
            @if ($canManage)
                <a href="{{ route('meeting-resolutions.edit', $meeting) }}" class="btn btn-secondary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    Edit Points
                </a>
                <form method="POST" action="{{ route('meeting-resolutions.generate', $meeting) }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-with-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="23 4 23 10 17 10"/>
                            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                        </svg>
                        Regenerate
                    </button>
                </form>
            @endif
            @if ($meeting->hasUploadedPdf())
                <a href="{{ asset('storage/'.$meeting->pdf_path) }}" class="btn btn-secondary btn-with-icon" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>
                    Open PDF
                </a>
            @endif
            <button type="button" class="btn btn-primary btn-with-icon" onclick="window.print()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>
                </svg>
                Print Resolution
            </button>
        </div>
    </div>

    <div class="card meeting-resolution-sheet">
        <header class="meeting-resolution-sheet__header">
            <div>
                <p class="meeting-resolution-sheet__eyebrow">Official Meeting Resolution</p>
                <h3>{{ $meeting->title }}</h3>
                <p class="muted" style="margin:0.35rem 0 0">
                    {{ $meeting->department?->name ?? 'General' }}
                    ·
                    <span class="badge badge-{{ $meeting->status === 'finalized' ? 'active' : 'inactive' }}">{{ $meeting->statusLabel() }}</span>
                </p>
            </div>
            <div class="meeting-resolution-sheet__meta">
                <p><span>Date</span><strong>{{ \App\Support\DateFormat::date($meeting->meeting_date) }}</strong></p>
                @if ($meeting->meeting_time)
                    <p><span>Time</span><strong>{{ substr((string) $meeting->meeting_time, 0, 5) }}</strong></p>
                @endif
                @if ($meeting->venue)
                    <p><span>Venue</span><strong>{{ $meeting->venue }}</strong></p>
                @endif
                @if ($meeting->chairperson)
                    <p><span>Chairperson</span><strong>{{ $meeting->chairperson }}</strong></p>
                @endif
                @if ($meeting->generated_at)
                    <p><span>Generated</span><strong>{{ \App\Support\DateFormat::dateTime($meeting->generated_at) }}</strong></p>
                @endif
            </div>
        </header>

        <section class="meeting-resolution-section">
            <h4>Attendance</h4>
            <div class="meeting-attendance-grid">
                <div>
                    <p class="muted small"><strong>Present ({{ $present->count() }})</strong></p>
                    <ul>
                        @forelse ($present as $attendee)
                            <li>
                                {{ $attendee->name }}
                                @if ($attendee->designation)
                                    <span class="muted">— {{ $attendee->designation }}</span>
                                @endif
                            </li>
                        @empty
                            <li class="muted">None recorded</li>
                        @endforelse
                    </ul>
                </div>
                <div>
                    <p class="muted small"><strong>Absent ({{ $absent->count() }})</strong></p>
                    <ul>
                        @forelse ($absent as $attendee)
                            <li>
                                {{ $attendee->name }}
                                @if ($attendee->designation)
                                    <span class="muted">— {{ $attendee->designation }}</span>
                                @endif
                            </li>
                        @empty
                            <li class="muted">None recorded</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </section>

        <section class="meeting-resolution-section">
            <h4>Main Points / Resolutions</h4>
            <ol class="meeting-points-list">
                @forelse ($meeting->points as $point)
                    <li>{{ $point->point_text }}</li>
                @empty
                    <li class="muted">No main points recorded yet.</li>
                @endforelse
            </ol>
        </section>

        @if (filled($meeting->notes))
            <section class="meeting-resolution-section">
                <h4>Additional Notes</h4>
                <p style="white-space:pre-wrap;margin:0">{{ $meeting->notes }}</p>
            </section>
        @endif

        @if ($meeting->hasGeneratedResolution())
            <section class="meeting-resolution-section meeting-resolution-section--generated">
                <h4>System Generated Resolution</h4>
                <pre class="meeting-generated-text">{{ $meeting->generated_resolution }}</pre>
            </section>
        @endif

        @if ($meeting->hasUploadedPdf())
            <section class="meeting-resolution-section no-print">
                <h4>Uploaded PDF Resolution</h4>
                <p class="muted" style="margin:0 0 0.5rem">
                    {{ $meeting->pdf_original_name ?: 'resolution.pdf' }}
                </p>
                <a href="{{ asset('storage/'.$meeting->pdf_path) }}" class="btn btn-secondary btn-with-icon" target="_blank" rel="noopener">
                    View / Download PDF
                </a>
            </section>
        @endif

        <footer class="meeting-resolution-sheet__footer muted small">
            Added by {{ $meeting->creator?->name ?? '—' }}
            @if ($meeting->updater)
                · Last edited by {{ $meeting->updater->name }}
            @endif
            · {{ \App\Support\DateFormat::dateTime($meeting->updated_at) }}
        </footer>
    </div>
</div>

<style>
    .meeting-resolution-sheet__header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 1.25rem;
        margin-bottom: 1.25rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
    }
    .meeting-resolution-sheet__eyebrow {
        margin: 0 0 0.25rem;
        font-size: 0.8rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #64748b;
    }
    .meeting-resolution-sheet__header h3 {
        margin: 0;
        font-size: 1.35rem;
    }
    .meeting-resolution-sheet__meta {
        display: grid;
        gap: 0.35rem;
        min-width: 220px;
    }
    .meeting-resolution-sheet__meta p {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        margin: 0;
        font-size: 0.92rem;
    }
    .meeting-resolution-sheet__meta span { color: #64748b; }
    .meeting-resolution-section {
        margin-top: 1.25rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(15, 23, 42, 0.08);
    }
    .meeting-resolution-section h4 {
        margin: 0 0 0.65rem;
        font-size: 1rem;
    }
    .meeting-attendance-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }
    .meeting-attendance-grid ul,
    .meeting-points-list {
        margin: 0;
        padding-left: 1.15rem;
    }
    .meeting-attendance-grid li,
    .meeting-points-list li {
        margin: 0.35rem 0;
        line-height: 1.45;
    }
    .meeting-generated-text {
        margin: 0;
        white-space: pre-wrap;
        word-break: break-word;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.85rem;
        line-height: 1.5;
        background: #f8fafc;
        border: 1px solid var(--border);
        border-radius: 0.65rem;
        padding: 1rem;
        color: #0f172a;
    }
    .meeting-resolution-sheet__footer {
        margin-top: 1.25rem;
        padding-top: 0.85rem;
        border-top: 1px solid rgba(15, 23, 42, 0.08);
    }
    @media (max-width: 720px) {
        .meeting-attendance-grid {
            grid-template-columns: 1fr;
        }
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
        .meeting-resolution-view {
            display: block !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            box-shadow: none !important;
        }
        .meeting-resolution-sheet {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
    }
</style>
@endsection
