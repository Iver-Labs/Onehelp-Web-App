@extends('layouts.admin-app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Dashboard')

@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $rangeLabel = "last {$range} days";

    // Change vs. the previous period of the same length
    $delta = function (int $current, int $previous) {
        if ($current === $previous) {
            return ['tone' => 'flat', 'icon' => 'fa-minus', 'label' => 'No change'];
        }
        if ($previous === 0) {
            return ['tone' => 'up', 'icon' => 'fa-arrow-trend-up', 'label' => '+' . $current . ' new'];
        }
        $pct = (int) round(($current - $previous) / $previous * 100);
        return $current > $previous
            ? ['tone' => 'up', 'icon' => 'fa-arrow-trend-up', 'label' => '+' . $pct . '%']
            : ['tone' => 'down', 'icon' => 'fa-arrow-trend-down', 'label' => $pct . '%'];
    };

    $kpiCards = [
        ['key' => 'users', 'label' => 'Total users', 'icon' => 'fa-users', 'noun' => 'new', 'url' => route('admin.users')],
        ['key' => 'organizations', 'label' => 'Organizations', 'icon' => 'fa-building', 'noun' => 'new', 'url' => route('admin.organizations')],
        ['key' => 'activeEvents', 'label' => 'Active events', 'icon' => 'fa-calendar-check', 'noun' => 'created', 'url' => route('admin.events')],
        ['key' => 'registrations', 'label' => 'Applications', 'icon' => 'fa-clipboard-check', 'noun' => 'new', 'url' => route('admin.events')],
    ];

    $secondary = [
        ['label' => 'Volunteers', 'value' => $stats['totalVolunteers'], 'icon' => 'fa-hand-holding-heart'],
        ['label' => 'Total events', 'value' => $stats['totalEvents'], 'icon' => 'fa-calendar-days'],
        ['label' => 'Completed events', 'value' => $stats['completedEvents'], 'icon' => 'fa-flag-checkered'],
        ['label' => 'Pending verifications', 'value' => $stats['pendingVerifications'], 'icon' => 'fa-hourglass-half',
         'url' => route('admin.verifications'), 'alert' => $stats['pendingVerifications'] > 0],
        ['label' => 'Pending applications', 'value' => $stats['pendingRegistrations'], 'icon' => 'fa-inbox'],
        ['label' => 'Approved applications', 'value' => $stats['approvedRegistrations'], 'icon' => 'fa-user-check'],
    ];

    // Chart series: fixed order and colors (validated for color-vision deficiency)
    $seriesMeta = [
        'users' => ['label' => 'New users', 'color' => '#00A88A'],
        'events' => ['label' => 'New events', 'color' => '#E08A1E'],
        'registrations' => ['label' => 'Applications', 'color' => '#257DE0'],
    ];

    $growthData = [
        'labels' => $trend['labels'],
        'tooltips' => $trend['tooltips'],
        'series' => collect($seriesMeta)->map(fn ($m, $k) => $m + ['data' => $trend['series'][$k]])->values()->all(),
        'points' => $range <= 7,
    ];

    $activityTypes = [
        'all' => 'All',
        'people' => 'People',
        'events' => 'Events',
        'registrations' => 'Applications',
        'verifications' => 'Verifications',
    ];
    $activityGroups = $activities->groupBy(fn ($a) => $a['at']->toDateString());
@endphp

