@extends('layouts.admin-app')

@section('title', 'System Analytics')
@section('page-title', 'System Analytics')

@php
    $ug = $chartData['userGrowth'];
    $volunteersTotal = (int) array_sum($ug['volunteers']);
    $organizationsTotal = (int) array_sum($ug['organizations']);
    $hasUserGrowth = ($volunteersTotal + $organizationsTotal) > 0;

    $es = $chartData['eventStats'];
    $eventBuckets = [
        ['key' => 'upcoming', 'label' => 'Upcoming', 'color' => '#00A88A', 'count' => (int) $es['upcoming']],
        ['key' => 'past', 'label' => 'Past', 'color' => '#9AA8AE', 'count' => (int) $es['past']],
        ['key' => 'cancelled', 'label' => 'Cancelled', 'color' => '#D0533F', 'count' => (int) $es['cancelled']],
    ];

    $apps = $chartData['registrationTrends'];
    $applicationsTotal = (int) array_sum($apps['data']);

    $topOrgs = collect($chartData['topOrganizations']);
    $maxOrgEvents = max(1, (int) $topOrgs->max('events'));

    $summaryStats = [
        ['label' => 'New volunteers', 'value' => $volunteersTotal, 'icon' => 'fa-hand-holding-heart'],
        ['label' => 'New organizations', 'value' => $organizationsTotal, 'icon' => 'fa-building'],
        ['label' => 'Applications', 'value' => $applicationsTotal, 'icon' => 'fa-clipboard-check'],
        ['label' => 'Events (all time)', 'value' => (int) $totalEvents, 'icon' => 'fa-calendar-days'],
    ];

    $growthSeries = [
        ['key' => 'volunteers', 'label' => 'Volunteers', 'color' => '#00A88A', 'dashed' => false, 'order' => 1, 'total' => $volunteersTotal, 'data' => array_map('intval', $ug['volunteers'])],
        ['key' => 'organizations', 'label' => 'Organizations', 'color' => '#257DE0', 'dashed' => true, 'order' => 0, 'total' => $organizationsTotal, 'data' => array_map('intval', $ug['organizations'])],
    ];

    $payload = [
        'userGrowth' => [
            'hasData' => $hasUserGrowth,
            'labels' => $ug['labels'],
            'short' => $ug['short'],
            'series' => array_map(fn ($s) => [
                'label' => $s['label'],
                'color' => $s['color'],
                'dashed' => $s['dashed'],
                'order' => $s['order'],
                'data' => $s['data'],
            ], $growthSeries),
        ],
        'eventStats' => [
            'hasData' => $totalEvents > 0,
            'total' => (int) $totalEvents,
            'labels' => array_column($eventBuckets, 'label'),
            'colors' => array_column($eventBuckets, 'color'),
            'data' => array_column($eventBuckets, 'count'),
        ],
        'applications' => [
            'hasData' => $applicationsTotal > 0,
            'labels' => $apps['labels'],
            'short' => $apps['short'],
            'data' => array_map('intval', $apps['data']),
        ],
    ];
@endphp

