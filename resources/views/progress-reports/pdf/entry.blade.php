@extends('progress-reports.pdf.layout')

@section('doc-title', 'Progress Report')
@section('head-title', 'Progress Report')

@section('styles')
<style>
    .lead {
        padding-bottom: 14px;
    }

    .lead__eyebrow {
        font-size: 7.5px;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: #0f766e;
    }

    .lead__title {
        font-size: 17px;
        font-weight: bold;
        color: #0f172a;
        letter-spacing: -0.01em;
        padding-top: 2px;
    }

    .facts {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 16px;
    }

    .facts td {
        width: 33.33%;
        padding: 0 4px;
        vertical-align: top;
    }

    .facts td.is-first {
        padding-left: 0;
    }

    .facts td.is-last {
        padding-right: 0;
    }

    .fact {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 3px solid #14b8a6;
        border-radius: 10px;
        padding: 9px 11px;
    }

    .fact__label {
        font-size: 7px;
        text-transform: uppercase;
        letter-spacing: 0.11em;
        color: #64748b;
    }

    .fact__value {
        font-size: 10px;
        font-weight: bold;
        color: #0f172a;
        padding-top: 3px;
    }

    .params {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.5px;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
    }

    .params thead th {
        background-color: #0f766e;
        color: #ffffff;
        text-align: left;
        font-size: 7.5px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 7px 11px;
    }

    .params tbody td {
        padding: 8px 11px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: top;
    }

    .params tbody tr:last-child td {
        border-bottom: none;
    }

    .params__label {
        width: 38%;
        font-weight: bold;
        color: #475569;
        background-color: #f8fafc;
    }

    .params__value {
        color: #0f172a;
    }

    .signoff {
        margin-top: 20px;
        border-top: 1px solid #e2e8f0;
        padding-top: 9px;
        font-size: 8.5px;
        color: #64748b;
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
    <div class="lead__eyebrow">Daily Progress Report</div>
    <div class="lead__title">{{ $entry->department?->name ?? 'Department' }}</div>
</div>

<table class="facts">
    <tr>
        <td class="is-first">
            <div class="fact">
                <div class="fact__label">Report date</div>
                <div class="fact__value">{{ \App\Support\DateFormat::date($entry->entry_date) }}</div>
            </div>
        </td>
        <td>
            <div class="fact">
                <div class="fact__label">Submitted by</div>
                <div class="fact__value">{{ $entry->user?->name ?? '—' }}</div>
            </div>
        </td>
        <td class="is-last">
            <div class="fact">
                <div class="fact__label">Last updated</div>
                <div class="fact__value">{{ \App\Support\DateFormat::dateTime($entry->updated_at) }}</div>
            </div>
        </td>
    </tr>
</table>

<div class="section">
    <div class="section__title">Submitted parameters</div>
    @if ($parameters->isEmpty())
        <div class="empty">No department parameters are configured for this report format.</div>
    @else
        <table class="params">
            <thead>
                <tr>
                    <th class="params__label">Parameter</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>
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
            </tbody>
        </table>
    @endif
</div>

<div class="signoff">
    Added by <strong>{{ $entry->creator?->name ?? '—' }}</strong>
    @if ($entry->updater)
        &middot; last edited by <strong>{{ $entry->updater->name }}</strong>
    @endif
</div>
@endsection
