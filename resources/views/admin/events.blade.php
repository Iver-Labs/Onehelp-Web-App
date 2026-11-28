@extends('layouts.admin-app')

@section('title', 'Manage Events')
@section('page-title', 'Event Management')

@php
    $tabs = [
        'all' => ['label' => 'All', 'value' => null],
        'upcoming' => ['label' => 'Upcoming', 'value' => 'upcoming'],
        'past' => ['label' => 'Past', 'value' => 'past'],
        'cancelled' => ['label' => 'Cancelled', 'value' => 'cancelled'],
    ];

    // Query string helpers: preserve active filters, reset to page 1
    $baseQuery = array_filter([
        'state' => $state,
        'org' => $orgId,
        'category' => $category,
        'search' => $search,
        'sort' => $sort,
        'dir' => $dir,
    ], fn ($v) => filled($v));

    $urlWith = fn (array $changes) => route('admin.events', array_filter(array_merge($baseQuery, $changes), fn ($v) => filled($v)));

    $sortLink = function (string $column) use ($sort, $dir, $urlWith) {
        $nextDir = $sort === $column ? ($dir === 'asc' ? 'desc' : 'asc') : ($column === 'name' ? 'asc' : 'desc');
        return $urlWith(['sort' => $column, 'dir' => $nextDir, 'page' => null]);
    };
    $ariaSort = fn (string $column) => $sort === $column ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none';
    $sortIcon = fn (string $column) => $sort !== $column ? 'fa-sort' : ($dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down');

    $today = \Carbon\Carbon::today();
    $eventState = function ($event) use ($today) {
        if ($event->status === 'cancelled') {
            return ['key' => 'cancelled', 'label' => 'Cancelled', 'icon' => 'fa-ban'];
        }
        $day = \Carbon\Carbon::parse($event->event_date)->startOfDay();
        if ($day->lt($today)) {
            return ['key' => 'past', 'label' => 'Past', 'icon' => 'fa-clock-rotate-left'];
        }
        return ['key' => 'upcoming', 'label' => 'Upcoming', 'icon' => 'fa-calendar-check'];
    };

    $formatTime = function (?string $time): ?string {
        if (!filled($time)) return null;
        try {
            return \Carbon\Carbon::parse($time)->format('g:i A');
        } catch (\Throwable $e) {
            return $time;
        }
    };

    $hasFilters = filled($search) || filled($orgId) || filled($category);
@endphp

@section('content')
<section class="card al" aria-labelledby="eventsHeading">
    {{-- Header --}}
    <div class="al-head">
        <div>
            <h2 class="al-title" id="eventsHeading">Events</h2>
            <p class="al-sub">
                @if($events->total() > 0)
                    Showing {{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }} {{ \Illuminate\Support\Str::plural('event', $events->total()) }}
                @else
                    No events to show
                @endif
            </p>
        </div>
        <a href="{{ route('reports.export.events') }}" class="btn btn-outline-secondary al-btn al-btn--icon">
            <i class="fas fa-file-excel" aria-hidden="true"></i> Export Excel
        </a>
    </div>

    {{-- Schedule tabs with counts --}}
    <nav class="al-tabs" aria-label="Event schedule status">
        @foreach($tabs as $key => $tab)
            @php $active = $state === $tab['value']; @endphp
            <a href="{{ $urlWith(['state' => $tab['value'], 'page' => null]) }}" class="al-tab {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>
                {{ $tab['label'] }}
                <span class="al-tab__count">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Toolbar --}}
    <form method="GET" action="{{ route('admin.events') }}" class="al-toolbar" role="search">
        @if($state)<input type="hidden" name="state" value="{{ $state }}">@endif
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <div class="al-search">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <label for="eventSearch" class="visually-hidden">Search events</label>
            <input type="search" id="eventSearch" name="search" class="form-control" placeholder="Search event, organization or location" value="{{ $search }}">
        </div>
        @if($organizationsList->isNotEmpty())
            <label for="eventOrg" class="visually-hidden">Filter by organization</label>
            <select id="eventOrg" name="org" class="form-select al-status ev-filter-select" data-autosubmit>
                <option value="">All organizations</option>
                @foreach($organizationsList as $orgOpt)
                    <option value="{{ $orgOpt->organization_id }}" @selected($orgId === (int) $orgOpt->organization_id)>{{ $orgOpt->org_name }}</option>
                @endforeach
            </select>
        @endif
        @if($categories->isNotEmpty())
            <label for="eventCategory" class="visually-hidden">Filter by category</label>
            <select id="eventCategory" name="category" class="form-select al-status ev-filter-select" data-autosubmit>
                <option value="">All categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="btn btn-primary al-btn">Apply</button>
        @if($hasFilters)
            <a href="{{ $urlWith(['search' => null, 'org' => null, 'category' => null, 'page' => null]) }}" class="al-clear">Clear</a>
        @endif
    </form>

    {{-- Table --}}
    @if($events->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover al-table">
                <thead>
                    <tr>
                        <th scope="col" aria-sort="{{ $ariaSort('name') }}">
                            <a href="{{ $sortLink('name') }}" class="al-sort">Event <i class="fas {{ $sortIcon('name') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="d-none d-xl-table-cell">Organization</th>
                        <th scope="col" class="d-none d-sm-table-cell" aria-sort="{{ $ariaSort('date') }}">
                            <a href="{{ $sortLink('date') }}" class="al-sort">Date <i class="fas {{ $sortIcon('date') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="d-none d-md-table-cell" aria-sort="{{ $ariaSort('signups') }}">
                            <a href="{{ $sortLink('signups') }}" class="al-sort">Sign-ups <i class="fas {{ $sortIcon('signups') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="d-none d-xl-table-cell">Status</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($events as $event)
                        @php
                            $st = $eventState($event);
                            $day = \Carbon\Carbon::parse($event->event_date)->startOfDay();
                            $daysDiff = (int) $today->diffInDays($day, false);
                            $dateNote = match (true) {
                                $daysDiff === 0 => 'Today',
                                $daysDiff === 1 => 'Tomorrow',
                                $daysDiff > 1 => "In {$daysDiff} days",
                                $daysDiff === -1 => 'Yesterday',
                                default => abs($daysDiff) . ' days ago',
                            };
                            $startFormatted = $formatTime($event->start_time);
                            $endFormatted = $formatTime($event->end_time);
                            $timeRange = trim(implode(' – ', array_filter([$startFormatted, $endFormatted])));

                            $orgName = $event->organization?->org_name;
                            $imgPath = $event->primaryImage?->image_url ?? $event->images->first()?->image_url;
                            $imgUrl = $imgPath ? asset($imgPath) : null;

                            $reg = (int) $event->registered_count;
                            $max = (int) $event->max_volunteers;
                            $pct = $max > 0 ? min(100, (int) round(($reg / $max) * 100)) : 0;
                            $fillTone = $max > 0 && $reg >= $max
                                ? 'full'
                                : ($st['key'] === 'upcoming' && $daysDiff <= 14 && $max > 0 && $reg * 4 < $max ? 'low' : 'ok');

                            $key = 'event-' . $event->event_id;
                        @endphp
                        <tr class="{{ $st['key'] === 'cancelled' ? 'is-inactive' : '' }}">
                            <td>
                                <div class="ev-item">
                                    <span class="ev-thumb" aria-hidden="true">
                                        @if($imgUrl)
                                            <img src="{{ $imgUrl }}" alt="" loading="lazy">
                                        @else
                                            <i class="fas fa-calendar-days"></i>
                                        @endif
                                    </span>
                                    <div class="al-user__text">
                                        <button type="button" class="al-user__name" data-drawer="{{ $key }}">{{ $event->event_name }}</button>
                                        <div class="ev-loc al-truncate" title="{{ $event->location }}">{{ $event->location }}</div>
                                        @if($orgName)
                                            <div class="ev-org-inline d-xl-none al-truncate" title="{{ $orgName }}">{{ $orgName }}</div>
                                        @endif
                                        <div class="al-user__meta d-xl-none">
                                            <span class="al-muted d-sm-none">{{ $day->format('M j, Y') }}</span>
                                            <span class="al-muted al-num d-md-none">{{ $reg }} / {{ $max }} signed up</span>
                                            <span class="ev-state ev-state--{{ $st['key'] }}"><i class="fas {{ $st['icon'] }}" aria-hidden="true"></i> {{ $st['label'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-xl-table-cell">
                                @if($orgName)
                                    <div class="ev-org-name">{{ $orgName }}</div>
                                @else
                                    <span class="al-muted">—</span>
                                @endif
                                @if($event->category)
                                    <div class="mt-1"><span class="al-role al-role--neutral">{{ $event->category }}</span></div>
                                @endif
                            </td>
                            <td class="d-none d-sm-table-cell text-nowrap">
                                <time datetime="{{ $day->toDateString() }}" class="al-num">{{ $day->format('M j, Y') }}</time>
                                <div class="al-muted al-small">{{ $dateNote }}</div>
                            </td>
                            <td class="d-none d-md-table-cell ev-fill-cell">
                                <div class="ev-fill-head">
                                    <span class="al-num">{{ $reg }} / {{ $max }}</span>
                                    @if($fillTone === 'low')
                                        <span class="ev-chip ev-chip--warn"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i> Low</span>
                                    @elseif($fillTone === 'full')
                                        <span class="ev-chip ev-chip--good"><i class="fas fa-check" aria-hidden="true"></i> Full</span>
                                    @endif
                                </div>
                                <div class="ev-fill" role="progressbar" aria-label="Sign-ups for {{ $event->event_name }}" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ $reg }}">
                                    <span class="ev-fill__bar ev-fill__bar--{{ $fillTone }}" style="width: {{ $pct }}%"></span>
                                </div>
                            </td>
                            <td class="d-none d-xl-table-cell">
                                <span class="ev-state ev-state--{{ $st['key'] }}">
                                    <i class="fas {{ $st['icon'] }}" aria-hidden="true"></i> {{ $st['label'] }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button type="button" class="al-more" data-bs-toggle="dropdown" aria-expanded="false"
                                            data-bs-popper-config='{"strategy":"fixed"}'
                                            aria-label="Actions for {{ $event->event_name }}">
                                        <i class="fas fa-ellipsis" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end al-menu">
                                        <li>
                                            <button type="button" class="dropdown-item" data-drawer="{{ $key }}">
                                                <i class="far fa-rectangle-list" aria-hidden="true"></i> View details
                                            </button>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('events.show', $event->event_id) }}">
                                                <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> View public page
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('reports.event.participation', $event->event_id) }}">
                                                <i class="far fa-file-pdf" aria-hidden="true"></i> Participation report (PDF)
                                            </a>
                                        </li>
                                        @if($orgName)
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item" href="{{ route('admin.organizations', ['search' => $orgName]) }}">
                                                    <i class="far fa-building" aria-hidden="true"></i> View organization
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                </div>

                                {{-- Event drawer template --}}
                                <template id="drawer-tpl-{{ $key }}">
                                    <div class="al-profile">
                                        @if($imgUrl)
                                            <div class="ev-cover">
                                                <img src="{{ $imgUrl }}" alt="{{ $event->event_name }}">
                                            </div>
                                        @endif
                                        <div class="ev-drawer-head">
                                            <div class="al-profile__name">{{ $event->event_name }}</div>
                                            @if($orgName)
                                                <div class="al-user__email">{{ $orgName }}</div>
                                            @endif
                                            <div class="al-profile__chips">
                                                <span class="ev-state ev-state--{{ $st['key'] }}">
                                                    <i class="fas {{ $st['icon'] }}" aria-hidden="true"></i> {{ $st['label'] }}
                                                </span>
                                                @if($event->category)
                                                    <span class="al-role al-role--neutral">{{ $event->category }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <h3 class="al-profile__section">Sign-ups</h3>
                                        <div class="al-stats">
                                            <div><strong>{{ $reg }}/{{ $max }}</strong><span>Registered</span></div>
                                            <div><strong>{{ $event->approved_registrations_count }}</strong><span>Approved</span></div>
                                            <div><strong>{{ $event->pending_registrations_count }}</strong><span>Pending</span></div>
                                        </div>

                                        <h3 class="al-profile__section">Details</h3>
                                        <dl class="al-dl">
                                            <div><dt>Date</dt><dd>{{ $day->format('F j, Y') }}</dd></div>
                                            @if($timeRange !== '')<div><dt>Time</dt><dd>{{ $timeRange }}</dd></div>@endif
                                            <div><dt>Location</dt><dd>{{ $event->location }}</dd></div>
                                            @if($event->category)<div><dt>Category</dt><dd>{{ $event->category }}</dd></div>@endif
                                            <div><dt>Created</dt><dd>{{ $event->created_at ? $event->created_at->format('M j, Y') : '—' }}</dd></div>
                                        </dl>

                                        @if($event->description)
                                            <h3 class="al-profile__section">Description</h3>
                                            <p class="al-profile__bio mt-0">{{ $event->description }}</p>
                                        @endif
                                        @if($event->long_description && $event->long_description !== $event->description)
                                            <p class="al-profile__bio">{{ $event->long_description }}</p>
                                        @endif

                                        <div class="al-profile__actions">
                                            <a href="{{ route('reports.event.participation', $event->event_id) }}" class="btn btn-outline-secondary al-btn al-btn--icon">
                                                <i class="far fa-file-pdf" aria-hidden="true"></i> Download report
                                            </a>
                                            <a href="{{ route('events.show', $event->event_id) }}" class="btn btn-primary al-btn">View public page</a>
                                        </div>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($events->hasPages())
            <nav class="al-pagination" aria-label="Events pages">
                {{ $events->links('pagination::bootstrap-5') }}
            </nav>
        @endif
    @else
        <div class="al-empty">
            <span class="al-empty__icon" aria-hidden="true"><i class="fas fa-calendar-xmark"></i></span>
            @if($hasFilters)
                <h3>No events match your filters</h3>
                <p>Try a different event name, organization, location or category.</p>
                <a href="{{ $urlWith(['search' => null, 'org' => null, 'category' => null, 'page' => null]) }}" class="btn btn-outline-secondary al-btn">Clear filters</a>
            @elseif($state)
                <h3>No {{ strtolower($tabs[$state]['label']) }} events</h3>
                <p>There are no {{ strtolower($tabs[$state]['label']) }} events right now.</p>
            @else
                <h3>No events yet</h3>
                <p>Events will appear here once organizations publish them.</p>
            @endif
        </div>
    @endif
</section>

@include('admin.partials.list-drawer', ['drawerTitle' => 'Event details'])
@endsection

@push('styles')
    @include('admin.partials.list-styles')
    <style>
        .ev-filter-select { max-width: 15rem; }

        .ev-item { display: flex; align-items: flex-start; gap: .75rem; min-width: 0; }
        .ev-item .al-user__text { min-width: 0; flex: 1; }
        .ev-thumb {
            flex: none; width: 44px; height: 44px; border-radius: 10px;
            display: grid; place-items: center; overflow: hidden;
            background: var(--ad-teal-soft); color: var(--ad-teal); font-size: 1rem;
        }
        .ev-thumb img {
            width: 100%; height: 100%; object-fit: cover;
            outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px; border-radius: inherit;
        }
        .al-table tr.is-inactive .ev-thumb,
        .al-table tr.is-inactive .al-user__name { opacity: .6; }

        .ev-loc { font-size: .82rem; color: var(--ad-muted); max-width: 20rem; }
        .ev-org-inline { font-size: .8rem; color: var(--ad-ink); font-weight: 500; margin-top: .15rem; max-width: 18rem; }
        .ev-org-name { font-size: .88rem; font-weight: 600; color: var(--ad-text); }

        /* Schedule status: icon + label, never color alone */
        .ev-state { display: inline-flex; align-items: center; gap: .4rem; font-size: .86rem; font-weight: 600; white-space: nowrap; }
        .ev-state i { font-size: .82rem; }
        .ev-state--upcoming { color: #1C6152; }
        .ev-state--past { color: #5B6B73; }
        .ev-state--cancelled { color: #B23A2A; }

        /* Sign-up capacity meter */
        .ev-fill-cell { min-width: 128px; }
        .ev-fill-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .35rem; font-size: .85rem; white-space: nowrap; }
        .ev-fill { height: 6px; background: #E6EEF0; border-radius: 999px; overflow: hidden; }
        .ev-fill__bar { display: block; height: 100%; border-radius: inherit; background: var(--ad-teal); }
        .ev-fill__bar--low { background: #D99A1B; }
        .ev-fill__bar--full { background: #1C6152; }
        .ev-chip { display: inline-flex; align-items: center; gap: .25rem; padding: 0 .45rem; border-radius: 999px; font-size: .7rem; font-weight: 700; white-space: nowrap; }
        .ev-chip--warn { background: #FFF1D6; color: #8A5A00; }
        .ev-chip--good { background: #DDF3EC; color: #1C6152; }

        /* Drawer cover */
        .ev-cover { aspect-ratio: 16 / 9; border-radius: 12px; overflow: hidden; background: var(--ad-bg); margin-bottom: 1rem; }
        .ev-cover img {
            width: 100%; height: 100%; object-fit: cover;
            outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px; border-radius: inherit;
        }
        .ev-drawer-head { margin-bottom: .25rem; }

        @media (max-width: 1199.98px) {
            .ev-loc, .ev-org-inline { max-width: 14rem; }
        }
        @media (max-width: 575.98px) {
            .al-tab { padding: .75rem .5rem; font-size: .86rem; gap: .35rem; }
            .ev-thumb { width: 40px; height: 40px; }
            .ev-filter-select { max-width: none; }
            .ev-loc, .ev-org-inline { max-width: calc(100vw - 12.5rem); }
        }
    </style>
@endpush