@section('content')
<div class="an">

    {{-- ============ Header: title, period, export actions ============ --}}
    <div class="an-header">
        <div>
            <h2 class="an-header__title">Platform analytics</h2>
            <p class="an-header__sub">Last 6 months · {{ $period }}</p>
        </div>
        <div class="an-header__actions">
            <div class="dropdown">
                <button class="btn btn-outline-secondary an-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-download" aria-hidden="true"></i> Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end an-menu">
                    <li><a class="dropdown-item" href="{{ route('reports.export.users') }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Users (Excel)</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.export.events') }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Events (Excel)</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.export.registrations') }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Applications (Excel)</a></li>
                </ul>
            </div>
            <a href="{{ route('reports.system.summary') }}" class="btn btn-primary an-btn">
                <i class="fas fa-file-pdf" aria-hidden="true"></i> System report
            </a>
        </div>
    </div>

    {{-- ============ Summary strip ============ --}}
    <section class="an-strip" aria-label="Analytics summary">
        @foreach($summaryStats as $stat)
            <div class="an-strip__item">
                <span class="an-strip__icon" aria-hidden="true"><i class="fas {{ $stat['icon'] }}"></i></span>
                <div class="an-strip__body">
                    <span class="an-strip__value">{{ number_format($stat['value']) }}</span>
                    <span class="an-strip__label">{{ $stat['label'] }}</span>
                </div>
            </div>
        @endforeach
    </section>

    {{-- ============ Charts & rankings ============ --}}
    <div class="row g-4">

        {{-- User growth --}}
        <div class="col-xl-8">
            <section class="card h-100 mb-0" aria-labelledby="userGrowthHeading">
                <div class="card-header">
                    <h5 class="mb-0" id="userGrowthHeading">User growth</h5>
                    <p class="an-card-sub">New volunteers and organizations · {{ $period }} (monthly)</p>
                </div>
                <div class="card-body d-flex flex-column">
                    @if($hasUserGrowth)
                        <ul class="an-legend" aria-label="User growth legend">
                            @foreach($growthSeries as $series)
                                <li>
                                    <span class="an-legend__swatch {{ $series['dashed'] ? 'an-legend__swatch--dashed' : '' }}" style="--swatch: {{ $series['color'] }}" aria-hidden="true"></span>
                                    {{ $series['label'] }}
                                    <strong>{{ number_format($series['total']) }}</strong>
                                </li>
                            @endforeach
                        </ul>
                        <div class="an-chart">
                            <canvas id="userGrowthChart" role="img"
                                    aria-label="Line chart of new volunteers ({{ $volunteersTotal }}) and organizations ({{ $organizationsTotal }}) from {{ $period }}. The same data is available in the table below."></canvas>
                        </div>
                        <details class="an-table-toggle">
                            <summary>Show data as a table</summary>
                            <div class="table-responsive mt-2">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th scope="col">Month</th>
                                            <th scope="col" class="text-end">Volunteers</th>
                                            <th scope="col" class="text-end">Organizations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($ug['labels'] as $idx => $monthLabel)
                                            <tr>
                                                <th scope="row" class="fw-normal">{{ $monthLabel }}</th>
                                                <td class="text-end an-num">{{ number_format($ug['volunteers'][$idx]) }}</td>
                                                <td class="text-end an-num">{{ number_format($ug['organizations'][$idx]) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @else
                        <div class="an-empty my-auto">
                            <span class="an-empty__icon" aria-hidden="true"><i class="fas fa-users"></i></span>
                            <h6>No new sign-ups yet</h6>
                            <p>Monthly volunteer and organization sign-ups for {{ $period }} will appear here.</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Event status --}}
        <div class="col-xl-4">
            <section class="card h-100 mb-0" aria-labelledby="eventStatusHeading">
                <div class="card-header">
                    <h5 class="mb-0" id="eventStatusHeading">Event status</h5>
                    <p class="an-card-sub">All events by schedule and status</p>
                </div>
                <div class="card-body d-flex flex-column justify-content-center">
                    @if($totalEvents > 0)
                        <div class="an-doughnut-wrap">
                            <div class="an-doughnut">
                                <canvas id="eventStatsChart" role="img"
                                        aria-label="Doughnut chart of {{ $totalEvents }} events: {{ $es['upcoming'] }} upcoming, {{ $es['past'] }} past, {{ $es['cancelled'] }} cancelled."></canvas>
                                <div class="an-doughnut__center" aria-hidden="true">
                                    <strong>{{ number_format($totalEvents) }}</strong>
                                    <span>{{ $totalEvents === 1 ? 'event' : 'events' }}</span>
                                </div>
                            </div>
                        </div>
                        <ul class="an-status-list" aria-label="Event status breakdown">
                            @foreach($eventBuckets as $bucket)
                                @php $pct = $totalEvents > 0 ? (int) round(($bucket['count'] / $totalEvents) * 100) : 0; @endphp
                                <li>
                                    <span class="an-status-list__name">
                                        <span class="an-status-list__dot" style="--swatch: {{ $bucket['color'] }}" aria-hidden="true"></span>
                                        {{ $bucket['label'] }}
                                    </span>
                                    <span class="an-status-list__meta">
                                        <strong>{{ number_format($bucket['count']) }}</strong>
                                        <span>{{ $pct }}%</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="an-empty my-auto">
                            <span class="an-empty__icon" aria-hidden="true"><i class="far fa-calendar"></i></span>
                            <h6>No events yet</h6>
                            <p>Events will be grouped into upcoming, past and cancelled once published.</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Applications --}}
        <div class="col-xl-6">
            <section class="card h-100 mb-0" aria-labelledby="applicationsHeading">
                <div class="card-header">
                    <h5 class="mb-0" id="applicationsHeading">Applications</h5>
                    <p class="an-card-sub">Volunteer event applications · {{ $period }} (monthly)</p>
                </div>
                <div class="card-body d-flex flex-column">
                    @if($applicationsTotal > 0)
                        <ul class="an-legend" aria-label="Applications legend">
                            <li>
                                <span class="an-legend__swatch" style="--swatch: #257DE0" aria-hidden="true"></span>
                                Applications
                                <strong>{{ number_format($applicationsTotal) }}</strong>
                            </li>
                        </ul>
                        <div class="an-chart an-chart--compact">
                            <canvas id="registrationTrendsChart" role="img"
                                    aria-label="Bar chart of {{ $applicationsTotal }} volunteer event applications from {{ $period }}. The same data is available in the table below."></canvas>
                        </div>
                        <details class="an-table-toggle">
                            <summary>Show data as a table</summary>
                            <div class="table-responsive mt-2">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th scope="col">Month</th>
                                            <th scope="col" class="text-end">Applications</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($apps['labels'] as $idx => $monthLabel)
                                            <tr>
                                                <th scope="row" class="fw-normal">{{ $monthLabel }}</th>
                                                <td class="text-end an-num">{{ number_format($apps['data'][$idx]) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @else
                        <div class="an-empty my-auto">
                            <span class="an-empty__icon" aria-hidden="true"><i class="fas fa-clipboard-list"></i></span>
                            <h6>No applications yet</h6>
                            <p>Volunteer applications from {{ $period }} will appear here once people sign up for events.</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Top organizations --}}
        <div class="col-xl-6">
            <section class="card h-100 mb-0" aria-labelledby="topOrgsHeading">
                <div class="card-header">
                    <h5 class="mb-0" id="topOrgsHeading">Top organizations</h5>
                    <p class="an-card-sub">Organizations ranked by total events hosted</p>
                </div>
                <div class="card-body d-flex flex-column">
                    @if($topOrgs->isNotEmpty())
                        <ol class="an-rank-list">
                            @foreach($topOrgs as $idx => $org)
                                @php $width = max(6, (int) round(($org['events'] / $maxOrgEvents) * 100)); @endphp
                                <li class="an-rank">
                                    <span class="an-rank__pos" aria-hidden="true">{{ $idx + 1 }}</span>
                                    <div class="an-rank__body">
                                        <div class="an-rank__row">
                                            <span class="an-rank__name" title="{{ $org['name'] }}">{{ $org['name'] }}</span>
                                            <span class="an-rank__count">
                                                <strong>{{ number_format($org['events']) }}</strong>
                                                {{ $org['events'] === 1 ? 'event' : 'events' }}
                                            </span>
                                        </div>
                                        <div class="an-meter" aria-hidden="true">
                                            <span class="an-meter__bar" style="width: {{ $width }}%"></span>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <div class="an-empty my-auto">
                            <span class="an-empty__icon" aria-hidden="true"><i class="fas fa-building"></i></span>
                            <h6>No hosted events yet</h6>
                            <p>Organizations will be ranked here once they publish events.</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

    </div>
