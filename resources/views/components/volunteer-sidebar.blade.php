@php
    $unreadCount = (int) ($volunteerNavCounts['unreadMessages'] ?? 0);
    $mainItems = [
        ['route' => 'volunteer.dashboard', 'icon' => 'fa-house', 'label' => 'Dashboard'],
        ['route' => 'volunteer.events', 'icon' => 'fa-compass', 'label' => 'Browse Events'],
        ['route' => 'volunteer.messages', 'icon' => 'fa-envelope', 'label' => 'Messages', 'badge' => $unreadCount, 'badgeLabel' => 'unread'],
    ];
    $accountItems = [
        ['route' => 'volunteer.profile', 'icon' => 'fa-id-card', 'label' => 'Profile & Skills'],
        ['route' => 'volunteer.account', 'icon' => 'fa-gear', 'label' => 'Account Settings'],
    ];
@endphp

<aside class="offcanvas-lg offcanvas-start vol-sidebar" tabindex="-1" id="volunteerSidebar" aria-label="Volunteer navigation">
    <div class="vol-sidebar__inner">
        <div class="vol-brand">
            <a href="{{ route('volunteer.dashboard') }}">
                <img src="{{ asset('images/Onehelp-white-logo.svg') }}" alt="OneHelp">
                <span class="vol-brand__tag">Volunteer</span>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#volunteerSidebar" aria-label="Close menu"></button>
        </div>

        <div class="vol-nav__label">Explore &amp; Track</div>
        <ul class="vol-nav">
            @foreach($mainItems as $item)
                @php $isActive = request()->routeIs($item['route']); @endphp
                <li>
                    <a href="{{ route($item['route']) }}" class="{{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                        <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                        @if(!empty($item['badge']))
                            <span class="vol-nav__badge">{{ $item['badge'] }}<span class="visually-hidden"> {{ $item['badgeLabel'] }}</span></span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="vol-nav__label mt-2">Account</div>
        <ul class="vol-nav">
            @foreach($accountItems as $item)
                @php $isActive = request()->routeIs($item['route']); @endphp
                <li>
                    <a href="{{ route($item['route']) }}" class="{{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                        <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="vol-sidebar__footer">
            <ul class="vol-nav">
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
