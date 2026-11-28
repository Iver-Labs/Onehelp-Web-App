<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') - OneHelp</title>
    @include('partials.favicon')

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('partials.typography')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            /* Brand */
            --primary-teal: #90C7D0;
            --dark-teal: #2C7A6E;
            --accent-yellow: #F4D58D;
            --navy: #1A4D5E;
            /* Admin UI */
            --ad-ink: #1B3C53;
            --ad-text: #22323A;
            --ad-muted: #5B6B73;
            --ad-line: #E1E8EB;
            --ad-bg: #F3F6F7;
            --ad-surface: #FFFFFF;
            --ad-teal: #2C7A6E;
            --ad-teal-soft: #E3F1F3;
            --ad-sidebar-w: 264px;
            --ad-radius: 14px;
            --ad-shadow: 0 1px 2px rgba(16, 40, 56, .04), 0 6px 18px rgba(16, 40, 56, .05);
        }

        body {
            background: var(--ad-bg);
            color: var(--ad-text);
        }

        a { color: var(--ad-teal); }
        :focus-visible { outline: 3px solid var(--ad-teal); outline-offset: 2px; }

        /* ================= Sidebar ================= */
        .admin-sidebar {
            --bs-offcanvas-width: 280px;
            --bs-offcanvas-bg: var(--ad-ink);
            color: #fff;
        }
        .admin-sidebar__inner {
            display: flex;
            flex-direction: column;
            height: 100%;
            background: var(--ad-ink);
            padding: 1.25rem .85rem 1rem;
            overflow-y: auto;
        }
        .admin-brand {
            display: flex; align-items: center; justify-content: space-between; gap: .5rem;
            padding: 0 .6rem 1.25rem;
            margin-bottom: .75rem;
            border-bottom: 1px solid rgba(255, 255, 255, .1);
        }
        .admin-brand a { display: flex; align-items: center; gap: .6rem; text-decoration: none; color: #fff; }
        .admin-brand img { height: 30px; width: auto; }
        .admin-brand__tag {
            font-size: .65rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase;
            color: var(--ad-ink); background: var(--accent-yellow);
            padding: .15rem .45rem; border-radius: 6px;
        }
        .admin-nav__label {
            font-size: .68rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;
            color: rgba(255, 255, 255, .5);
            padding: .75rem .75rem .4rem;
        }
        .admin-nav { list-style: none; margin: 0; padding: 0; display: grid; gap: .15rem; }
        .admin-nav a {
            position: relative;
            display: flex; align-items: center; gap: .8rem;
            padding: .65rem .75rem;
            border-radius: 10px;
            color: rgba(255, 255, 255, .78);
            text-decoration: none;
            font-weight: 500; font-size: .95rem;
            transition: background-color .15s ease, color .15s ease;
        }
        .admin-nav a i { width: 1.15rem; text-align: center; font-size: .95rem; opacity: .9; }
        .admin-nav a.active { background: rgba(255, 255, 255, .12); color: #fff; font-weight: 600; }
        .admin-nav a.active::before {
            content: ""; position: absolute; left: -.85rem; top: .5rem; bottom: .5rem;
            width: 4px; border-radius: 0 4px 4px 0; background: var(--accent-yellow);
        }
        .admin-nav a:focus-visible { outline-color: var(--accent-yellow); }
        .admin-nav__badge {
            margin-left: auto;
            min-width: 1.5rem; padding: .05rem .45rem;
            border-radius: 999px;
            background: var(--accent-yellow); color: var(--ad-ink);
            font-size: .72rem; font-weight: 800; text-align: center;
        }
        .admin-sidebar__footer { margin-top: auto; padding-top: 1rem; border-top: 1px solid rgba(255, 255, 255, .1); }

        @media (min-width: 992px) {
            .admin-sidebar {
                position: fixed; top: 0; bottom: 0; left: 0;
                width: var(--ad-sidebar-w);
                z-index: 1030;
            }
            .admin-shell { margin-left: var(--ad-sidebar-w); }
        }

        /* ================= Top bar ================= */
        .admin-topbar {
            position: sticky; top: 0; z-index: 1020;
            display: flex; align-items: center; gap: 1rem;
            background: rgba(255, 255, 255, .92);
            backdrop-filter: saturate(1.4) blur(8px);
            border-bottom: 1px solid var(--ad-line);
            padding: .8rem 2rem;
            min-height: 68px;
        }
        .admin-topbar__menu {
            display: inline-grid; place-items: center;
            width: 40px; height: 40px; border-radius: 10px;
            border: 1px solid var(--ad-line); background: #fff; color: var(--ad-ink);
        }
        .admin-topbar__titles { min-width: 0; }
        .admin-crumbs { list-style: none; display: flex; gap: .35rem; margin: 0; padding: 0; font-size: .78rem; color: var(--ad-muted); }
        .admin-crumbs li + li::before { content: "›"; margin-right: .35rem; }
        .admin-crumbs a { color: var(--ad-muted); text-decoration: none; }
        .admin-topbar h1 {
            margin: 0; font-size: 1.3rem; font-weight: 800; color: var(--ad-ink);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .admin-user { margin-left: auto; }
        .admin-user__toggle {
            display: flex; align-items: center; gap: .65rem;
            background: transparent; border: 1px solid transparent; border-radius: 999px;
            padding: .25rem .5rem .25rem .25rem; color: var(--ad-text);
        }
        .admin-user__toggle[aria-expanded="true"] { background: var(--ad-bg); border-color: var(--ad-line); }
        .admin-avatar {
            width: 38px; height: 38px; border-radius: 50%;
            display: grid; place-items: center;
            background: var(--accent-yellow); color: var(--ad-ink);
            font-weight: 800; font-size: .95rem;
            border: 2px solid var(--ad-ink);
        }
        .admin-user__name { display: flex; flex-direction: column; line-height: 1.15; text-align: left; }
        .admin-user__name strong { font-size: .9rem; }
        .admin-user__name small { font-size: .75rem; color: var(--ad-muted); }
        .admin-user .dropdown-menu { border-radius: 14px; border-color: var(--ad-line); box-shadow: 0 12px 32px rgba(16, 40, 56, .14); padding: 6px; min-width: 230px; }
        .admin-user .dropdown-item { border-radius: 8px; padding: .55rem .75rem; display: flex; align-items: center; gap: .6rem; color: var(--ad-text); }
        .admin-user .dropdown-item:focus-visible { background: var(--ad-teal-soft); color: var(--ad-ink); }
        

        /* ================= Main ================= */
        .main-content { padding: 1.75rem 2rem 3rem; max-width: 1600px; }

        @media (max-width: 991.98px) {
            .admin-topbar { padding: .7rem 1rem; }
            .main-content { padding: 1.25rem 1rem 2.5rem; }
        }

        /* ================= Shared components (used by every admin page) ================= */
        .card {
            border: 1px solid var(--ad-line);
            border-radius: var(--ad-radius);
            box-shadow: var(--ad-shadow);
            margin-bottom: 1.5rem;
            background: var(--ad-surface);
        }
        .card-header {
            background: var(--ad-surface) !important;
            border-bottom: 1px solid var(--ad-line);
            padding: 1rem 1.25rem;
            border-radius: var(--ad-radius) var(--ad-radius) 0 0 !important;
        }
        .card-header h5, .card-header .h5 { font-size: 1rem; font-weight: 700; color: var(--ad-ink); }
        .card-body { padding: 1.25rem; }

        .table { --bs-table-hover-bg: #F5F9FA; margin-bottom: 0; color: var(--ad-text); }
        .table > thead th, .table > thead.table-light th {
            background: #F7FAFB;
            color: var(--ad-muted);
            font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
            border-bottom: 1px solid var(--ad-line);
            padding: .75rem 1rem;
            white-space: nowrap;
        }
        .table > tbody td { padding: .8rem 1rem; vertical-align: middle; border-color: #EEF2F4; }
        .table-responsive { background: var(--ad-surface); border-radius: 12px; }

        .btn { border-radius: 10px; font-weight: 600; }
        .btn-primary {
            --bs-btn-bg: var(--ad-teal); --bs-btn-border-color: var(--ad-teal);
            --bs-btn-hover-bg: #23665C; --bs-btn-hover-border-color: #23665C;
            --bs-btn-active-bg: #1D564E; --bs-btn-active-border-color: #1D564E;
            --bs-btn-focus-shadow-rgb: 44, 122, 110;
        }
        .btn-outline-primary {
            --bs-btn-color: var(--ad-teal); --bs-btn-border-color: var(--ad-teal);
            --bs-btn-hover-bg: var(--ad-teal); --bs-btn-hover-border-color: var(--ad-teal);
            --bs-btn-active-bg: #23665C; --bs-btn-active-border-color: #23665C;
        }
        .btn-sm { padding: .35rem .7rem; font-size: .8rem; border-radius: 8px; }

        .form-control, .form-select { border-radius: 10px; border-color: #D3DEE2; min-height: 40px; }
        .form-control:focus, .form-select:focus { border-color: var(--ad-teal); box-shadow: 0 0 0 .2rem rgba(44, 122, 110, .15); }

        .badge { font-weight: 600; border-radius: 999px; padding: .4em .7em; font-size: .75rem; }
        .alert { border-radius: 12px; border: 0; }

        .pagination { gap: .3rem; }
        .page-link { border-radius: 8px !important; color: var(--ad-ink); border-color: var(--ad-line); font-weight: 600; }
        .page-item.active .page-link { background: var(--ad-ink); border-color: var(--ad-ink); }

        /* Legacy stat cards (kept for any page that still uses them) */
        .stat-card {
            background: var(--ad-surface); border: 1px solid var(--ad-line); border-radius: var(--ad-radius);
            padding: 1.25rem; box-shadow: var(--ad-shadow); margin-bottom: 1.25rem;
        }
        .stat-icon {
            width: 44px; height: 44px; border-radius: 12px;
            display: grid; place-items: center; font-size: 1.1rem; margin-bottom: .75rem;
            background: var(--ad-teal-soft); color: var(--ad-teal);
        }

        /* Hover styling only on pointers that can hover (no stuck states after a tap) */
        @media (hover: hover) {
            a:hover { color: var(--ad-ink); }
            .admin-nav a:hover { background: rgba(255, 255, 255, .07); color: #fff; }
            .admin-crumbs a:hover { color: var(--ad-ink); text-decoration: underline; }
            .admin-user__toggle:hover { background: var(--ad-bg); border-color: var(--ad-line); }
            .admin-user .dropdown-item:hover { background: var(--ad-teal-soft); color: var(--ad-ink); }
            .admin-user .dropdown-item.text-danger:hover { background: #FBE1DD; color: #9A3324 !important; }
        }

        /* Press feedback: buttons scale to 0.96 (never when disabled), motion-safe only */
        @media (prefers-reduced-motion: no-preference) {
            .btn, .admin-topbar__menu, .admin-user__toggle {
                transition: color .15s ease-in-out, background-color .15s ease-in-out, border-color .15s ease-in-out, box-shadow .15s ease-in-out, scale .15s ease-out;
            }
            .btn:not(:disabled):not(.disabled):active,
            .admin-topbar__menu:active,
            .admin-user__toggle:active { scale: 0.96; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; scroll-behavior: auto !important; }
        }
    </style>

    @stack('styles')
</head>
<body>
    @php
        $adminUser = auth()->user();
        $adminEmail = $adminUser->email ?? '';
        $adminInitial = mb_strtoupper(mb_substr($adminEmail, 0, 1)) ?: 'A';
        $navItems = [
            ['route' => 'admin.dashboard', 'icon' => 'fa-gauge-high', 'label' => 'Dashboard'],
            ['route' => 'admin.users', 'icon' => 'fa-users', 'label' => 'Users'],
            ['route' => 'admin.organizations', 'icon' => 'fa-building', 'label' => 'Organizations'],
            ['route' => 'admin.events', 'icon' => 'fa-calendar-days', 'label' => 'Events'],
            ['route' => 'admin.verifications', 'icon' => 'fa-circle-check', 'label' => 'Verifications', 'badge' => $adminNavCounts['verifications'] ?? 0, 'badgeLabel' => 'pending'],
            ['route' => 'admin.analytics', 'icon' => 'fa-chart-line', 'label' => 'Analytics'],
        ];
    @endphp

    <!-- Sidebar: fixed on desktop, slide-out menu below 992px -->
    <aside class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar" aria-label="Admin navigation">
        <div class="admin-sidebar__inner">
            <div class="admin-brand">
                <a href="{{ route('admin.dashboard') }}">
                    <img src="{{ asset('images/Onehelp-white-logo.svg') }}" alt="OneHelp">
                    <span class="admin-brand__tag">Admin</span>
                </a>
                <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close menu"></button>
            </div>

            <div class="admin-nav__label">Manage</div>
            <ul class="admin-nav">
                @foreach($navItems as $item)
                    @php $isActive = request()->routeIs($item['route']); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}" class="{{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                            <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $item['label'] }}</span>
                            @if(!empty($item['badge']))
                                <span class="admin-nav__badge">{{ $item['badge'] }}<span class="visually-hidden"> {{ $item['badgeLabel'] }}</span></span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="admin-sidebar__footer">
                <ul class="admin-nav">
                    <li>
                        <a href="{{ route('home') }}">
                            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                            <span>View public site</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </aside>

    <div class="admin-shell">
        <!-- Top bar -->
        <header class="admin-topbar">
            <button class="admin-topbar__menu d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open menu">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </button>

            <div class="admin-topbar__titles">
                <nav aria-label="Breadcrumb">
                    <ol class="admin-crumbs">
                        <li><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                        <li aria-current="page">@yield('page-title', 'Dashboard')</li>
                    </ol>
                </nav>
                <h1>@yield('page-title', 'Dashboard')</h1>
            </div>

            <div class="dropdown admin-user">
                <button class="admin-user__toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                    <span class="admin-avatar" aria-hidden="true">{{ $adminInitial }}</span>
                    <span class="admin-user__name d-none d-md-flex">
                        <strong>Administrator</strong>
                        <small>{{ $adminEmail }}</small>
                    </span>
                    <i class="fas fa-chevron-down small text-muted d-none d-md-inline" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="px-3 py-2 d-md-none">
                        <div class="fw-bold">Administrator</div>
                        <div class="small text-muted text-truncate">{{ $adminEmail }}</div>
                    </li>
                    <li class="d-md-none"><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('home') }}"><i class="fas fa-globe" aria-hidden="true"></i> View public site</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.analytics') }}"><i class="fas fa-chart-line" aria-hidden="true"></i> Analytics</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Log out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content" id="main">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2" aria-hidden="true"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2" aria-hidden="true"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>

    @stack('scripts')
</body>
</html>
