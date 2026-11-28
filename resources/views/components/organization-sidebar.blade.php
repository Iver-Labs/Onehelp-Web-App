@php
    $orgUser = auth()->user();
    $orgRecord = $orgShellOrganization ?? optional($orgUser)->organization;
    $orgName = $orgRecord->org_name ?? 'Organization';
    $pendingApps = (int) ($orgNavCounts['pendingApplications'] ?? ($pendingCount ?? 0));
    $unreadMessages = (int) ($orgNavCounts['unreadMessages'] ?? ($orgUser ? $orgUser->unreadMessagesCount() : 0));

    $orgInitials = collect(preg_split('/\s+/', trim($orgName)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'OG';

    $workspaceItems = [
        [
            'route' => 'organization.dashboard',
            'activePattern' => ['organization.dashboard'],
            'icon' => 'fa-house',
            'label' => 'Dashboard Overview',
        ],
        [
            'route' => 'organization.events',
            'activePattern' => ['organization.events', 'organization.events.edit'],
            'icon' => 'fa-calendar-days',
            'label' => 'My Events',
        ],
        [
            'route' => 'organization.events.create',
            'activePattern' => ['organization.events.create'],
            'icon' => 'fa-plus-circle',
            'label' => 'Post Event',
        ],
        [
            'route' => 'organization.applications',
            'activePattern' => ['organization.applications'],
            'icon' => 'fa-clipboard-check',
            'label' => 'Manage Applications',
            'badge' => $pendingApps,
            'badgeLabel' => 'pending',
        ],
        [
            'route' => 'organization.messages',
            'activePattern' => ['organization.messages'],
            'icon' => 'fa-envelope',
            'label' => 'Messages',
            'badge' => $unreadMessages,
            'badgeLabel' => 'unread',
        ],
        [
            'route' => 'organization.analytics',
            'activePattern' => ['organization.analytics'],
            'icon' => 'fa-chart-line',
            'label' => 'Analytics & Impact',
        ],
    ];

    $accountItems = [
        [
            'route' => 'organization.profile',
            'activePattern' => ['organization.profile'],
            'icon' => 'fa-building',
            'label' => 'Profile & Settings',
        ],
    ];
@endphp

<aside class="offcanvas-lg offcanvas-start org-sidebar" tabindex="-1" id="orgSidebar" aria-label="Organization navigation">
    <div class="org-sidebar__inner">
        <div class="org-brand">
            <a href="{{ route('organization.dashboard') }}">
                <img src="{{ asset('images/Onehelp-white-logo.svg') }}" alt="OneHelp">
                <span class="org-brand__tag">Organizer</span>
            </a>
            <button type="button"
                    class="btn-close btn-close-white d-lg-none"
                    data-bs-dismiss="offcanvas"
                    data-bs-target="#orgSidebar"
                    aria-label="Close navigation"></button>
        </div>

        <div class="org-sidebar-orgcard">
            <div class="org-sidebar-orgcard__avatar">
                @if($orgRecord && $orgRecord->logo_image)
                    <img src="{{ asset('storage/' . $orgRecord->logo_image) }}" alt="">
                @else
                    {{ $orgInitials }}
                @endif
            </div>
            <div class="org-sidebar-orgcard__meta">
                <p class="org-sidebar-orgcard__name" title="{{ $orgName }}">{{ $orgName }}</p>
                <p class="org-sidebar-orgcard__role">
                    @if($orgRecord && $orgRecord->is_verified)
                        <i class="fas fa-circle-check" aria-hidden="true" style="color: #6EE7B7;"></i>
                        <span>Verified organization</span>
                    @else
                        <i class="fas fa-clock" aria-hidden="true" style="color: var(--org-accent);"></i>
                        <span>Pending verification</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="org-nav__label">Workspace</div>
        <ul class="org-nav">
            @foreach($workspaceItems as $item)
                @php $isActive = request()->routeIs(...$item['activePattern']); @endphp
                <li>
                    <a href="{{ route($item['route']) }}"
                       class="{{ $isActive ? 'active' : '' }}"
                       @if($isActive) aria-current="page" @endif>
                        <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                        @if(!empty($item['badge']))
                            <span class="org-nav__badge">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}<span class="visually-hidden"> {{ $item['badgeLabel'] }}</span>
                            </span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="org-nav__label mt-2">Organization</div>
        <ul class="org-nav">
            @foreach($accountItems as $item)
                @php $isActive = request()->routeIs(...$item['activePattern']); @endphp
                <li>
                    <a href="{{ route($item['route']) }}"
                       class="{{ $isActive ? 'active' : '' }}"
                       @if($isActive) aria-current="page" @endif>
                        <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="org-sidebar__footer">
            <ul class="org-nav">
                <li>
                    <a href="{{ route('home') }}">
                        <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        <span>View public site</span>
                    </a>
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit">
                            <i class="fas fa-right-from-bracket" aria-hidden="true"></i>
                            <span>Log out</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</aside>
