@extends('layouts.organization-app')

@section('title', 'Analytics & Impact - OneHelp')
@section('page_title', 'Analytics & Impact')

@push('styles')
<style>
    .org-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem 1.25rem;
        margin-bottom: 0.75rem;
        font-size: 0.84rem;
        color: var(--org-ink);
    }

    .org-legend__item {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-weight: 600;
    }

    .org-legend__swatch {
        width: 12px;
        height: 3px;
        border-radius: 2px;
    }

    .org-legend__swatch--dashed {
        border-top: 2px dashed #257DE0;
        height: 0;
        width: 14px;
    }

    .org-chart-box {
        position: relative;
        height: 270px;
        width: 100%;
    }

    .org-doughnut-wrap {
        position: relative;
        width: 204px;
        height: 204px;
        margin: 0 auto 1rem;
    }

    .org-doughnut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .org-doughnut-center__val {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--org-ink);
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }

    .org-doughnut-center__lbl {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--org-muted);
        text-transform: uppercase;
        letter-spacing: 0.06em;
        margin-top: 0.25rem;
    }

    .org-breakdown {
        list-style: none;
        padding: 0;
        margin: 0;
        display: grid;
        gap: 0.55rem;
    }

    .org-breakdown li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.86rem;
    }

    .org-breakdown__dot {
        width: 10px;
        height: 10px;
        border-radius: 3px;
        display: inline-block;
        margin-right: 0.45rem;
    }

    .org-table-disclosure {
        margin-top: 0.9rem;
        font-size: 0.84rem;
    }

    .org-table-disclosure summary {
        color: var(--org-teal);
        font-weight: 600;
        cursor: pointer;
    }
</style>
@endpush

@section('content')
@php
    $months = $chartData['months'] ?? [];
    $monthLabels = $chartData['monthLabels'] ?? $months;
    $eventCounts = $chartData['eventCounts'] ?? [];
    $registrationCounts = $chartData['registrationCounts'] ?? [];
    $statusCounts = $chartData['statusCounts'] ?? ['upcoming' => 0, 'past' => 0, 'cancelled' => 0];
    $totalEventsCount = (int) (($statusCounts['upcoming'] ?? 0) + ($statusCounts['past'] ?? 0) + ($statusCounts['cancelled'] ?? 0));
    $hasMonthlyData = collect($eventCounts)->sum() > 0 || collect($registrationCounts)->sum() > 0;

    $analyticsPayload = [
        'months' => $months,
        'monthLabels' => $monthLabels,
        'eventCounts' => $eventCounts,
        'registrationCounts' => $registrationCounts,
        'statusCounts' => $statusCounts,
        'totalEvents' => $totalEventsCount,
    ];
@endphp

<header class="org-page-head">
    <div>
        <h1 class="org-page-title">Analytics &amp; Impact</h1>
        <p class="org-page-sub">Performance overview · Last 6 months ({{ $chartData['period'] ?? '' }})</p>
    </div>

    <div class="org-page-actions org-dropdown">
        <div class="dropdown">
            <button type="button"
                    class="org-btn org-btn--secondary dropdown-toggle"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                <i class="fas fa-download" aria-hidden="true"></i>
                <span>Export</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{{ route('reports.organization.summary', $organization->organization_id) }}">
                        <i class="fas fa-file-pdf" aria-hidden="true"></i>
                        <span>Organization Summary (PDF)</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('reports.export.events') }}">
                        <i class="fas fa-file-excel" aria-hidden="true"></i>
                        <span>Events List (Excel)</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('reports.export.registrations') }}">
                        <i class="fas fa-file-excel" aria-hidden="true"></i>
                        <span>All Registrations (Excel)</span>
                    </a>
                </li>
            </ul>
        </div>

        <a href="{{ route('reports.organization.summary', $organization->organization_id) }}" class="org-btn org-btn--primary org-btn--icon">
            <i class="fas fa-file-pdf" aria-hidden="true"></i>
            <span>Summary PDF</span>
        </a>
    </div>
</header>