@section('content')
<div class="dash">

    {{-- ============ Header: greeting, range, reports ============ --}}
    <div class="dash-header">
        <div>
            <h2 class="dash-header__title">{{ $greeting }}</h2>
            <p class="dash-header__sub">Here’s what’s happening on OneHelp · {{ now()->format('l, F j') }}</p>
        </div>
        <div class="dash-header__actions">
            <nav class="dash-range" aria-label="Date range">
                @foreach([7, 30, 90] as $r)
                    <a href="{{ route('admin.dashboard', ['range' => $r]) }}"
                       class="{{ $range === $r ? 'is-active' : '' }}"
                       @if($range === $r) aria-current="true" @endif>{{ $r }} days</a>
                @endforeach
            </nav>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dash-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-download" aria-hidden="true"></i> Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end dash-menu">
                    <li><a class="dropdown-item" href="{{ route('reports.export.users') }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Users (Excel)</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.export.events') }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Events (Excel)</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.export.registrations') }}"><i class="fas fa-file-excel" aria-hidden="true"></i> Applications (Excel)</a></li>
                </ul>
            </div>
            <a href="{{ route('reports.system.summary') }}" class="btn btn-primary dash-btn">
                <i class="fas fa-file-pdf" aria-hidden="true"></i> System report
            </a>
        </div>
    </div>

    {{-- ============ Headline KPIs ============ --}}
    <section class="dash-kpis" aria-label="Key numbers">
        @foreach($kpiCards as $card)
            @php
                $k = $kpis[$card['key']];
                $d = $delta($k['current'], $k['previous']);
            @endphp
            <a class="dash-kpi" href="{{ $card['url'] }}">
                <div class="dash-kpi__top">
                    <span class="dash-kpi__label">{{ $card['label'] }}</span>
                    <span class="dash-kpi__icon" aria-hidden="true"><i class="fas {{ $card['icon'] }}"></i></span>
                </div>
                <div class="dash-kpi__value-row">
                    <span class="dash-kpi__value">{{ number_format($k['total']) }}</span>
                    <span class="dash-trend dash-trend--{{ $d['tone'] }}">
                        <i class="fas {{ $d['icon'] }}" aria-hidden="true"></i> {{ $d['label'] }}
                    </span>
                </div>
                <div class="dash-kpi__note">
                    <strong>{{ $k['current'] }}</strong> {{ $card['noun'] }} in {{ $rangeLabel }}
                    <span class="dash-kpi__prev">· {{ $k['previous'] }} the {{ $range }} days before</span>
                </div>
            </a>
        @endforeach
    </section>

    {{-- ============ Secondary stats ============ --}}
    <section class="dash-strip" aria-label="More numbers">
        @foreach($secondary as $item)
            @php $tag = !empty($item['url']) ? 'a' : 'div'; @endphp
            <{{ $tag }} class="dash-strip__item {{ !empty($item['alert']) ? 'is-alert' : '' }}" @if(!empty($item['url'])) href="{{ $item['url'] }}" @endif>
                <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                <span class="dash-strip__value">{{ number_format($item['value']) }}</span>
                <span class="dash-strip__label">{{ $item['label'] }}</span>
            </{{ $tag }}>
        @endforeach
    </section>

    <div class="row g-4">
        {{-- ============ Needs attention ============ --}}
        <div class="col-xl-4">
            <section class="card h-100 mb-0" aria-labelledby="attentionHeading">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0" id="attentionHeading">Needs attention</h5>
                    @if(count($attention))
                        <span class="dash-count">{{ count($attention) }}</span>
                    @endif
                </div>
                <div class="card-body">
                    @forelse($attention as $item)
                        <div class="dash-attn dash-attn--{{ $item['tone'] }}">
                            <span class="dash-attn__icon" aria-hidden="true"><i class="fas {{ $item['icon'] }}"></i></span>
                            <div class="dash-attn__body">
                                <div class="dash-attn__title">{{ $item['title'] }}</div>
                                <div class="dash-attn__detail">{{ $item['detail'] }}</div>
                            </div>
                            <a href="{{ $item['url'] }}" class="btn btn-sm btn-outline-secondary dash-attn__action">{{ $item['action'] }}</a>
                        </div>
                    @empty
                        <div class="dash-empty">
                            <span class="dash-empty__icon dash-empty__icon--good" aria-hidden="true"><i class="fas fa-check"></i></span>
                            <h6>You’re all caught up</h6>
                            <p>No verifications, low-sign-up events or pending applications right now.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- ============ Trend chart ============ --}}
        <div class="col-xl-8">
            <section class="card h-100 mb-0" aria-labelledby="growthHeading">
                <div class="card-header">
                    <h5 class="mb-0" id="growthHeading">Growth</h5>
                    <p class="dash-card-sub">New users, events and applications · {{ $rangeLabel }} ({{ $trend['weekly'] ? 'weekly' : 'daily' }})</p>
                </div>
                <div class="card-body">
                    <ul class="dash-legend" aria-label="Chart legend">
                        @foreach($seriesMeta as $key => $meta)
                            <li>
                                <span class="dash-legend__swatch" style="--swatch: {{ $meta['color'] }}" aria-hidden="true"></span>
                                {{ $meta['label'] }}
                                <strong>{{ array_sum($trend['series'][$key]) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                    <div class="dash-chart">
                        <canvas id="growthChart" role="img"
                                aria-label="Line chart of new users, events and applications over the {{ $rangeLabel }}. The same data is available in the table below."></canvas>
                    </div>
                    <details class="dash-table-toggle">
                        <summary>Show data as a table</summary>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th scope="col">{{ $trend['weekly'] ? 'Week' : 'Day' }}</th>
                                        @foreach($seriesMeta as $meta)<th scope="col" class="text-end">{{ $meta['label'] }}</th>@endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(array_reverse($trend['rows']) as $row)
                                        <tr>
                                            <th scope="row" class="fw-normal">{{ $row['label'] }}</th>
                                            @foreach(array_keys($seriesMeta) as $key)<td class="text-end">{{ $row[$key] }}</td>@endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            </section>
        </div>

        {{-- ============ Upcoming events ============ --}}
        <div class="col-xl-7">
            <section class="card mb-0" aria-labelledby="upcomingHeading">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0" id="upcomingHeading">Upcoming events</h5>
                    <a href="{{ route('admin.events') }}" class="dash-link">View all <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                @if($upcomingEvents->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover dash-upcoming">
                            <thead>
                                <tr>
                                    <th scope="col">Event</th>
                                    <th scope="col" class="d-none d-sm-table-cell">Date</th>
                                    <th scope="col">Sign-ups</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($upcomingEvents as $event)
                                    @php
                                        $day = \Carbon\Carbon::parse($event->event_date)->startOfDay();
                                        $days = (int) now()->startOfDay()->diffInDays($day, false);
                                        $max = (int) $event->max_volunteers;
                                        $reg = (int) $event->registered_count;
                                        $pct = $max > 0 ? min(100, (int) round($reg / $max * 100)) : 0;
                                        $fillTone = $max > 0 && $reg >= $max ? 'full' : ($days <= 14 && $max > 0 && $reg * 4 < $max ? 'low' : 'ok');
                                    @endphp
                                    <tr>
                                        <td>
                                            <a class="dash-event" href="{{ route('events.show', $event->event_id) }}">{{ $event->event_name }}</a>
                                            <div class="dash-sub">{{ $event->organization->org_name ?? 'Community Partner' }}</div>
                                            <div class="dash-sub d-sm-none">{{ $day->format('M j') }} · {{ $days <= 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : "In {$days} days") }}</div>
                                        </td>
                                        <td class="text-nowrap d-none d-sm-table-cell">
                                            {{ $day->format('M j') }}
                                            <div class="dash-sub">{{ $days <= 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : "In {$days} days") }}</div>
                                        </td>
                                        <td class="dash-fill-cell">
                                            <div class="dash-fill" role="progressbar" aria-label="Sign-ups for {{ $event->event_name }}"
                                                 aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ $reg }}">
                                                <span class="dash-fill__bar dash-fill__bar--{{ $fillTone }}" style="width: {{ $pct }}%"></span>
                                            </div>
                                            <div class="dash-sub">
                                                {{ $reg }} / {{ $max }}
                                                @if($fillTone === 'low')<span class="dash-flag dash-flag--warning"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i> Low</span>@endif
                                                @if($fillTone === 'full')<span class="dash-flag dash-flag--good"><i class="fas fa-check" aria-hidden="true"></i> Full</span>@endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="card-body">
                        <div class="dash-empty">
                            <span class="dash-empty__icon" aria-hidden="true"><i class="far fa-calendar"></i></span>
                            <h6>No upcoming events</h6>
                            <p>Open events will appear here once organizations publish them.</p>
                        </div>
                    </div>
                @endif
            </section>
        </div>

        {{-- ============ Activity feed ============ --}}
        <div class="col-xl-5">
            <section class="card mb-0" aria-labelledby="activityHeading">
                <div class="card-header">
                    <h5 class="mb-2" id="activityHeading">Recent activity</h5>
                    <div class="dash-filter" role="group" aria-label="Filter activity">
                        @foreach($activityTypes as $type => $label)
                            <button type="button" class="dash-filter__btn" data-activity-filter="{{ $type }}" aria-pressed="{{ $type === 'all' ? 'true' : 'false' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="card-body dash-feed">
                    @forelse($activityGroups as $date => $items)
                        @php $d = \Carbon\Carbon::parse($date); @endphp
                        <div class="dash-feed__group" data-activity-group>
                            <h6 class="dash-feed__day">{{ $d->isToday() ? 'Today' : ($d->isYesterday() ? 'Yesterday' : $d->format('l, M j')) }}</h6>
                            <ul class="dash-feed__list">
                                @foreach($items as $a)
                                    <li class="dash-feed__item" data-activity-type="{{ $a['type'] }}">
                                        <span class="dash-feed__icon dash-feed__icon--{{ $a['type'] }}" aria-hidden="true"><i class="fas {{ $a['icon'] }}"></i></span>
                                        <div class="dash-feed__body">
                                            <div class="dash-feed__text">
                                                @if($a['url'])
                                                    <a href="{{ $a['url'] }}"><strong>{{ $a['subject'] }}</strong></a>
                                                @else
                                                    <strong>{{ $a['subject'] }}</strong>
                                                @endif
                                                {{ $a['text'] }}
                                            </div>
                                            <div class="dash-sub">{{ $a['meta'] }}</div>
                                        </div>
                                        <time class="dash-feed__time" datetime="{{ $a['at']->toIso8601String() }}" title="{{ $a['at']->format('M j, Y g:i A') }}">
                                            {{ $a['at']->diffForHumans(['short' => true, 'parts' => 1]) }}
                                        </time>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @empty
                        <div class="dash-empty">
                            <span class="dash-empty__icon" aria-hidden="true"><i class="fas fa-inbox"></i></span>
                            <h6>No activity yet</h6>
                            <p>Sign-ups, new events and applications will show up here.</p>
                        </div>
                    @endforelse
                    <div class="dash-empty dash-empty--filtered" hidden>
                        <p class="mb-0">No recent activity of this type.</p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<script type="application/json" id="growthData">@json($growthData)</script>
