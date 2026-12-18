@extends('layouts.admin')

@section('title', 'CAA Dashboard')

@section('content')
<div class="caa-page">
    <div class="caa-dashboard-top">
        <div class="page-header page-header--caa page-header--caa-dashboard">
            <div>
                <h2>CAA Dashboard</h2>
                <p class="muted">Status-wise counts and charts with date and officer filters</p>
                @if ($hasFilters)
                    <p class="muted caa-dashboard-filter-note">
                        Showing filtered stats
                        @if ($filters['from_date'] || $filters['to_date'])
                            for submission date
                            @if ($filters['from_date']) from {{ \App\Support\DateFormat::date($filters['from_date']) }} @endif
                            @if ($filters['to_date']) to {{ \App\Support\DateFormat::date($filters['to_date']) }} @endif
                        @endif
                        @if ($filters['officer'])
                            @php
                                $selectedOfficer = $officerOptions->firstWhere('allotted_userid', $filters['officer']);
                            @endphp
                            · officer {{ $selectedOfficer?->allotted_username ?: $filters['officer'] }}
                        @endif
                    </p>
                @endif
                @error('to_date')
                    <p class="muted" style="color:#b91c1c;margin-top:0.35rem">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <form class="caa-dashboard-filters card" method="GET" action="{{ route('caa-operations.dashboard') }}">
            <div class="caa-dashboard-filters__row">
                <label class="caa-dashboard-filters__field">
                    <span>From date</span>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] }}">
                </label>
                <label class="caa-dashboard-filters__field">
                    <span>To date</span>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] }}">
                </label>
                <label class="caa-dashboard-filters__field caa-dashboard-filters__field--officer">
                    <span>Officer</span>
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
            </div>
            <div class="caa-dashboard-filters__actions">
                <button type="submit" class="btn btn-sm btn-primary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    Filter
                </button>
                <a href="{{ route('caa-operations.dashboard') }}" class="btn btn-sm btn-secondary btn-with-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="1 4 1 10 7 10"/>
                        <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                    </svg>
                    Reset
                </a>
            </div>
        </form>
    </div>

    <section class="caa-status-section">
        <div class="caa-status-section__header">
            <h3>All status-wise counts</h3>
            <p class="muted">Every Under Process mark, Deficiency, and Fresh Application status</p>
        </div>
        <div class="caa-status-grid">
            @foreach ($processStatusBreakdown as $row)
                <a
                    href="{{ route('caa-operations.index', array_filter(array_merge($filterQuery, [
                        'tab' => $row['group'],
                        'process_status' => $row['key'],
                        'officer' => $filters['officer'] ?: null,
                    ]))) }}"
                    class="caa-status-card caa-status-card--{{ $row['group'] }} caa-status-card--mark-{{ $row['key'] }}"
                    style="--caa-status-accent: {{ $row['color'] }}"
                >
                    <div class="caa-status-card__top">
                        <span class="caa-status-card__group">{{ $row['group_label'] }}</span>
                        <span class="caa-status-card__icon" aria-hidden="true">
                            {!! \App\Models\CaaOperation::statusIconSvg($row['key'], 'caa-status-card__icon-svg') !!}
                        </span>
                    </div>
                    <strong class="caa-status-card__label">{{ $row['label'] }}</strong>
                    <div class="caa-status-card__footer">
                        <span class="caa-status-card__count">{{ number_format($row['total']) }}</span>
                        <span class="caa-status-card__meta">{{ $row['percent'] }}% of total</span>
                    </div>
                    <span class="caa-status-card__bar" aria-hidden="true">
                        <span style="width: {{ min(100, $row['percent']) }}%"></span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="dashboard-charts caa-dashboard-charts" style="margin-top:1.15rem">
        <div class="card dashboard-chart-card">
            <div class="dashboard-section-header">
                <div>
                    <h3>Group overview</h3>
                    <p class="muted">Under Process vs Fresh Application</p>
                </div>
            </div>
            <div class="dashboard-chart-card__body dashboard-chart-card__body--pie">
                <canvas id="caa-chart-groups" aria-label="CAA status group doughnut chart" role="img"></canvas>
            </div>
        </div>

        <div class="card dashboard-chart-card">
            <div class="dashboard-section-header">
                <div>
                    <h3>Status breakdown</h3>
                    <p class="muted">All File Status marks by count</p>
                </div>
            </div>
            <div class="dashboard-chart-card__body caa-dashboard-chart__body--bar">
                <canvas id="caa-chart-statuses" aria-label="CAA process status bar chart" role="img"></canvas>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="caa-dashboard-chart-data">@json($chartData)</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
<script>
    (function () {
        if (typeof Chart === 'undefined') return;

        var raw = document.getElementById('caa-dashboard-chart-data');
        if (!raw) return;

        var data = JSON.parse(raw.textContent || '{}');
        var groups = data.groups || [];
        var statuses = data.statuses || [];
        var muted = '#64748b';
        var grid = '#e2e8f0';

        Chart.defaults.font.family = "var(--font-sans), system-ui, sans-serif";
        Chart.defaults.color = muted;
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.boxWidth = 8;
        Chart.defaults.plugins.legend.labels.padding = 16;

        var groupsEl = document.getElementById('caa-chart-groups');
        if (groupsEl) {
            new Chart(groupsEl, {
                type: 'doughnut',
                data: {
                    labels: groups.map(function (row) { return row.label; }),
                    datasets: [{
                        data: groups.map(function (row) { return row.total; }),
                        backgroundColor: groups.map(function (row) { return row.color; }),
                        hoverOffset: 6,
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { padding: 18 },
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (ctx) {
                                    var row = groups[ctx.dataIndex] || {};
                                    return ' ' + (row.label || '') + ': ' + (row.total || 0) + ' (' + (row.percent || 0) + '%)';
                                },
                            },
                        },
                    },
                },
            });
        }

        var statusesEl = document.getElementById('caa-chart-statuses');
        if (statusesEl) {
            new Chart(statusesEl, {
                type: 'bar',
                data: {
                    labels: statuses.map(function (row) {
                        var label = row.label || '';
                        return label.length > 28 ? label.slice(0, 26) + '…' : label;
                    }),
                    datasets: [{
                        label: 'Records',
                        data: statuses.map(function (row) { return row.total; }),
                        backgroundColor: statuses.map(function (row) { return row.color; }),
                        borderRadius: 8,
                        borderSkipped: false,
                        maxBarThickness: 28,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                title: function (items) {
                                    var index = items[0] && items[0].dataIndex;
                                    return (statuses[index] && statuses[index].label) || '';
                                },
                                label: function (ctx) {
                                    var row = statuses[ctx.dataIndex] || {};
                                    return ' ' + (row.total || 0) + ' records (' + (row.percent || 0) + '%)';
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: grid, drawBorder: false },
                            border: { display: false },
                        },
                        y: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { autoSkip: false },
                        },
                    },
                },
            });
        }
    })();
</script>
@endsection