{{-- 4 KPI Summary Strip --}}
<section aria-label="Organization impact totals" class="mb-4">
    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="org-stat">
                <div class="org-stat__icon org-stat__icon--navy">
                    <i class="fas fa-calendar-check" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="org-stat__val">{{ number_format($stats['totalEvents'] ?? 0) }}</p>
                    <p class="org-stat__lbl">Total Events</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="org-stat">
                <div class="org-stat__icon org-stat__icon--teal">
                    <i class="fas fa-users" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="org-stat__val">{{ number_format($stats['volunteersMobilized'] ?? 0) }}</p>
                    <p class="org-stat__lbl">Volunteers Mobilized</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="org-stat">
                <div class="org-stat__icon org-stat__icon--amber">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="org-stat__val">{{ number_format($stats['communityHours'] ?? 0) }}</p>
                    <p class="org-stat__lbl">Community Hours</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="org-stat">
                <div class="org-stat__icon org-stat__icon--slate">
                    <i class="fas fa-star" aria-hidden="true"></i>
                </div>
                <div>
                    @if($stats['avgRating'] !== null)
                        <p class="org-stat__val">{{ number_format($stats['avgRating'], 1) }} <span class="fs-6 fw-semibold text-muted">/ 5</span></p>
                        <p class="org-stat__lbl">Volunteer Rating</p>
                    @else
                        <p class="org-stat__val">—</p>
                        <p class="org-stat__lbl">No ratings yet</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Charts Grid --}}
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <section class="org-card h-100" aria-labelledby="trendTitle">
            <div class="org-card__head">
                <div>
                    <h2 class="org-card__title" id="trendTitle">6-Month Activity Trend</h2>
                    <p class="org-card__sub">Monthly events created alongside volunteer applications</p>
                </div>
            </div>
            <div class="org-card__body">
                @if(!$hasMonthlyData)
                    <div class="org-empty">
                        <div class="org-empty__icon">
                            <i class="fas fa-chart-line" aria-hidden="true"></i>
                        </div>
                        <h3>No activity recorded yet</h3>
                        <p class="mb-0">Events created and volunteer applications over the last 6 months will chart here.</p>
                    </div>
                @else
                    <div class="org-legend">
                        <span class="org-legend__item">
                            <span class="org-legend__swatch" style="background: #2C7A6E;" aria-hidden="true"></span>
                            <span class="tabular-nums">Events Created ({{ array_sum($eventCounts) }})</span>
                        </span>
                        <span class="org-legend__item">
                            <span class="org-legend__swatch org-legend__swatch--dashed" aria-hidden="true"></span>
                            <span class="tabular-nums">Applications ({{ array_sum($registrationCounts) }})</span>
                        </span>
                    </div>
                    <div class="org-chart-box">
                        <canvas id="activityTrendChart" aria-label="6-month activity trend chart"></canvas>
                    </div>

                    <details class="org-table-disclosure">
                        <summary>Show data as a table</summary>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm org-table">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th class="text-end">Events Created</th>
                                        <th class="text-end">Applications</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($monthLabels as $idx => $label)
                                        <tr>
                                            <td>{{ $label }}</td>
                                            <td class="text-end tabular-nums">{{ $eventCounts[$idx] ?? 0 }}</td>
                                            <td class="text-end tabular-nums">{{ $registrationCounts[$idx] ?? 0 }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @endif
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="org-card h-100" aria-labelledby="scheduleMixTitle">
            <div class="org-card__head">
                <div>
                    <h2 class="org-card__title" id="scheduleMixTitle">Event Breakdown</h2>
                    <p class="org-card__sub">By schedule and lifecycle state</p>
                </div>
            </div>
            <div class="org-card__body">
                @if($totalEventsCount === 0)
                    <div class="org-empty">
                        <div class="org-empty__icon">
                            <i class="fas fa-chart-pie" aria-hidden="true"></i>
                        </div>
                        <h3>No events yet</h3>
                        <p class="mb-0">Post your first event to track upcoming and completed events.</p>
                    </div>
                @else
                    <div class="org-doughnut-wrap">
                        <canvas id="eventStatusChart" aria-label="Event breakdown chart"></canvas>
                        <div class="org-doughnut-center">
                            <span class="org-doughnut-center__val">{{ number_format($totalEventsCount) }}</span>
                            <span class="org-doughnut-center__lbl">{{ Str::plural('Event', $totalEventsCount) }}</span>
                        </div>
                    </div>

                    <ul class="org-breakdown">
                        @foreach([
                            ['key' => 'upcoming', 'label' => 'Upcoming', 'color' => '#2C7A6E'],
                            ['key' => 'past', 'label' => 'Past / Completed', 'color' => '#257DE0'],
                            ['key' => 'cancelled', 'label' => 'Cancelled', 'color' => '#C0563C'],
                        ] as $row)
                            @php
                                $count = (int) ($statusCounts[$row['key']] ?? 0);
                                $pct = $totalEventsCount > 0 ? (int) round(($count / $totalEventsCount) * 100) : 0;
                            @endphp
                            <li>
                                <span>
                                    <span class="org-breakdown__dot" style="background: {{ $row['color'] }};" aria-hidden="true"></span>
                                    {{ $row['label'] }}
                                </span>
                                <span class="fw-bold tabular-nums" style="color: var(--org-ink);">
                                    {{ $count }} <span class="fw-normal text-muted">({{ $pct }}%)</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</div>

{{-- Recent Events Performance Table --}}
<section class="org-card" aria-labelledby="recentPerfTitle">
    <div class="org-card__head">
        <div>
            <h2 class="org-card__title" id="recentPerfTitle">Recent Events Performance</h2>
            <p class="org-card__sub">Volunteer fill rate and downloadable participation reports</p>
        </div>
        <a href="{{ route('organization.events') }}" class="org-btn org-btn--secondary org-btn--sm">All events</a>
    </div>

    @if($recentEvents->isEmpty())
        <div class="org-empty">
            <div class="org-empty__icon">
                <i class="far fa-calendar" aria-hidden="true"></i>
            </div>
            <h3>No events found</h3>
            <p>Once you publish volunteer events, their fill rates and participation reports will list here.</p>
            <a href="{{ route('organization.events.create') }}" class="org-btn org-btn--primary org-btn--sm org-btn--icon">
                <i class="fas fa-plus" aria-hidden="true"></i>
                <span>Post Event</span>
            </a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table org-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th class="d-none d-md-table-cell">Date</th>
                        <th class="d-none d-sm-table-cell">Volunteers</th>
                        <th class="d-none d-md-table-cell">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentEvents as $event)
                        @php
                            $thumbUrl = optional($event->primaryImage)->image_url ?? optional($event->images->first())->image_url;
                            $maxVol = (int) $event->max_volunteers;
                            $regCount = (int) $event->registered_count;
                            $pct = $maxVol > 0 ? min(100, (int) round(($regCount / $maxVol) * 100)) : 0;
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    @if($thumbUrl)
                                        <img src="{{ asset($thumbUrl) }}" alt="" class="org-thumb">
                                    @else
                                        <div class="org-thumb-placeholder" aria-hidden="true">
                                            <i class="fas fa-calendar-day"></i>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('organization.events.edit', $event->event_id) }}"
                                           class="fw-bold text-decoration-none d-block text-truncate"
                                           style="color: var(--org-ink); max-width: 280px;">
                                            {{ $event->event_name }}
                                        </a>
                                        <span class="text-muted small d-md-none">
                                            {{ \Carbon\Carbon::parse($event->event_date)->format('M j, Y') }} ·
                                            <span class="tabular-nums">{{ $regCount }}/{{ $maxVol }}</span>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell text-nowrap text-muted">
                                {{ \Carbon\Carbon::parse($event->event_date)->format('M j, Y') }}
                            </td>
                            <td class="d-none d-sm-table-cell">
                                <span class="fw-semibold tabular-nums" style="color: var(--org-ink);">{{ $regCount }} / {{ $maxVol }}</span>
                                <div class="org-meter mt-1" aria-hidden="true">
                                    <div class="org-meter__fill" style="width: {{ $pct }}%;"></div>
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                @if($event->status === 'open')
                                    <span class="org-badge org-badge--success">Open</span>
                                @elseif($event->status === 'closed')
                                    <span class="org-badge org-badge--muted">Closed</span>
                                @else
                                    <span class="org-badge org-badge--danger">Cancelled</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('reports.event.participation', $event->event_id) }}"
                                   class="org-btn org-btn--secondary org-btn--sm org-btn--icon">
                                    <i class="fas fa-file-pdf" aria-hidden="true"></i>
                                    <span>Report</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<script type="application/json" id="orgAnalyticsData">@json($analyticsPayload)</script>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    var payloadEl = document.getElementById('orgAnalyticsData');
    if (!payloadEl || typeof Chart === 'undefined') return;

    var payload = JSON.parse(payloadEl.textContent || '{}');
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var animConfig = reducedMotion ? false : { duration: 400 };

    var trendCanvas = document.getElementById('activityTrendChart');
    if (trendCanvas) {
        new Chart(trendCanvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: payload.months || [],
                datasets: [
                    {
                        label: 'Events Created',
                        data: payload.eventCounts || [],
                        borderColor: '#2C7A6E',
                        backgroundColor: 'rgba(44, 122, 110, 0.1)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Volunteer Applications',
                        data: payload.registrationCounts || [],
                        borderColor: '#257DE0',
                        borderDash: [5, 5],
                        backgroundColor: 'transparent',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        tension: 0.3,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: animConfig,
                transitions: { resize: { animation: { duration: 0 } } },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1B3C53',
                        callbacks: {
                            title: function (items) {
                                var idx = items[0] ? items[0].dataIndex : 0;
                                return (payload.monthLabels && payload.monthLabels[idx]) || '';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: 2,
                        ticks: {
                            precision: 0,
                            stepSize: 1
                        },
                        grid: { color: '#EDF2F5' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    var statusCanvas = document.getElementById('eventStatusChart');
    if (statusCanvas && payload.totalEvents > 0) {
        var counts = payload.statusCounts || {};
        var values = [counts.upcoming || 0, counts.past || 0, counts.cancelled || 0];
        var nonZeroSlices = values.filter(function (v) { return v > 0; }).length;

        new Chart(statusCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Upcoming', 'Past / Completed', 'Cancelled'],
                datasets: [{
                    data: values,
                    backgroundColor: ['#2C7A6E', '#257DE0', '#C0563C'],
                    borderWidth: nonZeroSlices > 1 ? 2 : 0,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                animation: animConfig,
                transitions: { resize: { animation: { duration: 0 } } },
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: '#1B3C53' }
                }
            }
        });
    }
});
</script>
@endpush