@endsection

@push('styles')
<style>
    .dash { --good-bg: #DDF3EC; --good-fg: #1C6152; --warn-bg: #FFF1D6; --warn-fg: #8A5A00; --bad-bg: #FBE1DD; --bad-fg: #9A3324; --info-bg: #E3EEF9; --info-fg: #1F5F99; }

    /* Header */
    .dash-header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem 1.5rem; margin-bottom: 1.5rem; }
    .dash-header__title { font-size: 1.6rem; font-weight: 800; color: var(--ad-ink); margin: 0; }
    .dash-header__sub { color: var(--ad-muted); margin: .2rem 0 0; }
    .dash-header__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; }
    .dash-btn { min-height: 40px; display: inline-flex; align-items: center; gap: .45rem; }
    .btn-outline-secondary.dash-btn { --bs-btn-color: var(--ad-ink); --bs-btn-border-color: #D3DEE2; --bs-btn-bg: #fff; --bs-btn-hover-bg: var(--ad-bg); --bs-btn-hover-color: var(--ad-ink); --bs-btn-hover-border-color: var(--ad-ink); --bs-btn-active-bg: var(--ad-bg); --bs-btn-active-color: var(--ad-ink); }
    .dash-menu { border-radius: 12px; border-color: var(--ad-line); box-shadow: 0 12px 32px rgba(16,40,56,.14); padding: .4rem; }
    .dash-menu .dropdown-item { border-radius: 8px; display: flex; gap: .6rem; align-items: center; padding: .5rem .75rem; }
    .dash-menu .dropdown-item i { color: var(--ad-teal); }
    .dash-menu .dropdown-item:hover { background: var(--ad-teal-soft); }

    .dash-range { display: inline-flex; padding: 3px; background: #fff; border: 1px solid #D3DEE2; border-radius: 10px; }
    .dash-range a { padding: .4rem .8rem; border-radius: 7px; font-size: .85rem; font-weight: 600; color: var(--ad-muted); text-decoration: none; white-space: nowrap; }
    .dash-range a:hover { color: var(--ad-ink); background: var(--ad-bg); }
    .dash-range a.is-active { background: var(--ad-ink); color: #fff; }

    /* KPI cards */
    .dash-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem; }
    .dash-kpi {
        display: flex; flex-direction: column;
        background: #fff; border: 1px solid var(--ad-line); border-radius: var(--ad-radius);
        padding: 1.25rem 1.35rem; box-shadow: var(--ad-shadow);
        color: var(--ad-text); text-decoration: none;
        transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .dash-kpi:hover { color: var(--ad-text); border-color: #C5D6DB; box-shadow: 0 10px 24px rgba(16,40,56,.08); transform: translateY(-2px); }
    .dash-kpi__top { display: flex; align-items: center; justify-content: space-between; }
    .dash-kpi__label { font-size: .78rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--ad-muted); }
    .dash-kpi__icon { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; background: var(--ad-teal-soft); color: var(--ad-teal); }
    .dash-kpi__value-row { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .75rem; margin: .6rem 0 .6rem; }
    .dash-kpi__value { font-size: 2.4rem; font-weight: 800; line-height: 1.1; color: var(--ad-ink); font-variant-numeric: tabular-nums; }
    .dash-kpi__note { margin-top: auto; font-size: .8rem; color: var(--ad-muted); line-height: 1.4; }
    .dash-kpi__note strong { color: var(--ad-text); }
    .dash-trend { display: inline-flex; align-items: center; gap: .3rem; padding: .15rem .5rem; border-radius: 999px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
    .dash-trend--up { background: var(--good-bg); color: var(--good-fg); }
    .dash-trend--down { background: var(--bad-bg); color: var(--bad-fg); }
    .dash-trend--flat { background: #EDF1F3; color: #4A5A62; }

    /* Secondary strip */
    .dash-strip {
        display: grid; grid-template-columns: repeat(6, minmax(0, 1fr));
        background: #fff; border: 1px solid var(--ad-line); border-radius: var(--ad-radius); box-shadow: var(--ad-shadow);
        margin-bottom: 1.5rem; overflow: hidden;
    }
    .dash-strip__item { display: grid; grid-template-columns: auto 1fr; grid-template-rows: auto auto; column-gap: .6rem; align-items: center; padding: .9rem 1.1rem; color: var(--ad-text); text-decoration: none; }
    .dash-strip__item + .dash-strip__item { border-left: 1px solid var(--ad-line); }
    .dash-strip__item i { grid-row: span 2; color: var(--ad-muted); width: 1.1rem; text-align: center; }
    .dash-strip__value { font-weight: 800; font-size: 1.15rem; color: var(--ad-ink); line-height: 1.2; font-variant-numeric: tabular-nums; }
    .dash-strip__label { font-size: .78rem; color: var(--ad-muted); line-height: 1.25; }
    a.dash-strip__item:hover { background: var(--ad-bg); color: var(--ad-text); }
    .dash-strip__item.is-alert { background: var(--warn-bg); }
    .dash-strip__item.is-alert i, .dash-strip__item.is-alert .dash-strip__value { color: var(--warn-fg); }

    /* Cards */
    .dash-card-sub { margin: .15rem 0 0; font-size: .82rem; color: var(--ad-muted); }
    .dash-count { min-width: 1.6rem; padding: .1rem .5rem; border-radius: 999px; background: var(--warn-bg); color: var(--warn-fg); font-size: .78rem; font-weight: 800; text-align: center; }
    .dash-link { font-size: .85rem; font-weight: 600; text-decoration: none; }
    .dash-link:hover { text-decoration: underline; }
    .dash-sub { font-size: .8rem; color: var(--ad-muted); }

    /* Needs attention */
    .dash-attn { display: grid; grid-template-columns: auto 1fr; gap: .35rem .85rem; align-items: start; padding: .9rem; border-radius: 12px; border: 1px solid var(--ad-line); }
    .dash-attn + .dash-attn { margin-top: .65rem; }
    .dash-attn__icon { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; }
    .dash-attn--warning .dash-attn__icon { background: var(--warn-bg); color: var(--warn-fg); }
    .dash-attn--serious .dash-attn__icon { background: var(--bad-bg); color: var(--bad-fg); }
    .dash-attn--info .dash-attn__icon { background: var(--info-bg); color: var(--info-fg); }
    .dash-attn--serious { border-color: #F2C7C0; }
    .dash-attn__title { font-weight: 700; font-size: .92rem; color: var(--ad-ink); line-height: 1.3; }
    .dash-attn__detail { font-size: .8rem; color: var(--ad-muted); margin-top: .15rem; }
    .dash-attn__action { grid-column: 2; justify-self: start; margin-top: .4rem; white-space: nowrap; --bs-btn-color: var(--ad-ink); --bs-btn-border-color: #D3DEE2; --bs-btn-hover-bg: var(--ad-ink); --bs-btn-hover-border-color: var(--ad-ink); --bs-btn-hover-color: #fff; }

    /* Empty states */
    .dash-empty { text-align: center; padding: 1.75rem 1rem; color: var(--ad-muted); }
    .dash-empty__icon { width: 52px; height: 52px; border-radius: 50%; display: inline-grid; place-items: center; background: var(--ad-bg); color: var(--ad-muted); font-size: 1.2rem; margin-bottom: .75rem; }
    .dash-empty__icon--good { background: var(--good-bg); color: var(--good-fg); }
    .dash-empty h6 { font-weight: 700; color: var(--ad-ink); margin-bottom: .25rem; }
    .dash-empty p { font-size: .88rem; margin: 0; }

    /* Chart */
    .dash-legend { list-style: none; display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; padding: 0; margin: 0 0 1rem; font-size: .88rem; color: var(--ad-text); }
    .dash-legend li { display: inline-flex; align-items: center; gap: .5rem; }
    .dash-legend strong { color: var(--ad-ink); font-variant-numeric: tabular-nums; }
    .dash-legend__swatch { width: 18px; height: 3px; border-radius: 2px; background: var(--swatch); }
    .dash-chart { position: relative; height: 280px; }
    .dash-table-toggle { margin-top: 1rem; }
    .dash-table-toggle summary { cursor: pointer; font-size: .85rem; font-weight: 600; color: var(--ad-teal); width: fit-content; }
    .dash-table-toggle .table-responsive { max-height: 260px; overflow-y: auto; border: 1px solid var(--ad-line); }

    /* Upcoming events */
    .dash-upcoming td { padding-top: .7rem; padding-bottom: .7rem; }
    .dash-event { font-weight: 700; color: var(--ad-ink); text-decoration: none; }
    .dash-event:hover { color: var(--ad-teal); text-decoration: underline; }
    .dash-fill-cell { min-width: 150px; }
    .dash-fill { height: 6px; background: #E6EEF0; border-radius: 999px; overflow: hidden; margin-bottom: .3rem; }
    .dash-fill__bar { display: block; height: 100%; min-width: 3px; border-radius: inherit; background: var(--ad-teal); }
    .dash-fill__bar--low { background: #D99A1B; }
    .dash-fill__bar--full { background: #1C6152; }
    .dash-flag { display: inline-flex; align-items: center; gap: .25rem; margin-left: .4rem; padding: 0 .4rem; border-radius: 999px; font-size: .7rem; font-weight: 700; }
    .dash-flag--warning { background: var(--warn-bg); color: var(--warn-fg); }
    .dash-flag--good { background: var(--good-bg); color: var(--good-fg); }

    /* Activity feed */
    .dash-filter { display: flex; flex-wrap: wrap; gap: .35rem; }
    .dash-filter__btn { border: 1px solid #D3DEE2; background: #fff; color: var(--ad-muted); border-radius: 999px; padding: .2rem .7rem; font-size: .78rem; font-weight: 600; }
    .dash-filter__btn:hover { color: var(--ad-ink); border-color: var(--ad-ink); }
    .dash-filter__btn[aria-pressed="true"] { background: var(--ad-ink); border-color: var(--ad-ink); color: #fff; }
    .dash-feed { max-height: 460px; overflow-y: auto; padding-top: .75rem; }
    .dash-feed__day { font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--ad-muted); margin: .5rem 0 .4rem; }
    .dash-feed__list { list-style: none; padding: 0; margin: 0 0 .5rem; }
    .dash-feed__item { display: grid; grid-template-columns: auto 1fr auto; gap: .75rem; align-items: start; padding: .6rem 0; }
    .dash-feed__item + .dash-feed__item { border-top: 1px solid #EEF2F4; }
    .dash-feed__icon { width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; font-size: .8rem; }
    .dash-feed__icon--people { background: var(--ad-teal-soft); color: var(--ad-teal); }
    .dash-feed__icon--events { background: var(--warn-bg); color: var(--warn-fg); }
    .dash-feed__icon--registrations { background: var(--info-bg); color: var(--info-fg); }
    .dash-feed__icon--verifications { background: #EEE8FB; color: #5B3FC4; }
    .dash-feed__text { font-size: .9rem; line-height: 1.4; }
    .dash-feed__text a { color: var(--ad-ink); text-decoration: none; }
    .dash-feed__text a:hover { text-decoration: underline; }
    .dash-feed__body { min-width: 0; }
    .dash-feed__body .dash-sub { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dash-feed__time { font-size: .75rem; color: var(--ad-muted); white-space: nowrap; padding-top: .1rem; }

    /* Responsive */
    @media (max-width: 1399.98px) {
        .dash-strip { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .dash-strip__item:nth-child(4) { border-left: 0; }
        .dash-strip__item:nth-child(n+4) { border-top: 1px solid var(--ad-line); }
    }
    @media (max-width: 1199.98px) {
        .dash-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .dash-header__title { font-size: 1.35rem; }
        .dash-kpis { grid-template-columns: 1fr 1fr; gap: .75rem; }
        .dash-kpi { padding: 1rem; }
        .dash-kpi__value { font-size: 1.8rem; }
        .dash-kpi__prev { display: none; }
        .dash-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-strip__item:nth-child(odd) { border-left: 0; }
        .dash-strip__item:nth-child(4) { border-left: 1px solid var(--ad-line); }
        .dash-strip__item:nth-child(n+3) { border-top: 1px solid var(--ad-line); }
        .dash-chart { height: 220px; }
        .dash-fill-cell { min-width: 110px; width: 40%; }
    }
</style>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    // ---------- Growth chart ----------
    var dataEl = document.getElementById('growthData');
    var canvas = document.getElementById('growthChart');
    if (dataEl && canvas && window.Chart) {
        var data = JSON.parse(dataEl.textContent);
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var text = '#5B6B73';

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: data.series.map(function (s) {
                    return {
                        label: s.label,
                        data: s.data,
                        borderColor: s.color,
                        backgroundColor: s.color,
                        borderWidth: 2,
                        tension: 0.25,
                        pointRadius: data.points ? 4 : 0,
                        pointHoverRadius: 5,
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointHitRadius: 12
                    };
                })
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: reduceMotion ? false : { duration: 400 },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false }, // HTML legend above the chart
                    tooltip: {
                        backgroundColor: '#1B3C53',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 10,
                        cornerRadius: 8,
                        boxPadding: 4,
                        usePointStyle: true,
                        callbacks: {
                            title: function (items) { return data.tooltips[items[0].dataIndex]; }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { color: '#E1E8EB' },
                        ticks: { color: text, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: 4,
                        grid: { color: '#EEF2F4' },
                        border: { display: false },
                        ticks: { color: text, precision: 0, maxTicksLimit: 5 }
                    }
                }
            }
        });
    }

    // ---------- Activity filter ----------
    var buttons = document.querySelectorAll('[data-activity-filter]');
    var items = document.querySelectorAll('[data-activity-type]');
    var groups = document.querySelectorAll('[data-activity-group]');
    var emptyFiltered = document.querySelector('.dash-empty--filtered');
    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var type = btn.getAttribute('data-activity-filter');
            buttons.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
            items.forEach(function (item) {
                item.hidden = type !== 'all' && item.getAttribute('data-activity-type') !== type;
            });
            var anyVisible = false;
            groups.forEach(function (group) {
                var visible = group.querySelectorAll('[data-activity-type]:not([hidden])').length > 0;
                group.hidden = !visible;
                anyVisible = anyVisible || visible;
            });
            if (emptyFiltered) emptyFiltered.hidden = anyVisible || items.length === 0;
        });
    });
})();
</script>
@endpush
