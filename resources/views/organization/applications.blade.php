@extends('layouts.organization-app')

@section('title', 'Manage Applications - OneHelp')
@section('page_title', 'Manage Applications')

@section('content')
<header class="org-page-head">
    <div>
        <h1 class="org-page-title">Manage Applications</h1>
        <p class="org-page-sub">Review volunteer sign-ups, message applicants, and log completed volunteer hours.</p>
    </div>
    <div class="org-page-actions">
        <a href="{{ route('reports.export.registrations') }}" class="org-btn org-btn--secondary org-btn--icon">
            <i class="fas fa-file-excel" aria-hidden="true"></i>
            <span>Export CSV/Excel</span>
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

<section class="org-card" aria-label="Volunteer applications list">
    <div class="org-card__head">
        <div class="org-tabs" role="tablist" aria-label="Application status filter">
            @foreach([
                'all' => 'All',
                'pending' => 'Pending',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                'cancelled' => 'Withdrawn',
            ] as $key => $label)
                @php
                    $isActive = $statusFilter === $key;
                    $tabParams = array_filter([
                        'status' => $key !== 'all' ? $key : null,
                        'event_id' => $eventIdFilter ?: null,
                        'search' => $search !== '' ? $search : null,
                    ]);
                @endphp
                <a href="{{ route('organization.applications', $tabParams) }}"
                   class="org-tab {{ $isActive ? 'active' : '' }}"
                   role="tab"
                   aria-selected="{{ $isActive ? 'true' : 'false' }}">
                    <span>{{ $label }}</span>
                    <span class="org-tab__count">{{ number_format($statusCounts[$key] ?? 0) }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="px-3 px-md-4 py-3 border-bottom" style="background: #FAFDFE;">
        <form method="GET" action="{{ route('organization.applications') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <div class="col-12 col-md-5 col-lg-5">
                <label for="appSearch" class="form-label mb-1 fw-semibold" style="font-size: 0.78rem; color: var(--org-muted);">Search volunteer or event</label>
                <input type="search"
                       id="appSearch"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Volunteer name, email, or event…"
                       class="form-control form-control-sm">
            </div>

            <div class="col-12 col-md-4 col-lg-4">
                <label for="appEventFilter" class="form-label mb-1 fw-semibold" style="font-size: 0.78rem; color: var(--org-muted);">Event</label>
                <select id="appEventFilter" name="event_id" class="form-select form-select-sm" data-autosubmit>
                    <option value="">All events</option>
                    @foreach($orgEvents as $ev)
                        <option value="{{ $ev->event_id }}" @selected($eventIdFilter === (int) $ev->event_id)>
                            {{ $ev->event_name }} ({{ \Carbon\Carbon::parse($ev->event_date)->format('M j') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="org-btn org-btn--secondary org-btn--sm">Filter</button>
                @if($statusFilter !== 'all' || $eventIdFilter || $search !== '')
                    <a href="{{ route('organization.applications') }}" class="org-btn org-btn--ghost org-btn--sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    @if($applications->isEmpty())
        <div class="org-empty">
            <div class="org-empty__icon">
                <i class="fas fa-clipboard-list" aria-hidden="true"></i>
            </div>
            @if($statusFilter !== 'all' || $eventIdFilter || $search !== '')
                <h2>No matching applications</h2>
                <p>No volunteer applications match your selected filters.</p>
                <a href="{{ route('organization.applications') }}" class="org-btn org-btn--secondary org-btn--sm">View all applications</a>
            @else
                <h2>No applications yet</h2>
                <p>When volunteers apply for your events, their applications will appear here for review.</p>
                <a href="{{ route('organization.events') }}" class="org-btn org-btn--secondary org-btn--sm">View my events</a>
            @endif
        </div>
    @else
        <div class="table-responsive">
            <table class="table org-table">
                <thead>
                    <tr>
                        <th>Volunteer</th>
                        <th class="d-none d-md-table-cell">Event</th>
                        <th class="d-none d-lg-table-cell">Applied</th>
                        <th class="d-none d-md-table-cell">Status</th>
                        <th class="d-none d-lg-table-cell">Hours</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($applications as $application)
                        @php
                            $vol = $application->volunteer;
                            $volUser = $vol ? $vol->user : null;
                            $volName = $vol ? trim(($vol->first_name ?? '') . ' ' . ($vol->last_name ?? '')) : 'Volunteer';
                            $volInitials = collect(preg_split('/\s+/', trim($volName)))->filter()->take(2)
                                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'VL';
                            $event = $application->event;
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="org-thumb-placeholder rounded-circle" style="width: 38px; height: 38px; font-size: 0.78rem; font-weight: 800; color: var(--org-ink); overflow: hidden; outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px;">
                                        @if($vol && $vol->profile_image)
                                            <img src="{{ asset('storage/' . $vol->profile_image) }}" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                        @else
                                            {{ $volInitials }}
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-truncate" style="color: var(--org-ink); max-width: 220px;">
                                            {{ $volName }}
                                        </div>
                                        @if($volUser)
                                            <div class="text-muted small text-truncate" style="max-width: 220px;">
                                                {{ $volUser->email }}
                                            </div>
                                        @endif
                                        <div class="d-md-none text-muted small mt-1">
                                            {{ $event->event_name ?? 'Event' }} ·
                                            <strong style="color: var(--org-ink);">{{ $application->status === 'cancelled' ? 'Withdrawn' : ucfirst($application->status) }}</strong>
                                            @if($application->status === 'approved')
                                                · <span class="tabular-nums">{{ (int) $application->hours_contributed }} hrs</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="d-none d-md-table-cell">
                                @if($event)
                                    <a href="{{ route('organization.events.edit', $event->event_id) }}"
                                       class="fw-semibold text-decoration-none d-block text-truncate"
                                       style="color: var(--org-ink); max-width: 240px;">
                                        {{ $event->event_name }}
                                    </a>
                                    <span class="text-muted small">
                                        {{ \Carbon\Carbon::parse($event->event_date)->format('M j, Y') }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            <td class="d-none d-lg-table-cell text-muted text-nowrap tabular-nums">
                                {{ \Carbon\Carbon::parse($application->registered_at ?? $application->created_at)->format('M j, Y') }}
                            </td>

                            <td class="d-none d-md-table-cell">
                                @if($application->status === 'approved')
                                    <span class="org-badge org-badge--success">
                                        <i class="fas fa-circle-check" aria-hidden="true"></i> Approved
                                    </span>
                                @elseif($application->status === 'pending')
                                    <span class="org-badge org-badge--warning">
                                        <i class="fas fa-hourglass-half" aria-hidden="true"></i> Pending
                                    </span>
                                @elseif($application->status === 'rejected')
                                    <span class="org-badge org-badge--danger">
                                        <i class="fas fa-circle-xmark" aria-hidden="true"></i> Rejected
                                    </span>
                                @else
                                    <span class="org-badge org-badge--muted">
                                        <i class="fas fa-rotate-left" aria-hidden="true"></i> Withdrawn
                                    </span>
                                @endif
                            </td>

                            <td class="d-none d-lg-table-cell tabular-nums">
                                @if($application->status === 'approved')
                                    <span class="fw-semibold" style="color: var(--org-ink);">
                                        {{ (int) $application->hours_contributed }} {{ Str::plural('hr', (int) $application->hours_contributed) }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex flex-wrap justify-content-end align-items-center gap-1">
                                    @if($application->status === 'pending')
                                        <form method="POST" action="{{ route('organization.applications.update', $application->registration_id) }}" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="org-btn org-btn--teal org-btn--sm">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('organization.applications.update', $application->registration_id) }}" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="org-btn org-btn--danger-outline org-btn--sm">Reject</button>
                                        </form>
                                    @elseif($application->status === 'approved')
                                        <button type="button"
                                                class="org-btn org-btn--secondary org-btn--sm org-btn--icon"
                                                data-bs-toggle="modal"
                                                data-bs-target="#hoursModal"
                                                data-action="{{ route('organization.applications.hours', $application->registration_id) }}"
                                                data-volunteer="{{ $volName }}"
                                                data-event="{{ $event->event_name ?? 'Event' }}"
                                                data-hours="{{ (int) $application->hours_contributed }}">
                                            <i class="far fa-clock" aria-hidden="true"></i>
                                            <span>Log hours</span>
                                        </button>
                                        <form method="POST" action="{{ route('organization.applications.update', $application->registration_id) }}" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="org-btn org-btn--danger-outline org-btn--sm">Reject</button>
                                        </form>
                                    @elseif($application->status === 'rejected')
                                        <form method="POST" action="{{ route('organization.applications.update', $application->registration_id) }}" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="org-btn org-btn--secondary org-btn--sm">Approve</button>
                                        </form>
                                    @endif

                                    @if($volUser)
                                        <a href="{{ route('organization.messages', ['user_id' => $volUser->user_id]) }}"
                                           class="org-btn org-btn--ghost org-btn--sm org-btn--icon"
                                           aria-label="Message {{ $volName }}">
                                            <i class="far fa-envelope" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline">Message</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $applications->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @endif
</section>

{{-- Shared Log Volunteer Hours Modal --}}
<div class="modal fade" id="hoursModal" tabindex="-1" aria-labelledby="hoursModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="hoursForm" action="" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-bold" id="hoursModalLabel">Log Volunteer Hours</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Recording verified hours for <strong id="hoursVolunteerName" style="color: var(--org-ink);"></strong>
                    on <strong id="hoursEventName" style="color: var(--org-ink);"></strong>.
                </p>
                <label for="hoursInput" class="form-label fw-semibold">Hours Contributed</label>
                <input type="number"
                       id="hoursInput"
                       name="hours_contributed"
                       min="0"
                       max="500"
                       step="1"
                       required
                       class="form-control tabular-nums">
                <div class="form-text">Updating hours automatically recalculates the volunteer’s impact totals.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="org-btn org-btn--secondary org-btn--sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="org-btn org-btn--primary org-btn--sm">Save hours</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('hoursModal');
    if (!modalEl) return;

    modalEl.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        if (!trigger) return;
        document.getElementById('hoursForm').action = trigger.getAttribute('data-action') || '';
        document.getElementById('hoursVolunteerName').textContent = trigger.getAttribute('data-volunteer') || 'Volunteer';
        document.getElementById('hoursEventName').textContent = trigger.getAttribute('data-event') || 'Event';
        document.getElementById('hoursInput').value = trigger.getAttribute('data-hours') || '0';
    });
});
</script>
@endpush
