@extends('layouts.organization-app')

@section('title', 'Organization Dashboard - OneHelp')
@section('page_title', 'Dashboard Overview')

@push('styles')
<style>
    .org-profile-nudge {
        background: linear-gradient(135deg, #FFFFFF 0%, #F0F7F8 100%);
        border: 1px solid #CFE2E6;
        border-radius: var(--org-radius);
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .org-profile-nudge__bar {
        width: 160px;
        height: 7px;
        border-radius: 999px;
        background: #DCE8EC;
        overflow: hidden;
        margin-top: 0.35rem;
    }

    .org-profile-nudge__fill {
        height: 100%;
        border-radius: 999px;
        background: var(--org-teal);
    }

    .org-event-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.9rem;
        padding: 0.9rem 1.25rem;
        border-bottom: 1px solid #EEF3F5;
    }

    .org-event-row:last-child {
        border-bottom: 0;
    }

    .org-event-row__main {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-width: 0;
        flex: 1;
    }

    .org-event-row__title {
        font-size: 0.94rem;
        font-weight: 700;
        color: var(--org-ink);
        text-decoration: none;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    @media (hover: hover) {
        .org-event-row__title:hover {
            color: var(--org-teal);
        }
    }

    .org-event-row__meta {
        font-size: 0.8rem;
        color: var(--org-muted);
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem 0.85rem;
        margin-top: 0.15rem;
    }

    .org-event-row__side {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-shrink: 0;
    }

    .org-activity-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .org-activity-item {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.75rem 0;
        border-bottom: 1px solid #EEF3F5;
    }

    .org-activity-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .org-activity-item:first-child {
        padding-top: 0;
    }

    .org-activity-dot {
        width: 9px;
        height: 9px;
        margin-top: 0.42rem;
        border-radius: 50%;
        flex-shrink: 0;
        background: var(--dot, #2C7A6E);
    }

    .org-activity-link {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--org-ink);
        text-decoration: none;
        line-height: 1.35;
        display: inline-block;
    }

    @media (hover: hover) {
        .org-activity-link:hover {
            color: var(--org-teal);
            text-decoration: underline;
        }
    }

    .org-activity-date {
        font-size: 0.76rem;
        color: var(--org-muted);
        margin-top: 0.15rem;
        display: block;
        font-variant-numeric: tabular-nums;
    }

    .org-impact-banner {
        margin-top: 1rem;
        padding: 0.9rem 1rem;
        border-radius: 12px;
        font-size: 0.84rem;
        line-height: 1.45;
    }

    .org-impact-banner--positive {
        background: var(--org-teal);
        color: #fff;
    }

    .org-impact-banner--neutral {
        background: #EDF5F7;
        color: var(--org-ink);
    }

    .org-profile-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 1rem 1.5rem;
        margin: 0;
    }

    .org-profile-grid dt {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--org-muted);
        margin-bottom: 0.2rem;
    }

    .org-profile-grid dd {
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--org-ink);
        margin: 0;
        overflow-wrap: anywhere;
    }

    @media (max-width: 639.98px) {
        .org-event-row {
            flex-direction: column;
            align-items: flex-start;
        }

        .org-event-row__side {
            width: 100%;
            justify-content: space-between;
        }
    }
</style>
@endpush

