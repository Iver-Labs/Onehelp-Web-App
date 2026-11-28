@extends('layouts.admin-app')

@section('title', 'Manage Organizations')
@section('page-title', 'Organization Management')

@php
    $tabs = [
        'all' => ['label' => 'All', 'value' => null],
        'verified' => ['label' => 'Verified', 'value' => 'verified'],
        'pending' => ['label' => 'Pending review', 'value' => 'pending'],
        'unverified' => ['label' => 'Not verified', 'value' => 'unverified'],
    ];

    // Query string helpers: keep the current filters, reset to page 1
    $baseQuery = array_filter(['state' => $state, 'org_type' => $orgType, 'search' => $search, 'sort' => $sort, 'dir' => $dir], fn ($v) => filled($v));
    $urlWith = fn (array $changes) => route('admin.organizations', array_filter(array_merge($baseQuery, $changes), fn ($v) => filled($v)));
    $sortLink = function (string $column) use ($sort, $dir, $urlWith) {
        $nextDir = $sort === $column ? ($dir === 'asc' ? 'desc' : 'asc') : ($column === 'name' ? 'asc' : 'desc');
        return $urlWith(['sort' => $column, 'dir' => $nextDir]);
    };
    $ariaSort = fn (string $column) => $sort === $column ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none';
    $sortIcon = fn (string $column) => $sort !== $column ? 'fa-sort' : ($dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down');

    $initials = function (string $name) {
        $words = preg_split('/[\s@._-]+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        return mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2)))) ?: '?';
    };
    // Verified / has a pending request / never requested
    $verification = function ($org) {
        if ($org->is_verified) {
            return ['key' => 'verified', 'label' => 'Verified', 'icon' => 'fa-circle-check'];
        }
        if ($org->pending_verifications_count > 0) {
            return ['key' => 'pending', 'label' => 'Pending review', 'icon' => 'fa-hourglass-half'];
        }
        return ['key' => 'unverified', 'label' => 'Not verified', 'icon' => 'fa-circle-minus'];
    };
    $hasFilters = filled($search) || filled($orgType);
@endphp

@section('content')
<section class="card al" aria-labelledby="orgsHeading">
    {{-- Header --}}
    <div class="al-head">
        <div>
            <h2 class="al-title" id="orgsHeading">Organizations</h2>
            <p class="al-sub">
                @if($organizations->total() > 0)
                    Showing {{ $organizations->firstItem() }}–{{ $organizations->lastItem() }} of {{ $organizations->total() }} {{ \Illuminate\Support\Str::plural('organization', $organizations->total()) }}
                @else
                    No organizations to show
                @endif
            </p>
        </div>
        @if($counts['pending'] > 0)
            <a href="{{ route('admin.verifications') }}" class="btn btn-outline-secondary al-btn">
                <i class="fas fa-hourglass-half" aria-hidden="true"></i> Review {{ $counts['pending'] }} pending
            </a>
        @endif
    </div>

    {{-- Verification tabs with counts --}}
    <nav class="al-tabs" aria-label="Verification status">
        @foreach($tabs as $key => $tab)
            @php $active = $state === $tab['value']; @endphp
            <a href="{{ $urlWith(['state' => $tab['value'], 'page' => null]) }}" class="al-tab {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>
                {{ $tab['label'] }}
                <span class="al-tab__count {{ $key === 'pending' && $counts['pending'] > 0 ? 'is-warning' : '' }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Toolbar --}}
    <form method="GET" action="{{ route('admin.organizations') }}" class="al-toolbar" role="search">
        @if($state)<input type="hidden" name="state" value="{{ $state }}">@endif
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <div class="al-search">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <label for="orgSearch" class="visually-hidden">Search organizations</label>
            <input type="search" id="orgSearch" name="search" class="form-control" placeholder="Search name, contact or email" value="{{ $search }}">
        </div>
        @if($orgTypes->isNotEmpty())
            <label for="orgType" class="visually-hidden">Organization type</label>
            <select id="orgType" name="org_type" class="form-select al-status" data-autosubmit>
                <option value="">Any type</option>
                @foreach($orgTypes as $t)
                    <option value="{{ $t }}" @selected($orgType === $t)>{{ $t }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="btn btn-primary al-btn">Apply</button>
        @if($hasFilters)
            <a href="{{ $urlWith(['search' => null, 'org_type' => null, 'page' => null]) }}" class="al-clear">Clear</a>
        @endif
    </form>

    {{-- Table --}}
    @if($organizations->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover al-table">
                <thead>
                    <tr>
                        <th scope="col" aria-sort="{{ $ariaSort('name') }}">
                            <a href="{{ $sortLink('name') }}" class="al-sort">Organization <i class="fas {{ $sortIcon('name') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="d-none d-md-table-cell">Type</th>
                        <th scope="col" class="d-none d-md-table-cell">Verification</th>
                        <th scope="col" class="d-none d-sm-table-cell" aria-sort="{{ $ariaSort('events') }}">
                            <a href="{{ $sortLink('events') }}" class="al-sort">Events <i class="fas {{ $sortIcon('events') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="d-none d-lg-table-cell" aria-sort="{{ $ariaSort('joined') }}">
                            <a href="{{ $sortLink('joined') }}" class="al-sort">Joined <i class="fas {{ $sortIcon('joined') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($organizations as $org)
                        @php
                            $email = $org->user->email ?? null;
                            $v = $verification($org);
                            $logo = $org->logo_image ? asset('storage/' . $org->logo_image) : null;
                            $key = 'org-' . $org->organization_id;
                        @endphp
                        <tr>
                            <td>
                                <div class="al-user">
                                    <span class="al-avatar al-avatar--organization" aria-hidden="true">
                                        @if($logo)<img src="{{ $logo }}" alt="">@else{{ $initials($org->org_name) }}@endif
                                    </span>
                                    <div class="al-user__text">
                                        <button type="button" class="al-user__name" data-drawer="{{ $key }}">{{ $org->org_name }}</button>
                                        <div class="al-user__email al-truncate" @if($email) title="{{ $email }}" @endif>{{ $email ?? 'No login account' }}</div>
                                        <div class="al-user__meta d-md-none">
                                            @if($org->org_type)<span class="al-role al-role--neutral">{{ $org->org_type }}</span>@endif
                                            <span class="al-verify al-verify--{{ $v['key'] }}"><i class="fas {{ $v['icon'] }}" aria-hidden="true"></i> {{ $v['label'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                @if($org->org_type)
                                    <span class="al-role al-role--neutral">{{ $org->org_type }}</span>
                                @else
                                    <span class="al-muted">—</span>
                                @endif
                            </td>
                            <td class="d-none d-md-table-cell">
                                <span class="al-verify al-verify--{{ $v['key'] }}"><i class="fas {{ $v['icon'] }}" aria-hidden="true"></i> {{ $v['label'] }}</span>
                            </td>
                            <td class="d-none d-sm-table-cell">
                                <div class="al-num">{{ $org->events_count }}</div>
                                <div class="al-muted al-small">{{ $org->upcoming_events_count }} upcoming</div>
                            </td>
                            <td class="d-none d-lg-table-cell al-muted">
                                @if($org->created_at)
                                    <time datetime="{{ $org->created_at->toDateString() }}">{{ $org->created_at->format('M j, Y') }}</time>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button type="button" class="al-more" data-bs-toggle="dropdown" aria-expanded="false"
                                            data-bs-popper-config='{"strategy":"fixed"}'
                                            aria-label="Actions for {{ $org->org_name }}">
                                        <i class="fas fa-ellipsis" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end al-menu">
                                        <li>
                                            <button type="button" class="dropdown-item" data-drawer="{{ $key }}">
                                                <i class="far fa-id-card" aria-hidden="true"></i> View profile
                                            </button>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('reports.organization.summary', $org->organization_id) }}">
                                                <i class="far fa-file-pdf" aria-hidden="true"></i> Download report (PDF)
                                            </a>
                                        </li>
                                        @if($v['key'] === 'pending')
                                            <li>
                                                <a class="dropdown-item" href="{{ route('admin.verifications') }}">
                                                    <i class="fas fa-hourglass-half" aria-hidden="true"></i> Review verification
                                                </a>
                                            </li>
                                        @endif
                                        @if($email)
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item" href="{{ route('admin.users', ['search' => $email]) }}">
                                                    <i class="far fa-user" aria-hidden="true"></i> View user account
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                </div>

                                {{-- Profile drawer content, copied into the shared drawer on demand --}}
                                <template id="drawer-tpl-{{ $key }}">
                                    <div class="al-profile">
                                        <div class="al-profile__head">
                                            <span class="al-avatar al-avatar--lg al-avatar--organization" aria-hidden="true">
                                                @if($logo)<img src="{{ $logo }}" alt="">@else{{ $initials($org->org_name) }}@endif
                                            </span>
                                            <div>
                                                <div class="al-profile__name">{{ $org->org_name }}</div>
                                                <div class="al-user__email">{{ $email ?? 'No login account' }}</div>
                                                <div class="al-profile__chips">
                                                    @if($org->org_type)<span class="al-role al-role--neutral">{{ $org->org_type }}</span>@endif
                                                    <span class="al-verify al-verify--{{ $v['key'] }}"><i class="fas {{ $v['icon'] }}" aria-hidden="true"></i> {{ $v['label'] }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <h3 class="al-profile__section">Activity</h3>
                                        <div class="al-stats">
                                            <div><strong>{{ $org->events_count }}</strong><span>Events</span></div>
                                            <div><strong>{{ $org->upcoming_events_count }}</strong><span>Upcoming</span></div>
                                            <div><strong>{{ $org->event_registrations_count }}</strong><span>Applications</span></div>
                                        </div>

                                        <h3 class="al-profile__section">Details</h3>
                                        <dl class="al-dl">
                                            @if($org->contact_person)<div><dt>Contact</dt><dd>{{ $org->contact_person }}</dd></div>@endif
                                            @if($org->phone)<div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $org->phone) }}">{{ $org->phone }}</a></dd></div>@endif
                                            @if($org->address)<div><dt>Address</dt><dd>{{ $org->address }}</dd></div>@endif
                                            @if($org->registration_number)<div><dt>Registration no.</dt><dd>{{ $org->registration_number }}</dd></div>@endif
                                            @if($org->founded_year)<div><dt>Founded</dt><dd>{{ $org->founded_year }}</dd></div>@endif
                                            @if((float) $org->rating > 0)<div><dt>Rating</dt><dd>{{ number_format((float) $org->rating, 1) }} / 5</dd></div>@endif
                                            <div><dt>Joined</dt><dd>{{ $org->created_at ? $org->created_at->format('M j, Y') : '—' }}</dd></div>
                                            @if($org->is_verified && $org->verified_at)<div><dt>Verified on</dt><dd>{{ $org->verified_at->format('M j, Y') }}</dd></div>@endif
                                        </dl>
                                        @if($org->description)<p class="al-profile__bio">{{ $org->description }}</p>@endif

                                        <div class="al-profile__actions">
                                            <a href="{{ route('reports.organization.summary', $org->organization_id) }}" class="btn btn-outline-secondary al-btn">
                                                <i class="far fa-file-pdf" aria-hidden="true"></i> Download report
                                            </a>
                                            @if($v['key'] === 'pending')
                                                <a href="{{ route('admin.verifications') }}" class="btn btn-primary al-btn">Review verification</a>
                                            @endif
                                            @if($email)
                                                <a href="{{ route('admin.users', ['search' => $email]) }}" class="btn btn-outline-secondary al-btn">View user account</a>
                                            @endif
                                        </div>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($organizations->hasPages())
            <nav class="al-pagination" aria-label="Organizations pages">
                {{ $organizations->links('pagination::bootstrap-5') }}
            </nav>
        @endif
    @else
        <div class="al-empty">
            <span class="al-empty__icon" aria-hidden="true"><i class="fas fa-building-circle-xmark"></i></span>
            @if($hasFilters)
                <h3>No organizations match your filters</h3>
                <p>Try a different name, contact, email or type.</p>
                <a href="{{ $urlWith(['search' => null, 'org_type' => null, 'page' => null]) }}" class="btn btn-outline-secondary al-btn">Clear filters</a>
            @elseif($state)
                <h3>No organizations here</h3>
                <p>Nothing is {{ strtolower($tabs[$state]['label']) }} right now.</p>
            @else
                <h3>No organizations yet</h3>
                <p>Organizations will appear here once they register.</p>
            @endif
        </div>
    @endif
</section>

@include('admin.partials.list-drawer', ['drawerTitle' => 'Organization profile'])
@endsection

@push('styles')
    @include('admin.partials.list-styles')
@endpush
