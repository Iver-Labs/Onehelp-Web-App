@extends('layouts.volunteer-app')

@section('title', 'Volunteer Dashboard - OneHelp')
@section('page-title', 'Dashboard')

@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

    $statCards = [
        ['label' => 'Upcoming', 'value' => $stats['upcoming'], 'icon' => 'fa-calendar-check'],
        ['label' => 'Pending review', 'value' => $stats['pending'], 'icon' => 'fa-hourglass-half'],
        ['label' => 'Completed', 'value' => $stats['completed'], 'icon' => 'fa-flag-checkered'],
        ['label' => 'Hours contributed', 'value' => $stats['hours'], 'icon' => 'fa-clock'],
    ];

    $scheduleItems = $upcomingRegistrations->isNotEmpty() ? $upcomingRegistrations : $pendingRegistrations;
    $scheduleIsPendingOnly = $upcomingRegistrations->isEmpty() && $pendingRegistrations->isNotEmpty();

    $appFilterTabs = [
        'all' => 'All',
        'upcoming' => 'Upcoming',
        'pending' => 'Pending',
        'completed' => 'Completed',
        'other' => 'Other',
    ];
@endphp

@section('content')
<div class="vd">
    {{-- ============ Header: greeting & actions ============ --}}
    <div class="vd-header">
        <div>
            <h2 class="vd-header__title">{{ $greeting }}, {{ $volunteer->first_name ?? 'Volunteer' }}</h2>
            <p class="vd-header__sub">Track your volunteer schedule, applications and impact.</p>
        </div>
        <div class="vd-header__actions">
            <a href="{{ route('reports.volunteer.activity', $volunteer->volunteer_id) }}" class="btn btn-outline-secondary vol-btn vol-btn--icon">
                <i class="fas fa-file-pdf" aria-hidden="true"></i> Activity report
            </a>
            <a href="{{ route('volunteer.events') }}" class="btn btn-primary vol-btn vol-btn--icon">
                <i class="fas fa-compass" aria-hidden="true"></i> Browse events
            </a>
        </div>
    </div>

    {{-- ============ Summary strip ============ --}}
    <section class="vd-strip" aria-label="Volunteer summary">
        @foreach($statCards as $item)
            <div class="vd-strip__item">
                <span class="vd-strip__icon" aria-hidden="true"><i class="fas {{ $item['icon'] }}"></i></span>
                <div class="vd-strip__body">
                    <span class="vd-strip__value">{{ number_format($item['value']) }}</span>
                    <span class="vd-strip__label">{{ $item['label'] }}</span>
                </div>
            </div>
        @endforeach
    </section>

    {{-- ============ Profile completion nudge (only when incomplete) ============ --}}
    @if($profileChecklist['percent'] < 100)
        <section class="vd-nudge" aria-label="Profile completion">
            <div class="vd-nudge__copy">
                <div class="vd-nudge__head">
                    <strong>Complete your profile ({{ $profileChecklist['percent'] }}%)</strong>
                    <span class="vd-muted">Add {{ implode(', ', array_slice($profileChecklist['missing'], 0, 3)) }}@if(count($profileChecklist['missing']) > 3) &amp; more @endif so organizers can match you faster.</span>
                </div>
                <div class="vd-meter" role="progressbar" aria-label="Profile completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $profileChecklist['percent'] }}">
                    <span class="vd-meter__bar" style="width: {{ $profileChecklist['percent'] }}%"></span>
                </div>
            </div>
            <a href="{{ route('volunteer.profile') }}" class="btn btn-outline-secondary vol-btn flex-shrink-0">Update profile</a>
        </section>
    @endif

    {{-- ============ Primary 2-col: Schedule + Recommended ============ --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <section class="card h-100 mb-0" aria-labelledby="scheduleHeading">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <h2 id="scheduleHeading">
                            {{ $scheduleIsPendingOnly ? 'Awaiting approval' : 'Upcoming schedule' }}
                        </h2>
                        <p class="vd-card-sub">
                            @if($scheduleIsPendingOnly)
                                Organizers are reviewing your recent applications
                            @else
                                Approved events on your calendar
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('volunteer.events') }}" class="vd-link">Find events <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="card-body">
                    @forelse($scheduleItems->take(4) as $reg)
                        @php
                            $ev = $reg->event;
                            $day = \Carbon\Carbon::parse($ev->event_date)->startOfDay();
                            $start = $ev->start_time ? \Carbon\Carbon::parse($ev->start_time)->format('g:i A') : null;
                            $orgUserId = $ev->organization?->user_id;
                        @endphp
                        <article class="vd-sched">
                            <div class="vd-date-tile" aria-hidden="true">
                                <span>{{ $day->format('M') }}</span>
                                <strong>{{ $day->format('j') }}</strong>
                            </div>
                            <div class="vd-sched__body">
                                <a href="{{ route('events.show', $ev->event_id) }}" class="vd-sched__title">{{ $ev->event_name }}</a>
                                <div class="vd-sched__meta">
                                    <span>{{ $ev->organization->org_name ?? 'Community Partner' }}</span>
                                    @if($start)<span>· {{ $start }}</span>@endif
                                    @if($ev->location)<span>· {{ $ev->location }}</span>@endif
                                </div>
                                <div class="vd-sched__actions">
                                    @if($reg->status === 'approved')
                                        <span class="vd-pill vd-pill--upcoming"><i class="fas fa-circle-check" aria-hidden="true"></i> Confirmed</span>
                                        <a href="{{ route('events.calendar', $ev->event_id) }}" class="vd-action-link"><i class="far fa-calendar-plus" aria-hidden="true"></i> Add to calendar</a>
                                    @else
                                        <span class="vd-pill vd-pill--pending"><i class="fas fa-hourglass-half" aria-hidden="true"></i> Pending review</span>
                                    @endif
                                    @if($orgUserId)
                                        <a href="{{ route('volunteer.messages', ['user_id' => $orgUserId]) }}" class="vd-action-link"><i class="far fa-envelope" aria-hidden="true"></i> Message organizer</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="vol-empty">
                            <span class="vol-empty__icon" aria-hidden="true"><i class="far fa-calendar"></i></span>
                            <h6>No upcoming events yet</h6>
                            <p>Browse open volunteer opportunities and submit an application to get started.</p>
                            <a href="{{ route('volunteer.events') }}" class="btn btn-primary vol-btn vol-btn--icon">
                                <i class="fas fa-compass" aria-hidden="true"></i> Explore opportunities
                            </a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            <section class="card h-100 mb-0" aria-labelledby="recommendedHeading">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <h2 id="recommendedHeading">Recommended for you</h2>
                        <p class="vd-card-sub">Open upcoming events with available spots</p>
                    </div>
                    <a href="{{ route('volunteer.events') }}" class="vd-link">View all <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="card-body">
                    @forelse($recommendedEvents as $rec)
                        @php
                            $imgPath = $rec->primaryImage?->image_url ?? $rec->images->first()?->image_url;
                            $imgUrl = $imgPath ? asset($imgPath) : asset('images/community_photo.jpg');
                            $day = \Carbon\Carbon::parse($rec->event_date);
                            $spotsLeft = max(0, (int) $rec->max_volunteers - (int) $rec->registered_count);
                        @endphp
                        <div class="vd-rec">
                            <span class="vd-rec__thumb" aria-hidden="true">
                                <img src="{{ $imgUrl }}" alt="" loading="lazy">
                            </span>
                            <div class="vd-rec__body">
                                <a href="{{ route('events.show', $rec->event_id) }}" class="vd-rec__title">{{ $rec->event_name }}</a>
                                <div class="vd-rec__meta">
                                    {{ $day->format('M j, Y') }} · {{ $spotsLeft }} {{ \Illuminate\Support\Str::plural('spot', $spotsLeft) }} left
                                </div>
                            </div>
                            <a href="{{ route('events.show', $rec->event_id) }}" class="btn btn-sm btn-outline-secondary vd-rec__btn">View</a>
                        </div>
                    @empty
                        <div class="vol-empty">
                            <span class="vol-empty__icon" aria-hidden="true"><i class="fas fa-check"></i></span>
                            <h6>You're up to date</h6>
                            <p>You've already applied to all currently open events, or none are open right now.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    {{-- ============ My Applications & History ============ --}}
    <section class="card mb-0" aria-labelledby="appsHeading">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 id="appsHeading">My applications &amp; history</h2>
                <p class="vd-card-sub">Manage pending applications, track past events and download certificates</p>
            </div>
            @if($applications->isNotEmpty())
                <div class="vd-filter" role="group" aria-label="Filter applications">
                    @foreach($appFilterTabs as $fKey => $fLabel)
                        <button type="button" class="vd-filter__btn" data-app-filter="{{ $fKey }}" aria-pressed="{{ $fKey === 'all' ? 'true' : 'false' }}">{{ $fLabel }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        @if($applications->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-hover vd-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Event</th>
                            <th scope="col" class="d-none d-lg-table-cell">Organization</th>
                            <th scope="col" class="d-none d-sm-table-cell">Date</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($applications as $app)
                            @php
                                $ev = $app->event;
                                $evDay = \Carbon\Carbon::parse($ev->event_date)->startOfDay();
                                $isPastEvent = $evDay->lt($today);
                                $orgUserId = $ev->organization?->user_id;

                                [$bucket, $stClass, $stIcon, $stLabel] = match (true) {
                                    $app->status === 'approved' && $isPastEvent => ['completed', 'completed', 'fa-flag-checkered', 'Completed'],
                                    $app->status === 'approved' => ['upcoming', 'upcoming', 'fa-calendar-check', 'Upcoming'],
                                    $app->status === 'pending' => ['pending', 'pending', 'fa-hourglass-half', 'Pending review'],
                                    $app->status === 'rejected' => ['other', 'danger', 'fa-circle-xmark', 'Not accepted'],
                                    default => ['other', 'muted', 'fa-ban', 'Withdrawn'],
                                };

                                $canWithdraw = ($app->status === 'pending' || ($app->status === 'approved' && !$isPastEvent)) && !$isPastEvent;
                                $canCert = $app->status === 'approved' && $isPastEvent;
                            @endphp
                            <tr data-app-row="{{ $bucket }}">
                                <td>
                                    <a href="{{ route('events.show', $ev->event_id) }}" class="vd-row-title">{{ $ev->event_name }}</a>
                                    <div class="vd-muted d-lg-none">{{ $ev->organization->org_name ?? 'Community Partner' }}</div>
                                    <div class="vd-muted d-sm-none">{{ $evDay->format('M j, Y') }}</div>
                                </td>
                                <td class="d-none d-lg-table-cell">{{ $ev->organization->org_name ?? 'Community Partner' }}</td>
                                <td class="d-none d-sm-table-cell text-nowrap">
                                    <time datetime="{{ $evDay->toDateString() }}">{{ $evDay->format('M j, Y') }}</time>
                                </td>
                                <td>
                                    <span class="vd-pill vd-pill--{{ $stClass }}">
                                        <i class="fas {{ $stIcon }}" aria-hidden="true"></i> {{ $stLabel }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="vd-row-actions">
                                        @if($canCert)
                                            <a href="{{ route('reports.certificate', $app->registration_id) }}" class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-award" aria-hidden="true"></i> Certificate
                                            </a>
                                        @endif
                                        @if($orgUserId)
                                            <a href="{{ route('volunteer.messages', ['user_id' => $orgUserId]) }}" class="btn btn-sm btn-outline-secondary d-none d-md-inline-flex align-items-center gap-1">
                                                <i class="far fa-envelope" aria-hidden="true"></i> Message
                                            </a>
                                        @endif
                                        @if($canWithdraw)
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                    data-withdraw-url="{{ route('volunteer.registrations.cancel', $app->registration_id) }}"
                                                    data-withdraw-name="{{ $ev->event_name }}">
                                                Withdraw
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="vol-empty" id="appsEmptyFiltered" hidden>
                <p class="mb-0">No applications match this filter.</p>
            </div>
        @else
            <div class="vol-empty">
                <span class="vol-empty__icon" aria-hidden="true"><i class="fas fa-clipboard-list"></i></span>
                <h6>No applications yet</h6>
                <p>When you apply to a volunteer event, its status and history will appear here.</p>
                <a href="{{ route('volunteer.events') }}" class="btn btn-primary vol-btn vol-btn--icon">
                    <i class="fas fa-compass" aria-hidden="true"></i> Browse open events
                </a>
            </div>
        @endif
    </section>
</div>

{{-- Shared withdraw confirmation modal --}}
<div class="modal fade" id="withdrawModal" tabindex="-1" aria-labelledby="withdrawModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content vol-modal" method="POST" id="withdrawForm">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="withdrawModalTitle">Withdraw application</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Are you sure you want to withdraw your application for <strong id="withdrawEventName">this event</strong>? You can apply again later if spots remain open.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary vol-btn" data-bs-dismiss="modal">Keep application</button>
                <button type="submit" class="btn btn-danger vol-btn">Withdraw application</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .vd-header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem 1.5rem; margin-bottom: 1.5rem; }
    .vd-header__title { font-size: 1.6rem; font-weight: 800; color: var(--vol-ink); margin: 0; }
    .vd-header__sub { color: var(--vol-muted); margin: .2rem 0 0; font-size: .95rem; }
    .vd-header__actions { display: flex; flex-wrap: wrap; gap: .6rem; }

    .vd-strip {
        display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
        background: var(--vol-surface); border: 1px solid var(--vol-line); border-radius: var(--vol-radius); box-shadow: var(--vol-shadow);
        margin-bottom: 1.25rem; overflow: hidden;
    }
    .vd-strip__item { display: flex; align-items: center; gap: .85rem; padding: 1.05rem 1.25rem; }
    .vd-strip__item + .vd-strip__item { border-left: 1px solid var(--vol-line); }
    .vd-strip__icon { flex: none; width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; background: var(--vol-teal-soft); color: var(--vol-teal); }
    .vd-strip__body { display: flex; flex-direction: column; min-width: 0; }
    .vd-strip__value { font-size: 1.4rem; font-weight: 800; color: var(--vol-ink); line-height: 1.15; font-variant-numeric: tabular-nums; }
    .vd-strip__label { font-size: .82rem; color: var(--vol-muted); }

    .vd-nudge {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem 1.5rem;
        background: #FFF9EB; border: 1px solid #F2DFAF; border-radius: var(--vol-radius);
        padding: 1rem 1.25rem; margin-bottom: 1.5rem;
    }
    .vd-nudge__copy { flex: 1 1 20rem; min-width: 0; }
    .vd-nudge__head { display: flex; flex-wrap: wrap; gap: .35rem .75rem; align-items: baseline; margin-bottom: .5rem; font-size: .9rem; color: var(--vol-ink); }
    .vd-muted { color: var(--vol-muted); font-size: .84rem; }
    .vd-meter { height: 7px; background: #EFE3C2; border-radius: 999px; overflow: hidden; }
    .vd-meter__bar { display: block; height: 100%; border-radius: inherit; background: var(--vol-teal); }

    .vd-card-sub { margin: .15rem 0 0; font-size: .82rem; color: var(--vol-muted); }
    .vd-link { font-size: .86rem; font-weight: 600; text-decoration: none; white-space: nowrap; }

    /* Schedule items */
    .vd-sched { display: flex; gap: 1rem; padding: .9rem 0; }
    .vd-sched + .vd-sched { border-top: 1px solid #EEF2F4; }
    .vd-sched:first-child { padding-top: 0; }
    .vd-sched:last-child { padding-bottom: 0; }
    .vd-date-tile {
        flex: none; width: 52px; height: 56px; border-radius: 12px; overflow: hidden;
        border: 2px solid var(--vol-ink); display: flex; flex-direction: column; text-align: center; background: #fff;
    }
    .vd-date-tile span { background: var(--vol-ink); color: #fff; font-size: .65rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; padding: .15rem 0; }
    .vd-date-tile strong { flex: 1; display: grid; place-items: center; font-size: 1.25rem; font-weight: 800; color: var(--vol-ink); font-variant-numeric: tabular-nums; }
    .vd-sched__body { min-width: 0; flex: 1; }
    .vd-sched__title { font-weight: 700; font-size: .98rem; color: var(--vol-ink); text-decoration: none; }
    .vd-sched__meta { font-size: .84rem; color: var(--vol-muted); margin-top: .15rem; }
    .vd-sched__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .9rem; margin-top: .5rem; }
    .vd-action-link { font-size: .82rem; font-weight: 600; color: var(--vol-teal); text-decoration: none; display: inline-flex; align-items: center; gap: .35rem; }

    /* Recommended items */
    .vd-rec { display: flex; align-items: center; gap: .85rem; padding: .8rem 0; }
    .vd-rec + .vd-rec { border-top: 1px solid #EEF2F4; }
    .vd-rec:first-child { padding-top: 0; }
    .vd-rec:last-child { padding-bottom: 0; }
    .vd-rec__thumb { flex: none; width: 52px; height: 52px; border-radius: 10px; overflow: hidden; background: var(--vol-bg); }
    .vd-rec__thumb img { width: 100%; height: 100%; object-fit: cover; outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px; border-radius: inherit; }
    .vd-rec__body { min-width: 0; flex: 1; }
    .vd-rec__title { display: block; font-weight: 700; font-size: .94rem; color: var(--vol-ink); text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .vd-rec__meta { font-size: .8rem; color: var(--vol-muted); margin-top: .15rem; font-variant-numeric: tabular-nums; }
    .vd-rec__btn { flex: none; border-color: #D3DEE2; color: var(--vol-ink); }

    /* Pills & filter */
    .vd-pill { display: inline-flex; align-items: center; gap: .35rem; padding: .22rem .65rem; border-radius: 999px; font-size: .78rem; font-weight: 700; white-space: nowrap; }
    .vd-pill--upcoming { background: #DDF3EC; color: #1C6152; }
    .vd-pill--completed { background: #E3EEF9; color: #1F5F99; }
    .vd-pill--pending { background: #FFF1D6; color: #8A5A00; }
    .vd-pill--danger { background: #FBE1DD; color: #9A3324; }
    .vd-pill--muted { background: #EDF1F3; color: #5B6B73; }

    .vd-filter { display: flex; flex-wrap: wrap; gap: .35rem; }
    .vd-filter__btn { border: 1px solid #D3DEE2; background: #fff; color: var(--vol-muted); border-radius: 999px; padding: .25rem .75rem; font-size: .8rem; font-weight: 600; cursor: pointer; }
    .vd-filter__btn[aria-pressed="true"] { background: var(--vol-ink); border-color: var(--vol-ink); color: #fff; }

    /* Table */
    .vd-table > thead th {
        background: #F7FAFB; color: var(--vol-muted); font-size: .72rem; font-weight: 700;
        letter-spacing: .06em; text-transform: uppercase; border-bottom: 1px solid var(--vol-line);
        padding: .75rem 1.25rem; white-space: nowrap;
    }
    .vd-table > tbody td { padding: .85rem 1.25rem; vertical-align: middle; border-color: #EEF2F4; }
    .vd-row-title { font-weight: 700; color: var(--vol-ink); text-decoration: none; }
    .vd-row-actions { display: inline-flex; flex-wrap: wrap; justify-content: flex-end; gap: .4rem; }

    @media (hover: hover) {
        .vd-link:hover, .vd-sched__title:hover, .vd-rec__title:hover, .vd-row-title:hover, .vd-action-link:hover {
            color: var(--vol-teal); text-decoration: underline; text-underline-offset: 3px;
        }
        .vd-filter__btn:hover { color: var(--vol-ink); border-color: var(--vol-ink); }
    }

    @media (max-width: 991.98px) {
        .vd-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .vd-strip__item:nth-child(3) { border-left: 0; }
        .vd-strip__item:nth-child(n+3) { border-top: 1px solid var(--vol-line); }
    }
    @media (max-width: 575.98px) {
        .vd-header__title { font-size: 1.35rem; }
        .vd-strip__item { padding: .9rem 1rem; gap: .65rem; }
        .vd-strip__value { font-size: 1.2rem; }
        .vd-table > thead th, .vd-table > tbody td { padding: .75rem 1rem; }
    }
</style>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    // Filter applications table
    var filterBtns = document.querySelectorAll('[data-app-filter]');
    var rows = document.querySelectorAll('[data-app-row]');
    var emptyMsg = document.getElementById('appsEmptyFiltered');

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = btn.getAttribute('data-app-filter');
            filterBtns.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
            var visible = 0;
            rows.forEach(function (r) {
                var show = target === 'all' || r.getAttribute('data-app-row') === target;
                r.hidden = !show;
                if (show) visible++;
            });
            if (emptyMsg) emptyMsg.hidden = visible > 0 || rows.length === 0;
        });
    });

    // Shared withdraw confirmation modal
    var modalEl = document.getElementById('withdrawModal');
    var formEl = document.getElementById('withdrawForm');
    var nameEl = document.getElementById('withdrawEventName');
    if (modalEl && formEl && window.bootstrap) {
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-withdraw-url]');
            if (!trigger) return;
            formEl.setAttribute('action', trigger.getAttribute('data-withdraw-url'));
            if (nameEl) nameEl.textContent = trigger.getAttribute('data-withdraw-name') || 'this event';
            modal.show();
        });
    }
})();
</script>
@endpush