@section('content')
@php
    $initials = collect(preg_split('/\s+/', trim($organization->org_name)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'OG';
    $hasRating = (float) $organization->rating > 0;
@endphp

@if(session('success'))
    <div class="org-alert org-alert--success" role="status">
        <i class="fas fa-circle-check" aria-hidden="true"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

@if(session('error'))
    <div class="org-alert org-alert--danger" role="alert">
        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif

<header class="org-page-head">
    <div class="org-page-head__left">
        <div class="org-avatar">
            @if($organization->logo_image)
                <img src="{{ asset('storage/' . $organization->logo_image) }}" alt="{{ $organization->org_name }} logo">
            @else
                {{ $initials }}
            @endif
        </div>
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h1 class="org-page-title">Welcome back, {{ $organization->org_name }}</h1>
                @if($organization->is_verified)
                    <span class="org-badge org-badge--teal">
                        <i class="fas fa-circle-check" aria-hidden="true"></i> Verified
                    </span>
                @else
                    <span class="org-badge org-badge--warning">
                        <i class="fas fa-clock" aria-hidden="true"></i> Pending verification
                    </span>
                @endif
            </div>
            <p class="org-page-sub">Manage your events, review volunteer applications, and track your community impact.</p>
        </div>
    </div>

    <div class="org-page-actions">
        @if($pendingCount > 0)
            <a href="{{ route('organization.applications', ['status' => 'pending']) }}" class="org-btn org-btn--accent org-btn--icon">
                <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                <span>Review {{ $pendingCount }} Pending</span>
            </a>
        @else
            <a href="{{ route('organization.applications') }}" class="org-btn org-btn--secondary org-btn--icon">
                <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                <span>Applications</span>
            </a>
        @endif
        <a href="{{ route('organization.events.create') }}" class="org-btn org-btn--primary org-btn--icon">
            <i class="fas fa-plus" aria-hidden="true"></i>
            <span>Post Event</span>
        </a>
    </div>
</header>

{{-- 4 KPI Stats --}}
<section aria-label="Organization summary metrics" class="mb-4">
    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('organization.events') }}" class="org-stat">
                <div class="org-stat__icon org-stat__icon--navy">
                    <i class="fas fa-calendar-days" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="org-stat__val">{{ number_format($stats['totalEvents']) }}</p>
                    <p class="org-stat__lbl">Total Events</p>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('organization.applications', ['status' => 'approved']) }}" class="org-stat">
                <div class="org-stat__icon org-stat__icon--teal">
                    <i class="fas fa-users" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="org-stat__val">{{ number_format($stats['volunteersMobilized']) }}</p>
                    <p class="org-stat__lbl">Volunteers Mobilized</p>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('organization.analytics') }}" class="org-stat">
                <div class="org-stat__icon org-stat__icon--amber">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="org-stat__val">{{ number_format($stats['communityHours']) }}</p>
                    <p class="org-stat__lbl">Community Hours</p>
                </div>
            </a>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('organization.events', ['tab' => 'past']) }}" class="org-stat">
                <div class="org-stat__icon org-stat__icon--slate">
                    <i class="fas fa-circle-check" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="org-stat__val">{{ number_format($stats['completedEvents']) }}</p>
                    <p class="org-stat__lbl">Completed Events</p>
                </div>
            </a>
        </div>
    </div>
</section>

{{-- Conditional Profile Completion Nudge --}}
@if($profileChecklist['completed'] < $profileChecklist['total'])
    <section class="org-profile-nudge" aria-label="Profile completeness">
        <div>
            <div class="d-flex align-items-center gap-2">
                <strong style="color: var(--org-ink); font-size: 0.95rem;">
                    Organization profile {{ $profileChecklist['percent'] }}% complete
                </strong>
                <span class="org-badge org-badge--info">{{ $profileChecklist['completed'] }}/{{ $profileChecklist['total'] }}</span>
            </div>
            <p class="mb-1 text-muted" style="font-size: 0.84rem;">
                Missing: {{ implode(', ', $profileChecklist['missing']) }}.
            </p>
            <div class="org-profile-nudge__bar" aria-hidden="true">
                <div class="org-profile-nudge__fill" style="width: {{ $profileChecklist['percent'] }}%;"></div>
            </div>
        </div>
        <a href="{{ route('organization.profile') }}" class="org-btn org-btn--teal org-btn--sm org-btn--icon">
            <i class="fas fa-pen" aria-hidden="true"></i>
            <span>Complete profile</span>
        </a>
    </section>
@endif

