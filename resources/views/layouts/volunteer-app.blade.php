<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Volunteer Dashboard - OneHelp')</title>
    @include('partials.favicon')

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('partials.typography')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --vol-ink: #1B3C53;
            --vol-text: #22323A;
            --vol-muted: #56656D;
            --vol-line: #DCE6EA;
            --vol-bg: #F4F8F9;
            --vol-surface: #FFFFFF;
            --vol-teal: #2C7A6E;
            --vol-teal-soft: #E3F1F3;
            --vol-accent: #F4D58D;
            --vol-sidebar-w: 256px;
            --vol-radius: 14px;
            --vol-shadow: 0 1px 2px rgba(16, 40, 56, .04), 0 6px 18px rgba(16, 40, 56, .05);
        }

        body {
            background: var(--vol-bg);
            color: var(--vol-text);
            overflow-x: hidden;
        }

        a { color: var(--vol-teal); }
        :focus-visible { outline: 3px solid var(--vol-teal); outline-offset: 2px; }

        /* ================= Sidebar ================= */
        .vol-sidebar {
            --bs-offcanvas-width: 280px;
            --bs-offcanvas-bg: var(--vol-ink);
            color: #fff;
        }
        .vol-sidebar__inner {
            display: flex;
            flex-direction: column;
            height: 100%;
            background: var(--vol-ink);
            padding: 1.25rem .85rem 1rem;
            overflow-y: auto;
            overscroll-behavior: contain;
        }
        .vol-brand {
            display: flex; align-items: center; justify-content: space-between; gap: .5rem;
            padding: 0 .6rem 1.25rem;
            margin-bottom: .75rem;
            border-bottom: 1px solid rgba(255, 255, 255, .1);
        }
        .vol-brand a { display: flex; align-items: center; gap: .6rem; text-decoration: none; color: #fff; }
        .vol-brand img { height: 30px; width: auto; }
        .vol-brand__tag {
            font-size: .62rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase;
            color: var(--vol-ink); background: var(--vol-accent);
            padding: .15rem .45rem; border-radius: 6px;
        }
        .vol-nav__label {
            font-size: .68rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;
            color: rgba(255, 255, 255, .55);
            padding: .75rem .75rem .4rem;
        }
        .vol-nav { list-style: none; margin: 0; padding: 0; display: grid; gap: .15rem; }
        .vol-nav a,
        .vol-nav button {
            position: relative;
            width: 100%;
            display: flex; align-items: center; gap: .8rem;
            padding: .65rem .75rem;
            border: 0; background: transparent; text-align: left;
            border-radius: 10px;
            color: rgba(255, 255, 255, .82);
            text-decoration: none;
            font-weight: 500; font-size: .95rem;
            cursor: pointer;
            transition: background-color .15s ease, color .15s ease;
        }
        .vol-nav a i,
        .vol-nav button i { width: 1.15rem; text-align: center; font-size: .95rem; opacity: .9; }
        .vol-nav a.active { background: rgba(255, 255, 255, .13); color: #fff; font-weight: 600; }
        .vol-nav a.active::before {
            content: ""; position: absolute; left: -.85rem; top: .5rem; bottom: .5rem;
            width: 4px; border-radius: 0 4px 4px 0; background: var(--vol-accent);
        }
        .vol-nav a:focus-visible,
        .vol-nav button:focus-visible { outline-color: var(--vol-accent); }
        .vol-nav__badge {
            margin-left: auto;
            min-width: 1.5rem; padding: .05rem .45rem;
            border-radius: 999px;
            background: var(--vol-accent); color: var(--vol-ink);
            font-size: .72rem; font-weight: 800; text-align: center;
            font-variant-numeric: tabular-nums;
        }
        .vol-sidebar__footer {
            margin-top: auto;
            padding-top: .85rem;
            border-top: 1px solid rgba(255, 255, 255, .1);
        }

        @media (min-width: 992px) {
            .vol-sidebar {
                position: fixed; top: 0; bottom: 0; left: 0;
                width: var(--vol-sidebar-w);
                z-index: 1030;
            }
            .vol-shell { margin-left: var(--vol-sidebar-w); }
        }

        /* ================= Top bar ================= */
        .vol-topbar {
            position: sticky; top: 0; z-index: 1020;
            display: flex; align-items: center; gap: 1rem;
            background: rgba(255, 255, 255, .94);
            backdrop-filter: saturate(1.4) blur(8px);
            border-bottom: 1px solid var(--vol-line);
            padding: .8rem 2rem;
            min-height: 68px;
        }
        .vol-topbar__menu {
            display: inline-grid; place-items: center;
            width: 40px; height: 40px; border-radius: 10px;
            border: 1px solid var(--vol-line); background: #fff; color: var(--vol-ink);
        }
        .vol-topbar__titles { min-width: 0; }
        .vol-crumbs { list-style: none; display: flex; gap: .35rem; margin: 0; padding: 0; font-size: .78rem; color: var(--vol-muted); }
        .vol-crumbs li + li::before { content: "›"; margin-right: .35rem; }
        .vol-crumbs a { color: var(--vol-muted); text-decoration: none; }
        .vol-topbar h1 {
            margin: 0; font-size: 1.3rem; font-weight: 800; color: var(--vol-ink);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .vol-topbar__actions { margin-left: auto; display: flex; align-items: center; gap: .75rem; }

        .vol-user__toggle {
            display: flex; align-items: center; gap: .65rem;
            background: transparent; border: 1px solid transparent; border-radius: 999px;
            padding: .25rem .5rem .25rem .25rem; color: var(--vol-text);
        }
        .vol-user__toggle[aria-expanded="true"] { background: var(--vol-bg); border-color: var(--vol-line); }
        .vol-avatar {
            width: 38px; height: 38px; border-radius: 50%; flex: none; overflow: hidden;
            display: grid; place-items: center;
            background: var(--vol-accent); color: var(--vol-ink);
            font-weight: 800; font-size: .9rem;
            border: 2px solid var(--vol-ink);
        }
        .vol-avatar img { width: 100%; height: 100%; object-fit: cover; outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px; border-radius: inherit; }
        .vol-user__name { display: flex; flex-direction: column; line-height: 1.15; text-align: left; }
        .vol-user__name strong { font-size: .9rem; color: var(--vol-ink); }
        .vol-user__name small { font-size: .75rem; color: var(--vol-muted); }

        .vol-menu {
            border-radius: 14px; border-color: var(--vol-line);
            box-shadow: 0 12px 32px rgba(16, 40, 56, .14);
            padding: 6px; min-width: 230px;
            overscroll-behavior: contain;
        }
        .vol-menu .dropdown-item {
            border-radius: 8px; padding: .55rem .75rem;
            display: flex; align-items: center; gap: .6rem;
            color: var(--vol-text); font-size: .9rem;
            transition: background-color .15s ease, color .15s ease;
        }
        .vol-menu .dropdown-item i { width: 1rem; text-align: center; color: var(--vol-muted); }
        .vol-menu .dropdown-item:focus-visible { background: var(--vol-teal-soft); color: var(--vol-ink); outline: none; }

        /* ================= Main ================= */
        .main-content { padding: 1.75rem 2rem 3rem; max-width: 1440px; }

        @media (max-width: 991.98px) {
            .vol-topbar { padding: .7rem 1rem; }
            .main-content { padding: 1.25rem 1rem 2.5rem; }
        }

        /* ================= Shared components ================= */
        .card {
            border: 1px solid var(--vol-line);
            border-radius: var(--vol-radius);
            box-shadow: var(--vol-shadow);
            margin-bottom: 1.5rem;
            background: var(--vol-surface);
        }
        .card-header {
            background: var(--vol-surface) !important;
            border-bottom: 1px solid var(--vol-line);
            padding: 1rem 1.25rem;
            border-radius: var(--vol-radius) var(--vol-radius) 0 0 !important;
        }
        .card-header h2, .card-header h5 { font-size: 1.02rem; font-weight: 800; color: var(--vol-ink); margin: 0; }
        .card-body { padding: 1.25rem; }

        .btn { border-radius: 10px; font-weight: 600; }
        .vol-btn { min-height: 40px; display: inline-flex; align-items: center; justify-content: center; gap: .45rem; }
        .vol-btn--icon { padding-inline-start: 14px; padding-inline-end: 16px; }
        .btn-primary {
            --bs-btn-bg: var(--vol-teal); --bs-btn-border-color: var(--vol-teal);
            --bs-btn-hover-bg: #23665C; --bs-btn-hover-border-color: #23665C;
            --bs-btn-active-bg: #1D564E; --bs-btn-active-border-color: #1D564E;
            --bs-btn-focus-shadow-rgb: 44, 122, 110;
        }
        .btn-outline-secondary.vol-btn {
            --bs-btn-color: var(--vol-ink); --bs-btn-border-color: #D3DEE2; --bs-btn-bg: #fff;
            --bs-btn-hover-bg: var(--vol-bg); --bs-btn-hover-color: var(--vol-ink); --bs-btn-hover-border-color: var(--vol-ink);
            --bs-btn-active-bg: var(--vol-bg); --bs-btn-active-color: var(--vol-ink);
        }

        .form-control, .form-select { border-radius: 10px; border-color: #CFDCE0; min-height: 40px; color: var(--vol-text); }
        .form-control:focus, .form-select:focus { border-color: var(--vol-teal); box-shadow: 0 0 0 .2rem rgba(44, 122, 110, .15); }

        .alert { border-radius: 12px; border: 0; }
        .alert-success { background: #DDF3EC; color: #1C6152; }
        .alert-danger { background: #FBE1DD; color: #9A3324; }

        .vol-modal { border: 0; border-radius: 18px; }
        .vol-modal .modal-header { border-bottom: 1px solid var(--vol-line); padding: 1.15rem 1.5rem; }
        .vol-modal .modal-title { font-size: 1.12rem; font-weight: 800; color: var(--vol-ink); }
        .vol-modal .modal-body { padding: 1.25rem 1.5rem; overscroll-behavior: contain; }
        .vol-modal .modal-footer { border-top: 0; padding: 0 1.5rem 1.25rem; gap: .5rem; }
        .vol-modal .modal-footer > * { margin: 0; }

        .vol-empty { text-align: center; padding: 2.5rem 1.25rem; color: var(--vol-muted); }
        .vol-empty__icon {
            width: 52px; height: 52px; border-radius: 50%;
            display: inline-grid; place-items: center;
            background: var(--vol-bg); color: var(--vol-muted); font-size: 1.2rem; margin-bottom: .75rem;
        }
        .vol-empty h3, .vol-empty h6 { font-weight: 800; color: var(--vol-ink); margin-bottom: .25rem; }
        .vol-empty p { font-size: .9rem; margin: 0 auto 1rem; max-width: 24rem; }

        .pagination { gap: .3rem; }
        .page-link { border-radius: 8px !important; color: var(--vol-ink); border-color: var(--vol-line); font-weight: 600; }
        .page-item.active .page-link { background: var(--vol-ink); border-color: var(--vol-ink); }

        @media (hover: hover) {
            a:hover { color: var(--vol-ink); }
            .vol-nav a:hover, .vol-nav button:hover { background: rgba(255, 255, 255, .08); color: #fff; }
            .vol-crumbs a:hover { color: var(--vol-ink); text-decoration: underline; }
            .vol-user__toggle:hover { background: var(--vol-bg); border-color: var(--vol-line); }
            .vol-menu .dropdown-item:hover { background: var(--vol-teal-soft); color: var(--vol-ink); }
            .vol-menu .dropdown-item.text-danger:hover { background: #FBE1DD; color: #9A3324 !important; }
        }

        @media (prefers-reduced-motion: no-preference) {
            .btn, .vol-topbar__menu, .vol-user__toggle {
                transition: color .15s ease-in-out, background-color .15s ease-in-out, border-color .15s ease-in-out, box-shadow .15s ease-in-out, scale .15s ease-out;
            }
            .btn:not(:disabled):not(.disabled):active,
            .vol-topbar__menu:active,
            .vol-user__toggle:active { scale: 0.96; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; scroll-behavior: auto !important; }
        }
    </style>

    @stack('styles')
</head>
<body>
    @php
        $authUser = auth()->user();
        $vol = $authUser->volunteer;
        $volName = $vol ? $vol->full_name : 'Volunteer';
        $volInitials = collect(preg_split('/\s+/', trim($volName)))->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'V';
        $volPhoto = $vol && $vol->profile_image ? asset('storage/' . $vol->profile_image) : null;
    @endphp

    @include('components.volunteer-sidebar')

    <div class="vol-shell">
        <header class="vol-topbar">
            <button class="vol-topbar__menu d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#volunteerSidebar" aria-controls="volunteerSidebar" aria-label="Open menu">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </button>

            <div class="vol-topbar__titles">
                <nav aria-label="Breadcrumb">
                    <ol class="vol-crumbs">
                        <li><a href="{{ route('volunteer.dashboard') }}">Volunteer</a></li>
                        <li aria-current="page">@yield('page-title', 'Dashboard')</li>
                    </ol>
                </nav>
                <h1>@yield('page-title', 'Dashboard')</h1>
            </div>

            <div class="vol-topbar__actions">
                @if(!request()->routeIs('volunteer.events', 'volunteer.dashboard'))
                    <a href="{{ route('volunteer.events') }}" class="btn btn-primary vol-btn vol-btn--icon d-none d-sm-inline-flex">
                        <i class="fas fa-compass" aria-hidden="true"></i> Browse events
                    </a>
                @endif

                <div class="dropdown">
                    <button class="vol-user__toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                        <span class="vol-avatar" aria-hidden="true">
                            @if($volPhoto)
                                <img src="{{ $volPhoto }}" alt="">
                            @else
                                {{ $volInitials }}
                            @endif
                        </span>
                        <span class="vol-user__name d-none d-md-flex">
                            <strong>{{ $volName }}</strong>
                            <small>{{ $authUser->email }}</small>
                        </span>
                        <i class="fas fa-chevron-down small text-muted d-none d-md-inline" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end vol-menu">
                        <li class="px-3 py-2 d-md-none">
                            <div class="fw-bold">{{ $volName }}</div>
                            <div class="small text-muted text-truncate">{{ $authUser->email }}</div>
                        </li>
                        <li class="d-md-none"><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('volunteer.profile') }}"><i class="far fa-id-card" aria-hidden="true"></i> Profile &amp; Skills</a></li>
                        <li><a class="dropdown-item" href="{{ route('volunteer.account') }}"><i class="fas fa-gear" aria-hidden="true"></i> Account Settings</a></li>
                        <li><a class="dropdown-item" href="{{ route('home') }}"><i class="fas fa-globe" aria-hidden="true"></i> View public site</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Log out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="main-content" id="main">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="status">
                    <i class="fas fa-circle-check" aria-hidden="true"></i>
                    <div class="flex-grow-1">{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                    <div class="flex-grow-1">{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="{{ $cspNonce ?? '' }}">
        document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
            el.addEventListener('change', function () {
                if (el.form) {
                    el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
