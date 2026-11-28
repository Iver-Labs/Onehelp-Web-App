@extends('layouts.organization-app')

@section('title', 'My Events - OneHelp')
@section('page_title', 'My Events')

@section('content')
<header class="org-page-head">
    <div>
        <h1 class="org-page-title">My Events</h1>
        <p class="org-page-sub">Create, edit, and manage volunteer capacity across your events.</p>
    </div>
    <div class="org-page-actions">
        <a href="{{ route('organization.events.create') }}" class="org-btn org-btn--primary org-btn--icon">
            <i class="fas fa-plus" aria-hidden="true"></i>
            <span>Post Event</span>
        </a>
    </div>
</header>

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

<section class="org-card" aria-label="Organization events list">
    <div class="org-card__head">
        <div class="org-tabs" role="tablist" aria-label="Event schedule filter">
            @foreach(['upcoming' => 'Upcoming', 'past' => 'Past', 'cancelled' => 'Cancelled'] as $key => $label)
                @php
                    $isActive = $tab === $key;
                    $tabParams = array_filter([
                        'tab' => $key,
                        'search' => $search !== '' ? $search : null,
                        'sort' => $sort !== 'date' ? $sort : null,
                    ]);
                @endphp
                <a href="{{ route('organization.events', $tabParams) }}"
                   class="org-tab {{ $isActive ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $isActive ? 'true' : 'false' }}">
                    <span>{{ $label }}</span>
                    <span class="org-tab__count">{{ number_format($tabCounts[$key] ?? 0) }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="px-3 px-md-4 py-3 border-bottom" style="background: #FAFDFE;">
        <form method="GET" action="{{ route('organization.events') }}" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-12 col-md-5 col-lg-5">
                <label for="evSearch" class="form-label mb-1 fw-semibold" style="font-size: 0.78rem; color: var(--org-muted);">Search events</label>
                <input type="search"
                       id="evSearch"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Title, category, or location…"
                       class="form-control form-control-sm">
            </div>

            @if($tab === 'upcoming')
                <div class="col-6 col-md-3 col-lg-2">
                    <label for="evStatus" class="form-label mb-1 fw-semibold" style="font-size: 0.78rem; color: var(--org-muted);">Registration</label>
                    <select id="evStatus" name="status" class="form-select form-select-sm" data-autosubmit>
                        <option value="">All statuses</option>
                        <option value="open" @selected($statusFilter === 'open')>Open</option>
                        <option value="closed" @selected($statusFilter === 'closed')>Closed</option>
                    </select>
                </div>
            @endif

            <div class="col-6 col-md-2 col-lg-2">
                <label for="evSort" class="form-label mb-1 fw-semibold" style="font-size: 0.78rem; color: var(--org-muted);">Sort by</label>
                <select id="evSort" name="sort" class="form-select form-select-sm" data-autosubmit>
                    <option value="date" @selected($sort === 'date')>Event date</option>
                    <option value="name" @selected($sort === 'name')>Title (A–Z)</option>
                    <option value="signups" @selected($sort === 'signups')>Most sign-ups</option>
                </select>
            </div>

            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="org-btn org-btn--secondary org-btn--sm">Filter</button>
                @if($search !== '' || $statusFilter !== '' || $sort !== 'date')
                    <a href="{{ route('organization.events', ['tab' => $tab]) }}" class="org-btn org-btn--ghost org-btn--sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    @if($events->isEmpty())
        <div class="org-empty">
            <div class="org-empty__icon">
                <i class="far fa-calendar" aria-hidden="true"></i>
            </div>
            @if($search !== '' || $statusFilter !== '')
                <h2>No matching {{ $tab }} events</h2>
                <p>Try clearing your search term or switching filters.</p>
                <a href="{{ route('organization.events', ['tab' => $tab]) }}" class="org-btn org-btn--secondary org-btn--sm">Clear filters</a>
            @elseif($tab === 'upcoming')
                <h2>No upcoming events yet</h2>
                <p>Post an event to start recruiting volunteers for your next community initiative.</p>
                <a href="{{ route('organization.events.create') }}" class="org-btn org-btn--primary org-btn--sm org-btn--icon">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <span>Post Event</span>
                </a>
            @elseif($tab === 'past')
                <h2>No past events yet</h2>
                <p>Completed events from previous dates will be archived here for reporting.</p>
            @else
                <h2>No cancelled events</h2>
                <p>Events you cancel will appear here in case you want to restore them later.</p>
            @endif
        </div>
    @else
        <div class="table-responsive">
            <table class="table org-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th class="d-none d-md-table-cell">Date &amp; Time</th>
                        <th class="d-none d-sm-table-cell">Capacity</th>
                        <th class="d-none d-lg-table-cell">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($events as $event)
                        @php
                            $thumbUrl = optional($event->primaryImage)->image_url ?? optional($event->images->first())->image_url;
                            $maxVol = (int) $event->max_volunteers;
                            $regCount = (int) $event->registered_count;
                            $pct = $maxVol > 0 ? min(100, (int) round(($regCount / $maxVol) * 100)) : 0;
                            $meterClass = $pct >= 100 ? 'org-meter__fill--full' : ($pct >= 80 ? 'org-meter__fill--warn' : '');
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
                                           style="color: var(--org-ink); max-width: 320px;">
                                            {{ $event->event_name }}
                                        </a>
                                        <div class="text-muted small d-flex flex-wrap gap-2 mt-1">
                                            @if(filled($event->category))
                                                <span><i class="fas fa-tag me-1" aria-hidden="true"></i>{{ $event->category }}</span>
                                            @endif
                                            @if(filled($event->location))
                                                <span class="text-truncate" style="max-width: 240px;">
                                                    <i class="fas fa-location-dot me-1" aria-hidden="true"></i>{{ $event->location }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="d-md-none text-muted small mt-1">
                                            {{ \Carbon\Carbon::parse($event->event_date)->format('M j, Y') }} ·
                                            <span class="tabular-nums">{{ $regCount }}/{{ $maxVol }}</span> ·
                                            {{ ucfirst($event->status) }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="d-none d-md-table-cell text-nowrap">
                                <div class="fw-semibold" style="color: var(--org-ink);">
                                    {{ \Carbon\Carbon::parse($event->event_date)->format('M j, Y') }}
                                </div>
                                <div class="text-muted small">
                                    {{ \Carbon\Carbon::parse($event->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($event->end_time)->format('g:i A') }}
                                </div>
                            </td>

                            <td class="d-none d-sm-table-cell">
                                <div class="fw-semibold tabular-nums" style="color: var(--org-ink);">
                                    {{ $regCount }} / {{ $maxVol }}
                                </div>
                                <div class="org-meter mt-1" aria-hidden="true">
                                    <div class="org-meter__fill {{ $meterClass }}" style="width: {{ $pct }}%;"></div>
                                </div>
                                @if($event->pending_count > 0)
                                    <a href="{{ route('organization.applications', ['event_id' => $event->event_id, 'status' => 'pending']) }}"
                                       class="org-badge org-badge--warning text-decoration-none mt-1">
                                        {{ $event->pending_count }} pending review
                                    </a>
                                @endif
                            </td>

                            <td class="d-none d-lg-table-cell">
                                @if($event->status === 'open')
                                    <span class="org-badge org-badge--success">
                                        <i class="fas fa-circle-check" aria-hidden="true"></i> Open
                                    </span>
                                @elseif($event->status === 'closed')
                                    <span class="org-badge org-badge--muted">
                                        <i class="fas fa-lock" aria-hidden="true"></i> Closed
                                    </span>
                                @else
                                    <span class="org-badge org-badge--danger">
                                        <i class="fas fa-ban" aria-hidden="true"></i> Cancelled
                                    </span>
                                @endif
                            </td>

                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1 org-dropdown">
                                    <a href="{{ route('organization.events.edit', $event->event_id) }}"
                                       class="org-btn org-btn--secondary org-btn--sm">
                                        Edit
                                    </a>
                                    <div class="dropdown">
                                        <button type="button"
                                                class="org-btn org-btn--ghost org-btn--sm"
                                                data-bs-toggle="dropdown"
                                                aria-expanded="false"
                                                aria-label="More actions for {{ $event->event_name }}">
                                            <i class="fas fa-ellipsis-vertical" aria-hidden="true"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end text-start">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('events.show', $event->event_id) }}">
                                                    <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                                    <span>View public page</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="{{ route('organization.applications', ['event_id' => $event->event_id]) }}">
                                                    <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                                                    <span>Review applications</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="{{ route('reports.event.participation', $event->event_id) }}">
                                                    <i class="fas fa-file-pdf" aria-hidden="true"></i>
                                                    <span>Participation report</span>
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            @if($event->status === 'open')
                                                <li>
                                                    <form method="POST" action="{{ route('organization.events.status', $event->event_id) }}">
                                                        @csrf
                                                        <input type="hidden" name="status" value="closed">
                                                        <button type="submit" class="dropdown-item">
                                                            <i class="fas fa-lock" aria-hidden="true"></i>
                                                            <span>Close registrations</span>
                                                        </button>
                                                    </form>
                                                </li>
                                            @elseif($event->status === 'closed' || $event->status === 'cancelled')
                                                <li>
                                                    <form method="POST" action="{{ route('organization.events.status', $event->event_id) }}">
                                                        @csrf
                                                        <input type="hidden" name="status" value="open">
                                                        <button type="submit" class="dropdown-item">
                                                            <i class="fas fa-lock-open" aria-hidden="true"></i>
                                                            <span>{{ $event->status === 'cancelled' ? 'Restore & reopen' : 'Reopen registrations' }}</span>
                                                        </button>
                                                    </form>
                                                </li>
                                            @endif
                                            @if($event->status !== 'cancelled')
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item text-danger"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#cancelEventModal"
                                                            data-action="{{ route('organization.events.status', $event->event_id) }}"
                                                            data-event-name="{{ $event->event_name }}">
                                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                                        <span>Cancel event</span>
                                                    </button>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($events->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $events->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @endif
</section>

{{-- Shared Cancel Event Confirmation Modal --}}
<div class="modal fade" id="cancelEventModal" tabindex="-1" aria-labelledby="cancelEventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="cancelEventForm" action="" class="modal-content">
            @csrf
            <input type="hidden" name="status" value="cancelled">
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-bold" id="cancelEventModalLabel">Cancel Event</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" style="font-size: 0.92rem;">
                    Are you sure you want to cancel <strong id="cancelEventName">this event</strong>? You can restore it later from the Cancelled tab.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="org-btn org-btn--secondary org-btn--sm" data-bs-dismiss="modal">Keep event</button>
                <button type="submit" class="org-btn org-btn--danger org-btn--sm">Confirm cancel</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('cancelEventModal');
    if (!modalEl) return;
    modalEl.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        if (!trigger) return;
        document.getElementById('cancelEventForm').action = trigger.getAttribute('data-action') || '';
        document.getElementById('cancelEventName').textContent = trigger.getAttribute('data-event-name') || 'this event';
    });
});
</script>
@endpush