{{-- Main 2-Column Content --}}
<div class="row g-4 mb-4">
    {{-- Left: Upcoming Events --}}
    <div class="col-lg-7">
        <section class="org-card h-100" aria-labelledby="upcomingEventsTitle">
            <div class="org-card__head">
                <div>
                    <h2 class="org-card__title" id="upcomingEventsTitle">Upcoming Events</h2>
                    <p class="org-card__sub">Next scheduled opportunities open for volunteers</p>
                </div>
                <a href="{{ route('organization.events') }}" class="org-btn org-btn--secondary org-btn--sm">
                    Manage all
                </a>
            </div>

            @if($upcomingEvents->isEmpty())
                <div class="org-empty">
                    <div class="org-empty__icon">
                        <i class="fas fa-calendar-plus" aria-hidden="true"></i>
                    </div>
                    <h3>No upcoming events scheduled</h3>
                    <p>Create a volunteer opportunity so community members can discover and apply to join your cause.</p>
                    <a href="{{ route('organization.events.create') }}" class="org-btn org-btn--primary org-btn--sm org-btn--icon">
                        <i class="fas fa-plus" aria-hidden="true"></i>
                        <span>Post your first event</span>
                    </a>
                </div>
            @else
                <div>
                    @foreach($upcomingEvents as $event)
                        @php
                            $thumbUrl = optional($event->primaryImage)->image_url ?? optional($event->images->first())->image_url;
                            $maxVol = (int) $event->max_volunteers;
                            $regCount = (int) $event->registered_count;
                            $pct = $maxVol > 0 ? min(100, (int) round(($regCount / $maxVol) * 100)) : 0;
                        @endphp
                        <div class="org-event-row">
                            <div class="org-event-row__main">
                                @if($thumbUrl)
                                    <img src="{{ asset($thumbUrl) }}" alt="" class="org-thumb">
                                @else
                                    <div class="org-thumb-placeholder" aria-hidden="true">
                                        <i class="fas fa-calendar"></i>
                                    </div>
                                @endif
                                <div class="min-w-0 flex-grow-1">
                                    <a href="{{ route('organization.events.edit', $event->event_id) }}" class="org-event-row__title">
                                        {{ $event->event_name }}
                                    </a>
                                    <div class="org-event-row__meta">
                                        <span>
                                            <i class="far fa-calendar me-1" aria-hidden="true"></i>
                                            {{ \Carbon\Carbon::parse($event->event_date)->format('M j, Y') }}
                                        </span>
                                        <span>
                                            <i class="far fa-clock me-1" aria-hidden="true"></i>
                                            {{ \Carbon\Carbon::parse($event->start_time)->format('g:i A') }}
                                        </span>
                                        <span class="tabular-nums">
                                            <i class="fas fa-users me-1" aria-hidden="true"></i>
                                            {{ $regCount }}/{{ $maxVol }} filled ({{ $pct }}%)
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="org-event-row__side">
                                @if($event->pending_count > 0)
                                    <a href="{{ route('organization.applications', ['event_id' => $event->event_id, 'status' => 'pending']) }}"
                                       class="org-badge org-badge--warning text-decoration-none">
                                        {{ $event->pending_count }} pending
                                    </a>
                                @endif
                                @if($event->status === 'open')
                                    <span class="org-badge org-badge--success">Open</span>
                                @else
                                    <span class="org-badge org-badge--muted">{{ ucfirst($event->status) }}</span>
                                @endif
                                <a href="{{ route('organization.events.edit', $event->event_id) }}"
                                   class="org-btn org-btn--secondary org-btn--sm"
                                   aria-label="Edit {{ $event->event_name }}">
                                    Edit
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- Right: Recent Activity + Monthly Impact --}}
    <div class="col-lg-5 d-flex flex-column gap-4">
        <section class="org-card" aria-labelledby="activityTitle">
            <div class="org-card__head">
                <h2 class="org-card__title" id="activityTitle">Recent Activity</h2>
            </div>
            <div class="org-card__body">
                @if($recentActivities->isEmpty())
                    <div class="org-empty py-4">
                        <div class="org-empty__icon">
                            <i class="fas fa-clock-rotate-left" aria-hidden="true"></i>
                        </div>
                        <h3>No recent activity</h3>
                        <p class="mb-0">Applications, approvals, and event updates will appear here.</p>
                    </div>
                @else
                    <ul class="org-activity-list">
                        @foreach($recentActivities as $activity)
                            <li class="org-activity-item">
                                <span class="org-activity-dot" style="--dot: {{ $activity['color'] ?? '#2C7A6E' }}" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <a href="{{ $activity['url'] ?? route('organization.events') }}" class="org-activity-link">
                                        {{ $activity['message'] }}
                                    </a>
                                    <span class="org-activity-date">{{ $activity['date'] }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section class="org-card" aria-labelledby="impactTitle">
            <div class="org-card__head">
                <h2 class="org-card__title" id="impactTitle">This Month’s Impact</h2>
                <a href="{{ route('organization.analytics') }}" class="org-btn org-btn--ghost org-btn--sm">
                    Analytics
                </a>
            </div>
            <div class="org-card__body">
                <dl class="mb-0 d-grid gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <dt class="fw-medium" style="color: var(--org-muted); font-size: 0.88rem;">Events Created</dt>
                        <dd class="mb-0 fw-bold tabular-nums" style="color: var(--org-ink); font-size: 1.05rem;">
                            {{ number_format($monthlyImpact['eventsCreated']) }}
                        </dd>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <dt class="fw-medium" style="color: var(--org-muted); font-size: 0.88rem;">New Volunteers Approved</dt>
                        <dd class="mb-0 fw-bold tabular-nums" style="color: var(--org-ink); font-size: 1.05rem;">
                            {{ number_format($monthlyImpact['newVolunteers']) }}
                        </dd>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <dt class="fw-medium" style="color: var(--org-muted); font-size: 0.88rem;">Hours Logged</dt>
                        <dd class="mb-0 fw-bold tabular-nums" style="color: var(--org-ink); font-size: 1.05rem;">
                            {{ number_format($monthlyImpact['hoursOrganized']) }}
                        </dd>
                    </div>
                </dl>

                @if($stats['volunteersMobilized'] > 0)
                    <div class="org-impact-banner org-impact-banner--positive">
                        <strong>Growing community impact</strong>
                        <div>
                            Your events have mobilized {{ number_format($stats['volunteersMobilized']) }}
                            {{ Str::plural('volunteer', $stats['volunteersMobilized']) }} overall.
                        </div>
                    </div>
                @else
                    <div class="org-impact-banner org-impact-banner--neutral">
                        <strong>Your impact starts here</strong>
                        <div>Approve volunteer applications and log completed hours to track community impact.</div>
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>

{{-- Bottom Organization Profile Summary --}}
<section class="org-card" aria-labelledby="orgProfileSummaryTitle">
    <div class="org-card__head">
        <div>
            <h2 class="org-card__title" id="orgProfileSummaryTitle">Organization Profile</h2>
            <p class="org-card__sub">Details shown to volunteers viewing your events</p>
        </div>
        <a href="{{ route('organization.profile') }}" class="org-btn org-btn--secondary org-btn--sm org-btn--icon">
            <i class="fas fa-pen" aria-hidden="true"></i>
            <span>Edit profile</span>
        </a>
    </div>
    <div class="org-card__body">
        @if(filled($organization->description))
            <p class="mb-3" style="font-size: 0.92rem; line-height: 1.6; color: var(--org-text);">
                {{ $organization->description }}
            </p>
        @else
            <p class="mb-3 text-muted fst-italic" style="font-size: 0.9rem;">
                No description added yet. <a href="{{ route('organization.profile') }}">Add an organization bio</a> so volunteers know your mission.
            </p>
        @endif

        <dl class="org-profile-grid">
            <div>
                <dt>Type</dt>
                <dd>{{ $organization->org_type ?: '—' }}</dd>
            </div>
            <div>
                <dt>Founded</dt>
                <dd>{{ $organization->founded_year ?: '—' }}</dd>
            </div>
            <div>
                <dt>Contact Person</dt>
                <dd>{{ $organization->contact_person ?: '—' }}</dd>
            </div>
            <div>
                <dt>Phone</dt>
                <dd>{{ $organization->phone ?: '—' }}</dd>
            </div>
            <div>
                <dt>Location</dt>
                <dd>{{ $organization->address ?: '—' }}</dd>
            </div>
            <div>
                <dt>Volunteer Rating</dt>
                <dd>
                    @if($hasRating)
                        <span class="tabular-nums">{{ number_format($organization->rating, 1) }}/5.0</span>
                        <i class="fas fa-star ms-1" style="color: #F59E0B;" aria-hidden="true"></i>
                    @else
                        <span class="fw-normal text-muted">No ratings yet</span>
                    @endif
                </dd>
            </div>
        </dl>
    </div>
</section>
@endsection
