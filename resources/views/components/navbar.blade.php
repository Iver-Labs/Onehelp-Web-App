<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            <img src="{{ asset('images/Onehelp-white-logo.svg') }}" alt="OneHelp" class="navbar-logo">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation" style="background: white;">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('events', 'events.show') ? 'active' : '' }}" href="{{ route('events') }}" @if(request()->routeIs('events', 'events.show')) aria-current="page" @endif>Events</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>About</a>
                </li>

                @auth
                    @php
                        $navUser = auth()->user();
                        [$workspaceRoute, $workspaceIcon, $workspaceLabel, $displayName] = match (true) {
                            $navUser->isVolunteer() => [
                                route('volunteer.dashboard'),
                                'fa-table-columns',
                                'My Dashboard',
                                optional($navUser->volunteer)->full_name ?: $navUser->email,
                            ],
                            $navUser->isOrganization() => [
                                route('organization.dashboard'),
                                'fa-building',
                                'Organizer Portal',
                                optional($navUser->organization)->org_name ?: $navUser->email,
                            ],
                            $navUser->isAdmin() => [
                                route('admin.dashboard'),
                                'fa-shield-halved',
                                'Admin Panel',
                                'Administrator',
                            ],
                            default => [
                                route('home'),
                                'fa-house',
                                'Dashboard',
                                $navUser->email,
                            ],
                        };
                    @endphp

                    <li class="nav-item mt-2 mt-lg-0">
                        <a class="btn btn-dashboard" href="{{ $workspaceRoute }}">
                            <i class="fas {{ $workspaceIcon }}" aria-hidden="true"></i>
                            <span>{{ $workspaceLabel }}</span>
                        </a>
                    </li>

                    {{-- Authenticated User Menu --}}
                    <li class="nav-item dropdown mt-2 mt-lg-0">
                        <a class="nav-link dropdown-toggle navbar-user-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle" aria-hidden="true"></i>
                            <span class="navbar-user-name">{{ $displayName }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            @if($navUser->isVolunteer())
                                <li><a class="dropdown-item" href="{{ route('volunteer.dashboard') }}">
                                    <i class="fas fa-house" aria-hidden="true"></i>My Dashboard
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('volunteer.events') }}">
                                    <i class="fas fa-compass" aria-hidden="true"></i>Browse Events
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('volunteer.messages') }}">
                                    <i class="fas fa-envelope" aria-hidden="true"></i>Messages
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('volunteer.profile') }}">
                                    <i class="fas fa-id-card" aria-hidden="true"></i>Profile &amp; Skills
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('volunteer.account') }}">
                                    <i class="fas fa-gear" aria-hidden="true"></i>Account Settings
                                </a></li>
                            @elseif($navUser->isOrganization())
                                <li><a class="dropdown-item" href="{{ route('organization.dashboard') }}">
                                    <i class="fas fa-building" aria-hidden="true"></i>Organizer Portal
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('organization.events.create') }}">
                                    <i class="fas fa-plus" aria-hidden="true"></i>Create Event
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('organization.applications') }}">
                                    <i class="fas fa-users" aria-hidden="true"></i>Applications
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('organization.messages') }}">
                                    <i class="fas fa-envelope" aria-hidden="true"></i>Messages
                                </a></li>
                            @elseif($navUser->isAdmin())
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                    <i class="fas fa-shield-halved" aria-hidden="true"></i>Admin Panel
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.events') }}">
                                    <i class="fas fa-calendar-days" aria-hidden="true"></i>Manage Events
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.organizations') }}">
                                    <i class="fas fa-building-check" aria-hidden="true"></i>Organizations
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.analytics') }}">
                                    <i class="fas fa-chart-line" aria-hidden="true"></i>Analytics
                                </a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="fas fa-right-from-bracket" aria-hidden="true"></i>Log out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    {{-- Guest User Menu --}}
                    <li class="nav-item mt-2 mt-lg-0">
                        <a class="btn btn-login" href="{{ route('login') }}">Login</a>
                    </li>
                    <li class="nav-item mt-2 mt-lg-0">
                        <a class="btn btn-signup" href="{{ route('register') }}">Sign Up</a>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