</div>

<script type="application/json" id="analyticsData">@json($payload)</script>
@endsection

@push('styles')
<style>
    /* Header */
    .an-header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem 1.5rem; margin-bottom: 1.5rem; }
    .an-header__title { font-size: 1.6rem; font-weight: 800; color: var(--ad-ink); margin: 0; }
    .an-header__sub { color: var(--ad-muted); margin: .2rem 0 0; font-size: .95rem; }
    .an-header__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; }

    /* Optical alignment: 2px less padding on leading icon side */
    .an-btn { min-height: 40px; display: inline-flex; align-items: center; gap: .5rem; padding-inline-start: 14px; padding-inline-end: 16px; }
    .btn-outline-secondary.an-btn {
        --bs-btn-color: var(--ad-ink); --bs-btn-border-color: #D3DEE2; --bs-btn-bg: #fff;
        --bs-btn-hover-bg: var(--ad-bg); --bs-btn-hover-color: var(--ad-ink); --bs-btn-hover-border-color: var(--ad-ink);
        --bs-btn-active-bg: var(--ad-bg); --bs-btn-active-color: var(--ad-ink); --bs-btn-active-border-color: var(--ad-ink);
    }

    /* Export dropdown: concentric outer radius = item radius (8) + padding (6) */
    .an-menu { border-radius: 14px; border-color: var(--ad-line); box-shadow: 0 12px 32px rgba(16, 40, 56, .14); padding: 6px; min-width: 13rem; overscroll-behavior: contain; }
    .an-menu .dropdown-item { border-radius: 8px; display: flex; gap: .6rem; align-items: center; padding: .5rem .75rem; font-size: .9rem; color: var(--ad-text); transition: background-color .15s ease, color .15s ease; }
    .an-menu .dropdown-item i { width: 1rem; text-align: center; color: var(--ad-teal); }
    .an-menu .dropdown-item:focus-visible { background: var(--ad-teal-soft); color: var(--ad-ink); outline: none; }

    /* Summary strip */
    .an-strip {
        display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
        background: var(--ad-surface); border: 1px solid var(--ad-line); border-radius: var(--ad-radius); box-shadow: var(--ad-shadow);
        margin-bottom: 1.5rem; overflow: hidden;
    }
    .an-strip__item { display: flex; align-items: center; gap: .85rem; padding: 1.05rem 1.25rem; min-width: 0; }
    .an-strip__item + .an-strip__item { border-left: 1px solid var(--ad-line); }
    .an-strip__icon { flex: none; width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; background: var(--ad-teal-soft); color: var(--ad-teal); font-size: .95rem; }
    .an-strip__body { display: flex; flex-direction: column; min-width: 0; }
    .an-strip__value { font-weight: 800; font-size: 1.35rem; color: var(--ad-ink); line-height: 1.15; font-variant-numeric: tabular-nums; }
    .an-strip__label { font-size: .82rem; color: var(--ad-muted); line-height: 1.3; }

    /* Cards & legends */
    .an-card-sub { margin: .15rem 0 0; font-size: .82rem; color: var(--ad-muted); }
    .an-legend { list-style: none; display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; padding: 0; margin: 0 0 1rem; font-size: .88rem; color: var(--ad-text); }
    .an-legend li { display: inline-flex; align-items: center; gap: .5rem; }
    .an-legend strong { color: var(--ad-ink); font-variant-numeric: tabular-nums; }
    .an-legend__swatch { width: 18px; height: 3px; border-radius: 2px; background: var(--swatch); }
    .an-legend__swatch--dashed { background: repeating-linear-gradient(90deg, var(--swatch) 0 6px, transparent 6px 10px); }
    .an-num { font-variant-numeric: tabular-nums; }

    /* Charts */
    .an-chart { position: relative; width: 100%; min-width: 0; height: 280px; }
    .an-chart--compact { height: 250px; }

    /* Data table disclosure */
    .an-table-toggle { margin-top: 1rem; }
    .an-table-toggle summary { cursor: pointer; font-size: .85rem; font-weight: 600; color: var(--ad-teal); width: fit-content; }
    .an-table-toggle .table-responsive { max-height: 240px; overflow-y: auto; overscroll-behavior: contain; border: 1px solid var(--ad-line); }

    /* Doughnut + breakdown */
    .an-doughnut-wrap { display: flex; justify-content: center; margin-bottom: 1.25rem; }
    .an-doughnut { position: relative; width: 204px; height: 204px; }
    .an-doughnut__center {
        position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center;
        pointer-events: none; text-align: center;
    }
    .an-doughnut__center strong { font-size: 1.85rem; font-weight: 800; line-height: 1.1; color: var(--ad-ink); font-variant-numeric: tabular-nums; }
    .an-doughnut__center span { font-size: .78rem; color: var(--ad-muted); margin-top: .1rem; }
    .an-status-list { list-style: none; padding: 0; margin: 0; display: grid; gap: .55rem; }
    .an-status-list li { display: flex; align-items: center; justify-content: space-between; gap: .75rem; font-size: .88rem; padding-top: .55rem; border-top: 1px solid #EEF2F4; }
    .an-status-list li:first-child { padding-top: 0; border-top: 0; }
    .an-status-list__name { display: inline-flex; align-items: center; gap: .55rem; color: var(--ad-text); font-weight: 500; }
    .an-status-list__dot { width: 10px; height: 10px; border-radius: 50%; background: var(--swatch); flex: none; }
    .an-status-list__meta { display: inline-flex; align-items: baseline; gap: .5rem; font-variant-numeric: tabular-nums; }
    .an-status-list__meta strong { color: var(--ad-ink); font-weight: 700; }
    .an-status-list__meta span { min-width: 2.6rem; text-align: right; font-size: .8rem; color: var(--ad-muted); }

    /* Ranked organizations list */
    .an-rank-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 1rem; }
    .an-rank { display: grid; grid-template-columns: 1.75rem minmax(0, 1fr); gap: .75rem; align-items: center; }
    .an-rank__pos {
        width: 28px; height: 28px; border-radius: 8px; display: grid; place-items: center;
        background: var(--ad-bg); color: var(--ad-muted); font-size: .8rem; font-weight: 800; font-variant-numeric: tabular-nums;
    }
    .an-rank:first-child .an-rank__pos { background: var(--ad-teal-soft); color: var(--ad-teal); }
    .an-rank__body { min-width: 0; }
    .an-rank__row { display: flex; align-items: baseline; justify-content: space-between; gap: .75rem; margin-bottom: .4rem; }
    .an-rank__name { font-weight: 600; font-size: .92rem; color: var(--ad-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .an-rank__count { flex: none; font-size: .82rem; color: var(--ad-muted); font-variant-numeric: tabular-nums; white-space: nowrap; }
    .an-rank__count strong { color: var(--ad-ink); font-weight: 700; }
    .an-meter { height: 6px; background: #E6EEF0; border-radius: 999px; overflow: hidden; }
    .an-meter__bar { display: block; height: 100%; border-radius: inherit; background: var(--ad-teal); }

    /* Empty states */
    .an-empty { text-align: center; padding: 2.25rem 1rem; color: var(--ad-muted); }
    .an-empty__icon { width: 52px; height: 52px; border-radius: 50%; display: inline-grid; place-items: center; background: var(--ad-bg); color: var(--ad-muted); font-size: 1.2rem; margin-bottom: .75rem; }
    .an-empty h6 { font-weight: 700; color: var(--ad-ink); margin-bottom: .25rem; }
    .an-empty p { font-size: .88rem; margin: 0 auto; max-width: 24rem; }

    /* Hover rules only on hover-capable pointers */
    @media (hover: hover) {
        .an-menu .dropdown-item:hover { background: var(--ad-teal-soft); color: var(--ad-ink); }
        .an-table-toggle summary:hover { color: var(--ad-ink); }
    }

    /* Responsive */
    @media (max-width: 991.98px) {
        .an-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .an-strip__item:nth-child(3) { border-left: 0; }
        .an-strip__item:nth-child(n+3) { border-top: 1px solid var(--ad-line); }
    }
    @media (max-width: 575.98px) {
        .an-header__title { font-size: 1.35rem; }
        .an-strip__item { padding: .9rem .95rem; gap: .65rem; }
        .an-strip__icon { width: 34px; height: 34px; font-size: .85rem; }
        .an-strip__value { font-size: 1.15rem; }
        .an-chart, .an-chart--compact { height: 220px; }
    }
</style>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var dataEl = document.getElementById('analyticsData');
    if (!dataEl || !window.Chart) return;

    var data;
    try {
        data = JSON.parse(dataEl.textContent);
    } catch (e) {
        return;
    }

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var animationOpt = reduceMotion ? false : { duration: 400 };
    var noResizeAnim = { resize: { animation: { duration: 0 } } };
    var bodyFont = window.getComputedStyle(document.body).fontFamily || 'Inter, system-ui, sans-serif';
    var mutedText = '#5B6B73';

    Chart.defaults.font.family = bodyFont;
    Chart.defaults.color = mutedText;

    var sharedTooltip = {
        backgroundColor: '#1B3C53',
        titleColor: '#ffffff',
        bodyColor: '#ffffff',
        padding: 10,
        cornerRadius: 8,
        boxPadding: 4,
        usePointStyle: true
    };

    // ---------- User growth (line) ----------
    var growthCanvas = document.getElementById('userGrowthChart');
    if (growthCanvas && data.userGrowth && data.userGrowth.hasData) {
        new Chart(growthCanvas, {
            type: 'line',
            data: {
                labels: data.userGrowth.short,
                datasets: data.userGrowth.series.map(function (s) {
                    return {
                        label: s.label,
                        data: s.data,
                        borderColor: s.color,
                        backgroundColor: s.color,
                        borderWidth: 2,
                        borderDash: s.dashed ? [6, 4] : [],
                        order: s.order,
                        tension: 0.25,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointHitRadius: 12
                    };
                })
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: animationOpt,
                transitions: noResizeAnim,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, sharedTooltip, {
                        callbacks: {
                            title: function (items) {
                                return data.userGrowth.labels[items[0].dataIndex];
                            }
                        }
                    })
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { color: '#E1E8EB' },
                        ticks: { color: mutedText, maxRotation: 0, autoSkip: false }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: 4,
                        grid: { color: '#EEF2F4' },
                        border: { display: false },
                        ticks: { color: mutedText, precision: 0, maxTicksLimit: 5 }
                    }
                }
            }
        });
    }

    // ---------- Event status (doughnut) ----------
    var statusCanvas = document.getElementById('eventStatsChart');
    if (statusCanvas && data.eventStats && data.eventStats.hasData) {
        var nonZeroSlices = data.eventStats.data.filter(function (v) { return v > 0; }).length;
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: data.eventStats.labels,
                datasets: [{
                    data: data.eventStats.data,
                    backgroundColor: data.eventStats.colors,
                    borderColor: '#ffffff',
                    borderWidth: nonZeroSlices > 1 ? 2 : 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                animation: animationOpt,
                transitions: noResizeAnim,
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, sharedTooltip, {
                        callbacks: {
                            label: function (ctx) {
                                var total = data.eventStats.total || 1;
                                var val = ctx.parsed || 0;
                                var pct = Math.round((val / total) * 100);
                                return ' ' + ctx.label + ': ' + val + ' (' + pct + '%)';
                            }
                        }
                    })
                }
            }
        });
    }

    // ---------- Applications (bar) ----------
    var appsCanvas = document.getElementById('registrationTrendsChart');
    if (appsCanvas && data.applications && data.applications.hasData) {
        new Chart(appsCanvas, {
            type: 'bar',
            data: {
                labels: data.applications.short,
                datasets: [{
                    label: 'Applications',
                    data: data.applications.data,
                    backgroundColor: '#257DE0',
                    hoverBackgroundColor: '#1B66BD',
                    borderRadius: 6,
                    maxBarThickness: 36
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: animationOpt,
                transitions: noResizeAnim,
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, sharedTooltip, {
                        callbacks: {
                            title: function (items) {
                                return data.applications.labels[items[0].dataIndex];
                            }
                        }
                    })
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { color: '#E1E8EB' },
                        ticks: { color: mutedText, maxRotation: 0, autoSkip: false }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: 4,
                        grid: { color: '#EEF2F4' },
                        border: { display: false },
                        ticks: { color: mutedText, precision: 0, maxTicksLimit: 5 }
                    }
                }
            }
        });
    }
})();
</script>
@endpush
