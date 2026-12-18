@extends('progress-reports.pdf.layout')

@section('doc-title', 'Progress Report')
@section('head-title', 'Progress Report')

@section('styles')
<style>
    .lead {
        padding-bottom: 14px;
    }

    .lead__title {
        font-size: 17px;
        font-weight: bold;
        color: #0f172a;
        letter-spacing: -0.01em;
    }

    .lead__sub {
        font-size: 9px;
        color: #64748b;
        padding-top: 3px;
    }

    .stats {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 16px;
    }

    .stats td {
        width: 25%;
        padding: 0 4px;
        vertical-align: top;
    }

    .stats td.is-first {
        padding-left: 0;
    }

    .stats td.is-last {
        padding-right: 0;
    }

    .stat {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 3px solid #14b8a6;
        border-radius: 10px;
        padding: 9px 11px;
    }

    .stat__label {
        font-size: 7px;
        text-transform: uppercase;
        letter-spacing: 0.11em;
        color: #64748b;
    }

    .stat__value {
        font-size: 13px;
        font-weight: bold;
        color: #0f172a;
        padding-top: 2px;
    }

    .stat__hint {
        font-size: 7.5px;
        color: #94a3b8;
    }

    .chips {
        padding-bottom: 4px;
    }

    .chip {
        display: inline-block;
        background-color: #ccfbf1;
        border-radius: 999px;
        padding: 3px 10px;
        margin: 0 4px 4px 0;
        font-size: 8px;
        color: #115e59;
    }

    .chip strong {
        color: #0f766e;
    }

    .grid {
        width: 100%;
        border-collapse: collapse;
        font-size: 9px;
    }

    .grid thead th {
        background-color: #0f766e;
        color: #ffffff;
        text-align: left;
        font-size: 7.5px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 7px 8px;
    }

    .grid tbody td {
        padding: 6px 8px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: top;
    }

    .grid tbody tr.is-alt td {
        background-color: #f8fafc;
    }

    .grid .col-index {
        width: 26px;
        color: #94a3b8;
    }

    .grid .col-date {
        width: 66px;
        font-weight: bold;
        color: #0f172a;
    }

    .details {
        page-break-before: always;
    }

    .entry {
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        margin-bottom: 11px;
        page-break-inside: avoid;
    }

    .entry__head {
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        border-top-left-radius: 11px;
        border-top-right-radius: 11px;
        padding: 8px 11px;
    }

    .entry__head table {
        width: 100%;
        border-collapse: collapse;
    }

    .entry__head td {
        padding: 0;
        vertical-align: middle;
    }

    .entry__badge {
        display: inline-block;
        background-color: #0f766e;
        color: #ffffff;
        border-radius: 6px;
        padding: 2px 8px;
        font-size: 8px;
        font-weight: bold;
    }

    .entry__dept {
        font-size: 10.5px;
        font-weight: bold;
        color: #0f172a;
        padding-top: 3px;
    }

    .entry__meta {
        text-align: right;
        font-size: 8px;
        color: #64748b;
    }

    .entry__meta strong {
        color: #1e293b;
    }

    .params {
        width: 100%;
        border-collapse: collapse;
        font-size: 9px;
    }

    .params td {
        padding: 6px 11px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
    }

    .params tr:last-child td {
        border-bottom: none;
    }

    .params .params__label {
        width: 38%;
        color: #475569;
        font-weight: bold;
        background-color: #fcfdfe;
    }

    .params .params__value {
        color: #0f172a;
    }

    .params__empty {
        padding: 9px 11px;
        font-size: 8.5px;
        color: #94a3b8;
    }

    .empty {
        border: 1px dashed #cbd5e1;
        border-radius: 11px;
        padding: 22px;
        text-align: center;
        color: #64748b;
        font-size: 9.5px;
    }

    a {
        color: #0f766e;
    }
</style>
@endsection

@section('body')
<div class="lead">
    <div class="lead__title">Daily Progress Report</div>
    <div class="lead__sub">
        {{ $scopeLabel }}
        @if ($rangeFrom && $rangeTo)
            &middot; {{ \App\Support\DateFormat::date($rangeFrom) }} &ndash; {{ \App\Support\DateFormat::date($rangeTo) }}
        @endif
    </div>
</div>

