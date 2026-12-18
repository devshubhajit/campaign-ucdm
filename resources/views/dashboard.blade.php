@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div>
    <div class="page-header">
        <div>
            <h2>Dashboard</h2>
            <p class="muted">Overview of campaigns, booth locations, and WhatsApp activity</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('campaigns.create') }}" class="btn btn-primary">+ New Campaign</a>
        </div>
    </div>

    <div class="dashboard-stats">
        <div class="dashboard-stat">
            <div class="dashboard-stat__icon dashboard-stat__icon--campaigns">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 10v4h4l7 7V3L8 10H4z" />
                    <path d="M16 8.5a4.5 4.5 0 0 1 0 7" />
                </svg>
            </div>
            <div>
                <p class="dashboard-stat__label">Campaigns</p>
                <p class="dashboard-stat__value">{{ $stats['campaigns'] }}</p>
                <p class="dashboard-stat__meta">{{ $stats['active_campaigns'] }} active</p>
            </div>
        </div>

        <div class="dashboard-stat">
            <div class="dashboard-stat__icon dashboard-stat__icon--locations">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                    <circle cx="12" cy="10" r="3" />
                </svg>
            </div>
            <div>
                <p class="dashboard-stat__label">Locations</p>
                <p class="dashboard-stat__value">{{ $stats['locations'] }}</p>
                <p class="dashboard-stat__meta">Booths in database</p>
            </div>
        </div>

        <div class="dashboard-stat">
            <div class="dashboard-stat__icon dashboard-stat__icon--messages">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
            </div>
            <div>
                <p class="dashboard-stat__label">Messages today</p>
                <p class="dashboard-stat__value">{{ $stats['messages_today'] }}</p>
                <p class="dashboard-stat__meta">WhatsApp traffic</p>
            </div>
        </div>

        <div class="dashboard-stat">
            <div class="dashboard-stat__icon dashboard-stat__icon--status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
            </div>
            <div>
                <p class="dashboard-stat__label">WhatsApp</p>
                <p class="dashboard-stat__value dashboard-stat__value--badge">
                    <span class="badge badge-{{ $whatsappActive ? 'active' : 'inactive' }}">
                        {{ $whatsappActive ? 'Active' : 'Inactive' }}
                    </span>
                </p>
                <p class="dashboard-stat__meta">
                    @if ($activeCampaign)
                        Active: {{ $activeCampaign->name }}
                    @else
                        No active campaign
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="dashboard-charts" data-dashboard-charts>
        <div class="card dashboard-chart-card">
            <div class="dashboard-section-header">
                <div>
                    <h3>WhatsApp messages</h3>
                    <p class="muted">Last 7 days activity</p>
                </div>
            </div>
            <div class="dashboard-chart-card__body">
                <canvas id="chart-messages-bar" aria-label="WhatsApp messages bar chart" role="img"></canvas>
            </div>
        </div>

        <div class="card dashboard-chart-card">
            <div class="dashboard-section-header">
                <div>
                    <h3>Campaign status</h3>
                    <p class="muted">Active vs inactive campaigns</p>
                </div>
            </div>
            <div class="dashboard-chart-card__body dashboard-chart-card__body--pie">
                <canvas id="chart-campaign-status" aria-label="Campaign status pie chart" role="img"></canvas>
            </div>
        </div>

        <div class="card dashboard-chart-card">
            <div class="dashboard-section-header">
                <div>
                    <h3>Locations by campaign</h3>
                    <p class="muted">Booth count across campaigns</p>
                </div>
            </div>
            <div class="dashboard-chart-card__body">
                <canvas id="chart-locations-bar" aria-label="Locations by campaign bar chart" role="img"></canvas>
            </div>
        </div>

        <div class="card dashboard-chart-card">
            <div class="dashboard-section-header">
                <div>
                    <h3>Message direction</h3>
                    <p class="muted">Incoming vs outgoing traffic</p>
                </div>
            </div>
            <div class="dashboard-chart-card__body dashboard-chart-card__body--pie">
                <canvas id="chart-message-direction" aria-label="Message direction pie chart" role="img"></canvas>
            </div>
        </div>
    </div>

    <script type="application/json" id="dashboard-chart-data">@json($chartData)</script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            if (typeof Chart === 'undefined') return;

            var raw = document.getElementById('dashboard-chart-data');
            if (!raw) return;

            var data = JSON.parse(raw.textContent || '{}');
            var messages = data.messagesLast7Days || [];
            var campaignStatus = data.campaignStatus || {};
            var locations = data.locationsByCampaign || [];
            var direction = data.messageDirection || {};

            var teal = '#0f766e';
            var sky = '#0284c7';
            var amber = '#d97706';
            var slate = '#94a3b8';
            var grid = '#e2e8f0';
            var muted = '#64748b';

            Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
            Chart.defaults.color = muted;
            Chart.defaults.plugins.legend.labels.usePointStyle = true;
            Chart.defaults.plugins.legend.labels.boxWidth = 8;
            Chart.defaults.plugins.legend.labels.padding = 16;

            var barOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: grid, drawBorder: false },
                        border: { display: false },
                    },
                },
            };

            var pieOptions = {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { padding: 18 },
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                    },
                },
            };

            var messagesEl = document.getElementById('chart-messages-bar');
            if (messagesEl) {
                new Chart(messagesEl, {
                    type: 'bar',
                    data: {
                        labels: messages.map(function (row) { return row.label; }),
                        datasets: [{
                            label: 'Messages',
                            data: messages.map(function (row) { return row.count; }),
                            backgroundColor: teal,
                            hoverBackgroundColor: '#0d9488',
                            borderRadius: 8,
                            borderSkipped: false,
                            maxBarThickness: 36,
                        }],
                    },
                    options: Object.assign({}, barOptions, {
                        plugins: Object.assign({}, barOptions.plugins, {
                            tooltip: Object.assign({}, barOptions.plugins.tooltip, {
                                callbacks: {
                                    title: function (items) {
                                        var index = items[0] && items[0].dataIndex;
                                        return (messages[index] && messages[index].full) || '';
                                    },
                                },
                            }),
                        }),
                    }),
                });
            }

            var statusEl = document.getElementById('chart-campaign-status');
            if (statusEl) {
                new Chart(statusEl, {
                    type: 'doughnut',
                    data: {
                        labels: ['Active', 'Inactive'],
                        datasets: [{
                            data: [campaignStatus.active || 0, campaignStatus.inactive || 0],
                            backgroundColor: [teal, slate],
                            hoverOffset: 4,
                            borderWidth: 0,
                        }],
                    },
                    options: pieOptions,
                });
            }

            var locationsEl = document.getElementById('chart-locations-bar');
            if (locationsEl) {
                new Chart(locationsEl, {
                    type: 'bar',
                    data: {
                        labels: locations.map(function (row) {
                            var name = row.name || 'Untitled';
                            return name.length > 16 ? name.slice(0, 14) + '…' : name;
                        }),
                        datasets: [{
                            label: 'Locations',
                            data: locations.map(function (row) { return row.count; }),
                            backgroundColor: sky,
                            hoverBackgroundColor: '#0369a1',
                            borderRadius: 8,
                            borderSkipped: false,
                            maxBarThickness: 36,
                        }],
                    },
                    options: Object.assign({}, barOptions, {
                        plugins: Object.assign({}, barOptions.plugins, {
                            tooltip: Object.assign({}, barOptions.plugins.tooltip, {
                                callbacks: {
                                    title: function (items) {
                                        var index = items[0] && items[0].dataIndex;
                                        return (locations[index] && locations[index].name) || '';
                                    },
                                },
                            }),
                        }),
                    }),
                });
            }

            var directionEl = document.getElementById('chart-message-direction');
            if (directionEl) {
                new Chart(directionEl, {
                    type: 'doughnut',
                    data: {
                        labels: ['Incoming', 'Outgoing'],
                        datasets: [{
                            data: [direction.incoming || 0, direction.outgoing || 0],
                            backgroundColor: [amber, teal],
                            hoverOffset: 4,
                            borderWidth: 0,
                        }],
                    },
                    options: pieOptions,
                });
            }
        })();
    </script>

    <div class="card dashboard-map-card" style="margin-top:1.5rem">
        <div class="dashboard-section-header">
            <div>
                <h3>West Bengal campaign map</h3>
                <p class="muted">Booth locations plotted by latitude &amp; longitude</p>
            </div>
            <div class="dashboard-map-toolbar">
                <label class="dashboard-map-filter">
                    <span class="sr-only">Filter campaign</span>
                    <select id="dashboard-map-campaign-filter" aria-label="Filter campaign on map">
                        <option value="">All campaigns ({{ $mapData['locations']->count() }})</option>
                        @foreach ($mapData['campaigns'] as $campaign)
                            <option value="{{ $campaign['id'] }}">
                                {{ $campaign['name'] }} ({{ $campaign['count'] }})
                            </option>
                        @endforeach
                    </select>
                </label>
                <span class="dashboard-map-count muted small" id="dashboard-map-visible-count">
                    Showing {{ $mapData['locations']->count() }} booths
                </span>
            </div>
        </div>
        <div id="dashboard-wb-map" class="dashboard-map" role="img" aria-label="West Bengal map with campaign booth locations"></div>
        <div class="dashboard-map-legend-panel">
            <div class="dashboard-map-legend-panel__head">
                <h4>Campaign color key</h4>
                <p class="muted small">Each color on the map represents one campaign type</p>
            </div>
            <div class="dashboard-map-legend" id="dashboard-map-legend">
                @forelse ($mapData['campaigns'] as $campaign)
                    <button
                        type="button"
                        class="dashboard-map-legend__item"
                        data-legend-campaign="{{ $campaign['id'] }}"
                        title="Show only {{ $campaign['name'] }}"
                    >
                        <i style="background: {{ $campaign['color'] }}"></i>
                        <span class="dashboard-map-legend__meta">
                            <strong>{{ $campaign['name'] }}</strong>
                            <span>
                                <em class="dashboard-map-legend__status dashboard-map-legend__status--{{ $campaign['status'] }}">
                                    {{ ucfirst($campaign['status']) }}
                                </em>
                                · {{ $campaign['count'] }} booths
                            </span>
                        </span>
                    </button>
                @empty
                    <p class="muted small" style="margin:0">No campaign locations with valid coordinates yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <script type="application/json" id="dashboard-map-data">@json($mapData)</script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
    <script>
        (function () {
            if (typeof L === 'undefined') return;

            var raw = document.getElementById('dashboard-map-data');
            var mapEl = document.getElementById('dashboard-wb-map');
            var filterEl = document.getElementById('dashboard-map-campaign-filter');
            var countEl = document.getElementById('dashboard-map-visible-count');
            if (!raw || !mapEl) return;

            var mapData = JSON.parse(raw.textContent || '{}');
            var locations = mapData.locations || [];
            var campaigns = mapData.campaigns || [];
            var center = mapData.center || [23.8, 87.9];
            var zoom = mapData.zoom || 7;
            var colorByCampaign = {};

            campaigns.forEach(function (campaign) {
                colorByCampaign[String(campaign.id)] = campaign.color || '#0f766e';
            });

            var map = L.map(mapEl, {
                scrollWheelZoom: false,
                zoomControl: true,
            }).setView(center, zoom);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(map);

            mapEl.addEventListener('mouseenter', function () { map.scrollWheelZoom.enable(); });
            mapEl.addEventListener('mouseleave', function () { map.scrollWheelZoom.disable(); });

            fetch(mapData.geojsonUrl || '/geo/west-bengal.geojson')
                .then(function (response) { return response.json(); })
                .then(function (geojson) {
                    var boundary = L.geoJSON(geojson, {
                        style: {
                            color: '#0f766e',
                            weight: 2,
                            opacity: 0.9,
                            fillColor: '#14b8a6',
                            fillOpacity: 0.08,
                        },
                    }).addTo(map);

                    try {
                        map.fitBounds(boundary.getBounds(), { padding: [18, 18], maxZoom: 8 });
                    } catch (e) {}
                })
                .catch(function () {});

            var cluster = L.markerClusterGroup({
                showCoverageOnHover: false,
                maxClusterRadius: 48,
                spiderfyOnMaxZoom: true,
            });
            map.addLayer(cluster);

            // Floating legend on the map itself.
            var MapLegend = L.Control.extend({
                options: { position: 'bottomleft' },
                onAdd: function () {
                    var div = L.DomUtil.create('div', 'dashboard-map-floating-legend');
                    div.innerHTML = '<div class="dashboard-map-floating-legend__title">Campaign colors</div>'
                        + campaigns.map(function (campaign) {
                            return '<div class="dashboard-map-floating-legend__row">'
                                + '<i style="background:' + (campaign.color || '#0f766e') + '"></i>'
                                + '<span>' + escapeHtml(campaign.name) + '</span>'
                                + '</div>';
                        }).join('');
                    L.DomEvent.disableClickPropagation(div);
                    return div;
                },
            });
            if (campaigns.length) {
                map.addControl(new MapLegend());
            }

            function popupHtml(point) {
                var color = point.color || colorByCampaign[String(point.campaign_id)] || '#0f766e';
                return ''
                    + '<div class="dashboard-map-popup">'
                    + '<strong>' + escapeHtml(point.booth_name || 'Booth') + '</strong>'
                    + '<div class="dashboard-map-popup__campaign">'
                    + '<i style="background:' + color + '"></i>'
                    + '<span>' + escapeHtml(point.campaign || '') + '</span>'
                    + '</div>'
                    + (point.block ? '<div class="muted">Block: ' + escapeHtml(point.block) + '</div>' : '')
                    + '<div class="muted">' + point.lat + ', ' + point.lng + '</div>'
                    + (point.map_link
                        ? '<a href="' + escapeHtml(point.map_link) + '" target="_blank" rel="noopener">Open in Google Maps</a>'
                        : '')
                    + '</div>';
            }

            function escapeHtml(value) {
                return String(value || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function setActiveLegend(campaignId) {
                document.querySelectorAll('[data-legend-campaign]').forEach(function (button) {
                    var isActive = campaignId && String(button.getAttribute('data-legend-campaign')) === String(campaignId);
                    button.classList.toggle('dashboard-map-legend__item--active', isActive);
                });
            }

            function renderMarkers(campaignId) {
                cluster.clearLayers();
                var visible = locations.filter(function (point) {
                    return !campaignId || String(point.campaign_id) === String(campaignId);
                });

                visible.forEach(function (point) {
                    var color = point.color || colorByCampaign[String(point.campaign_id)] || '#0f766e';
                    var marker = L.circleMarker([point.lat, point.lng], {
                        radius: 6,
                        color: '#fff',
                        weight: 1.5,
                        fillColor: color,
                        fillOpacity: 0.95,
                    }).bindPopup(popupHtml(point));
                    cluster.addLayer(marker);
                });

                if (countEl) {
                    countEl.textContent = 'Showing ' + visible.length + ' booth' + (visible.length === 1 ? '' : 's');
                }

                setActiveLegend(campaignId);

                if (visible.length) {
                    try {
                        map.fitBounds(cluster.getBounds(), { padding: [24, 24], maxZoom: 11 });
                    } catch (e) {}
                } else {
                    map.setView(center, zoom);
                }
            }

            renderMarkers('');

            if (filterEl) {
                filterEl.addEventListener('change', function () {
                    renderMarkers(filterEl.value);
                });
            }

            document.querySelectorAll('[data-legend-campaign]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var campaignId = button.getAttribute('data-legend-campaign') || '';
                    if (filterEl) {
                        // Toggle: click same campaign again => show all.
                        filterEl.value = (filterEl.value === campaignId) ? '' : campaignId;
                        renderMarkers(filterEl.value);
                    } else {
                        renderMarkers(campaignId);
                    }
                });
            });

            setTimeout(function () { map.invalidateSize(); }, 120);
            window.addEventListener('resize', function () { map.invalidateSize(); });
        })();
    </script>

    <div class="card card--table" style="margin-top: 1.5rem;">
        <div class="dashboard-section-header">
            <div>
                <h3>Recent campaigns</h3>
                <p class="muted">Latest campaigns in the system</p>
            </div>
            <a href="{{ route('campaigns.index') }}" class="btn btn-secondary btn-sm">View all</a>
        </div>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Locations</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentCampaigns as $campaign)
                        <tr>
                            <td data-label="Name"><strong>{{ $campaign->name }}</strong></td>
                            <td data-label="Status">
                                <span class="badge badge-{{ $campaign->status }}">{{ $campaign->status }}</span>
                            </td>
                            <td data-label="Locations">{{ $campaign->locations_count }}</td>
                            <td data-label="Actions" class="actions">
                                <a href="{{ route('campaigns.locations.index', $campaign) }}" class="btn btn-icon btn-icon--secondary" title="View locations" aria-label="View locations">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span class="sr-only">View locations</span>
                                </a>
                                <a href="{{ route('campaigns.edit', $campaign) }}" class="btn btn-icon btn-icon--secondary" title="Edit campaign" aria-label="Edit campaign">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    <span class="sr-only">Edit campaign</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">
                                <div class="empty-state">
                                    <p>No campaigns yet</p>
                                    <span>Create your first campaign to get started.</span>
                                    <a href="{{ route('campaigns.create') }}" class="btn btn-primary">+ New Campaign</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