<table class="stats">
    <tr>
        <td class="is-first">
            <div class="stat">
                <div class="stat__label">Entries</div>
                <div class="stat__value">{{ $entries->count() }}</div>
                <div class="stat__hint">{{ $matchedTotal }} matched the filters</div>
            </div>
        </td>
        <td>
            <div class="stat">
                <div class="stat__label">Departments</div>
                <div class="stat__value">{{ $departmentCount }}</div>
                <div class="stat__hint">covered in this report</div>
            </div>
        </td>
        <td>
            <div class="stat">
                <div class="stat__label">Contributors</div>
                <div class="stat__value">{{ $contributorCount }}</div>
                <div class="stat__hint">submitting accounts</div>
            </div>
        </td>
        <td class="is-last">
            <div class="stat">
                <div class="stat__label">Days covered</div>
                <div class="stat__value">{{ $dayCount }}</div>
                <div class="stat__hint">distinct report dates</div>
            </div>
        </td>
    </tr>
</table>

@if (! empty($filters))
    <div class="section">
        <div class="section__title">Filters applied</div>
        <div class="chips">
            @foreach ($filters as $filter)
                <span class="chip"><strong>{{ $filter['label'] }}:</strong> {{ $filter['value'] }}</span>
            @endforeach
        </div>
    </div>
@endif

@if ($isTruncated)
    <div class="section">
        <div class="note">
            Showing the {{ $maxEntries }} most recent entries of {{ $matchedTotal }} matches. Narrow the date range or
            department filter to export a smaller, complete set.
        </div>
    </div>
@endif

@if ($entries->isEmpty())
    <div class="empty">No progress reports match the selected filters.</div>
@else
    <div class="section">
        <div class="section__title">Summary</div>
        <table class="grid">
            <thead>
                <tr>
                    <th class="col-index">#</th>
                    <th class="col-date">Date</th>
                    <th>Department</th>
                    @if ($isAdminViewer)
                        <th>Submitted by</th>
                    @endif
                    <th>Added by</th>
                    <th>Last edited by</th>
                    <th>Updated</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $index => $entry)
                    <tr class="{{ $index % 2 === 1 ? 'is-alt' : '' }}">
                        <td class="col-index">{{ $index + 1 }}</td>
                        <td class="col-date">{{ \App\Support\DateFormat::date($entry->entry_date) }}</td>
                        <td>{{ $entry->department?->name ?? '—' }}</td>
                        @if ($isAdminViewer)
                            <td>{{ $entry->user?->name ?? '—' }}</td>
                        @endif
                        <td>{{ $entry->creator?->name ?? '—' }}</td>
                        <td>{{ $entry->updater?->name ?? '—' }}</td>
                        <td>{{ \App\Support\DateFormat::dateTime($entry->updated_at) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section details">
        <div class="section__title">Submitted details</div>
        @foreach ($entries as $index => $entry)
            @php
                $parameters = $parametersByDepartment[(int) $entry->department_id] ?? collect();
                $valuesByKey = $entry->values->keyBy('field_key');
            @endphp
            <div class="entry">
                <div class="entry__head">
                    <table>
                        <tr>
                            <td>
                                <span class="entry__badge">{{ \App\Support\DateFormat::date($entry->entry_date) }}</span>
                                <div class="entry__dept">{{ $entry->department?->name ?? 'Department' }}</div>
                            </td>
                            <td class="entry__meta">
                                Submitted by <strong>{{ $entry->user?->name ?? '—' }}</strong><br>
                                Added by {{ $entry->creator?->name ?? '—' }}
                                @if ($entry->updater)
                                    &middot; edited by {{ $entry->updater->name }}
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>

                @if ($parameters->isEmpty())
                    <div class="params__empty">No department parameters are configured for this report format.</div>
                @else
                    <table class="params">
                        @foreach ($parameters as $parameter)
                            @php
                                $valueRow = $valuesByKey->get($parameter->field_key);
                            @endphp
                            <tr>
                                <td class="params__label">{{ $parameter->label }}</td>
                                <td class="params__value">
                                    @if ($parameter->field_type === 'file' && $valueRow?->file_path)
                                        <a href="{{ asset('storage/'.$valueRow->file_path) }}">{{ basename($valueRow->file_path) }}</a>
                                    @elseif ($valueRow)
                                        {{ $valueRow->displayValue() }}
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </div>
        @endforeach
    </div>
@endif
@endsection
