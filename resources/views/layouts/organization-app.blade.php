<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Organization Portal - OneHelp')</title>
    @include('partials.favicon')

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('partials.typography')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --org-ink: #1B3C53;
            --org-text: #22323A;
            --org-muted: #56656D;
            --org-line: #DCE6EA;
            --org-bg: #F4F8F9;
            --org-surface: #FFFFFF;
            --org-teal: #2C7A6E;
            --org-teal-soft: #E3F1F3;
            --org-accent: #F4D58D;
            --org-coral: #C0563C;
            --org-sidebar-w: 256px;
            --org-radius: 14px;
            --org-shadow:
                0px 0px 0px 1px oklch(0 0 0 / 0.06),
                0px 1px 2px -1px oklch(0 0 0 / 0.06),
                0px 4px 12px 0px oklch(0 0 0 / 0.04);
            --org-shadow-hover:
                0px 0px 0px 1px oklch(0 0 0 / 0.1),
                0px 2px 4px -1px oklch(0 0 0 / 0.08),
                0px 8px 20px 0px oklch(0 0 0 / 0.06);
        }

        body {
            background: var(--org-bg);
            color: var(--org-text);
            overflow-x: hidden;
        }

        a {
            color: var(--org-teal);
        }

        :focus-visible {
            outline: 3px solid var(--org-teal);
            outline-offset: 2px;
        }

        /* ================= Sidebar ================= */
        .org-sidebar {
            --bs-offcanvas-width: 280px;
            --bs-offcanvas-bg: var(--org-ink);
            color: #fff;
        }

        .org-sidebar__inner {
            display: flex;
            flex-direction: column;
            height: 100%;
            background: var(--org-ink);
            padding: 1.25rem 0.85rem 1rem;
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .org-brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0 0.6rem 1.15rem;
            margin-bottom: 0.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .org-brand a {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            text-decoration: none;
            color: #fff;
        }

        .org-brand img {
            height: 30px;
            width: auto;
            display: block;
        }

        .org-brand__tag {
            font-size: 0.62rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--org-ink);
            background: var(--org-accent);
            padding: 0.16rem 0.45rem;
            border-radius: 6px;
        }

        .org-sidebar-orgcard {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.65rem 0.7rem;
            margin-bottom: 0.6rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .org-sidebar-orgcard__avatar {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            display: grid;
            place-items: center;
            flex-shrink: 0;
            overflow: hidden;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--org-accent);
        }

        .org-sidebar-orgcard__avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .org-sidebar-orgcard__meta {
            min-width: 0;
        }

        .org-sidebar-orgcard__name {
            font-size: 0.85rem;
            font-weight: 700;
            color: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin: 0;
            line-height: 1.25;
        }

        .org-sidebar-orgcard__role {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.68);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .org-nav__label {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.55);
            padding: 0.75rem 0.75rem 0.4rem;
        }

        .org-nav {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 0.15rem;
        }

        .org-nav a,
        .org-nav button {
            position: relative;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.62rem 0.75rem;
            border: 0;
            background: transparent;
            text-align: left;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.84);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.93rem;
            cursor: pointer;
            transition-property: background-color, color;
            transition-duration: 150ms;
            transition-timing-function: ease-out;
        }

        .org-nav a i,
        .org-nav button i {
            width: 1.15rem;
            text-align: center;
            font-size: 0.92rem;
            opacity: 0.9;
        }

        @media (hover: hover) {
            .org-nav a:hover,
            .org-nav button:hover {
                background: rgba(255, 255, 255, 0.08);
                color: #fff;
            }
        }

        .org-nav a.active {
            background: rgba(255, 255, 255, 0.14);
            color: #fff;
            font-weight: 600;
        }

        .org-nav a.active::before {
            content: "";
            position: absolute;
            left: -0.85rem;
            top: 0.5rem;
            bottom: 0.5rem;
            width: 4px;
            border-radius: 0 4px 4px 0;
            background: var(--org-accent);
        }

        .org-nav a:focus-visible,
        .org-nav button:focus-visible {
            outline-color: var(--org-accent);
        }

        .org-nav__badge {
            margin-left: auto;
            min-width: 1.45rem;
            padding: 0.08rem 0.45rem;
            border-radius: 999px;
            background: var(--org-accent);
            color: var(--org-ink);
            font-size: 0.72rem;
            font-weight: 800;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }

        .org-sidebar__footer {
            margin-top: auto;
            padding-top: 0.85rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        @media (min-width: 992px) {
            .org-sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                width: var(--org-sidebar-w);
                z-index: 1030;
            }

            .org-shell {
                margin-left: var(--org-sidebar-w);
            }
        }

        /* ================= Top bar (mobile/tablet) ================= */
        .org-topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: rgba(244, 248, 249, 0.94);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--org-line);
        }

        .org-topbar__left {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            min-width: 0;
        }

        .org-topbar__title {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--org-ink);
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .org-icon-btn {
            display: inline-grid;
            place-items: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--org-line);
            background: #fff;
            color: var(--org-ink);
            cursor: pointer;
            flex-shrink: 0;
            -webkit-tap-highlight-color: transparent;
            transition-property: background-color, border-color, scale;
            transition-duration: 150ms;
            transition-timing-function: ease-out;
        }

        /* ================= Main workspace container ================= */
        .org-main {
            padding: clamp(1.25rem, 2.5vw, 2rem);
            max-width: 1380px;
            width: 100%;
            margin: 0 auto;
        }

        /* ================= Shared header & avatars ================= */
        .org-page-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .org-page-head__left {
            display: flex;
            align-items: center;
            gap: 0.95rem;
            min-width: 0;
        }

        .org-avatar {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: var(--org-teal-soft);
            color: var(--org-ink);
            display: grid;
            place-items: center;
            font-size: 1.25rem;
            font-weight: 800;
            flex-shrink: 0;
            overflow: hidden;
            outline: 1px solid oklch(0 0 0 / 0.1);
            outline-offset: -1px;
        }

        .org-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .org-page-title {
            font-size: clamp(1.35rem, 2.2vw, 1.75rem);
            font-weight: 800;
            color: var(--org-ink);
            margin: 0;
            line-height: 1.2;
            text-wrap: balance;
        }

        .org-page-sub {
            font-size: 0.9rem;
            color: var(--org-muted);
            margin: 0.2rem 0 0;
        }

        .org-page-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.65rem;
        }

        /* ================= Cards & Surfaces ================= */
        .org-card {
            background: var(--org-surface);
            border: 1px solid transparent;
            border-radius: var(--org-radius);
            box-shadow: var(--org-shadow);
            overflow: hidden;
        }

        .org-card__head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 1.05rem 1.25rem;
            border-bottom: 1px solid var(--org-line);
        }

        .org-card__title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--org-ink);
            margin: 0;
        }

        .org-card__sub {
            font-size: 0.82rem;
            color: var(--org-muted);
            margin: 0.15rem 0 0;
        }

        .org-card__body {
            padding: 1.25rem;
        }

        /* ================= Buttons ================= */
        .org-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.56rem 1rem;
            border-radius: 10px;
            border: 1px solid transparent;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            -webkit-tap-highlight-color: transparent;
            transition-property: background-color, border-color, color, box-shadow, scale;
            transition-duration: 150ms;
            transition-timing-function: ease-out;
        }

        .org-btn--icon {
            padding-inline-start: 0.85rem;
            padding-inline-end: 1rem;
        }

        .org-btn--sm {
            padding: 0.42rem 0.75rem;
            font-size: 0.8rem;
            border-radius: 8px;
        }

        .org-btn--sm.org-btn--icon {
            padding-inline-start: 0.65rem;
            padding-inline-end: 0.78rem;
        }

        .org-btn--primary {
            background: var(--org-ink);
            color: #fff;
        }

        .org-btn--teal {
            background: var(--org-teal);
            color: #fff;
        }

        .org-btn--accent {
            background: var(--org-accent);
            color: var(--org-ink);
            font-weight: 700;
        }

        .org-btn--secondary {
            background: #fff;
            color: var(--org-ink);
            border-color: var(--org-line);
        }

        .org-btn--ghost {
            background: transparent;
            color: var(--org-ink);
        }

        .org-btn--danger {
            background: #B91C1C;
            color: #fff;
        }

        .org-btn--danger-outline {
            background: #fff;
            color: #B91C1C;
            border-color: #FECACA;
        }

        .org-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        @media (hover: hover) {
            .org-btn--primary:not(:disabled):hover { background: #142D40; color: #fff; }
            .org-btn--teal:not(:disabled):hover { background: #226056; color: #fff; }
            .org-btn--accent:not(:disabled):hover { background: #EBC163; color: var(--org-ink); }
            .org-btn--secondary:not(:disabled):hover { background: #F4F8F9; border-color: #B8CDD2; color: var(--org-ink); }
            .org-btn--ghost:not(:disabled):hover { background: #E8F1F4; color: var(--org-ink); }
            .org-btn--danger:not(:disabled):hover { background: #991B1B; color: #fff; }
            .org-btn--danger-outline:not(:disabled):hover { background: #FEF2F2; border-color: #FCA5A5; color: #991B1B; }
            .org-icon-btn:not(:disabled):hover { background: #F4F8F9; border-color: #B8CDD2; }
        }

        @media (prefers-reduced-motion: no-preference) {
            .org-btn:not(:disabled):active,
            .org-icon-btn:not(:disabled):active {
                scale: 0.96;
            }
        }

        /* ================= KPI Strip ================= */
        .org-stat {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            background: #fff;
            border: 1px solid transparent;
            border-radius: var(--org-radius);
            padding: 1.05rem 1.15rem;
            box-shadow: var(--org-shadow);
            text-decoration: none;
            color: inherit;
            height: 100%;
            transition-property: box-shadow, translate;
            transition-duration: 150ms;
            transition-timing-function: ease-out;
        }

        @media (hover: hover) {
            a.org-stat:hover {
                box-shadow: var(--org-shadow-hover);
                color: inherit;
            }
        }

        @media (hover: hover) and (prefers-reduced-motion: no-preference) {
            a.org-stat:hover {
                translate: 0 -2px;
            }
        }

        .org-stat__icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .org-stat__icon--navy { background: #E4EEF3; color: #1B3C53; }
        .org-stat__icon--teal { background: #DCF2EC; color: #1D5F55; }
        .org-stat__icon--amber { background: #FEF3D1; color: #8A5A10; }
        .org-stat__icon--slate { background: #EEF2F5; color: #3D5260; }

        .org-stat__val {
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--org-ink);
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
            margin: 0;
        }

        .org-stat__lbl {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--org-muted);
            margin: 0.15rem 0 0;
        }

        /* ================= Badges & Pills ================= */
        .org-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.24rem 0.62rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
        }

        .org-badge--success { background: #DCFCE7; color: #166534; }
        .org-badge--warning { background: #FEF3C7; color: #92400E; }
        .org-badge--danger  { background: #FEE2E2; color: #991B1B; }
        .org-badge--info    { background: #E0F2FE; color: #075985; }
        .org-badge--muted   { background: #EEF2F5; color: #475569; }
        .org-badge--teal    { background: #DCF2EC; color: #1D5F55; }

        /* ================= Alerts ================= */
        .org-alert {
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 0.875rem;
            line-height: 1.45;
            margin-bottom: 1.25rem;
            border: 1px solid transparent;
        }

        .org-alert i {
            margin-top: 0.2rem;
            flex-shrink: 0;
        }

        .org-alert--success { background: #ECFDF5; border-color: #A7F3D0; color: #065F46; }
        .org-alert--danger  { background: #FEF2F2; border-color: #FECACA; color: #991B1B; }
        .org-alert--warning { background: #FFFBEB; border-color: #FDE68A; color: #92400E; }
        .org-alert--info    { background: #EFF6FF; border-color: #BFDBFE; color: #1E40AF; }

        /* ================= Thumbnails & Meters ================= */
        .org-thumb {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            object-fit: cover;
            flex-shrink: 0;
            outline: 1px solid oklch(0 0 0 / 0.1);
            outline-offset: -1px;
            background: #EDF4F6;
        }

        .org-thumb-placeholder {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: #E8F1F4;
            color: var(--org-muted);
            display: grid;
            place-items: center;
            flex-shrink: 0;
            font-size: 0.95rem;
        }

        .org-meter {
            width: 100%;
            max-width: 120px;
            height: 6px;
            border-radius: 999px;
            background: #E6EFF2;
            overflow: hidden;
        }

        .org-meter__fill {
            height: 100%;
            border-radius: 999px;
            background: var(--org-teal);
        }

        .org-meter__fill--warn { background: #D97706; }
        .org-meter__fill--full { background: #B91C1C; }

        /* ================= Filter Tabs & Bar ================= */
        .org-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }

        .org-tab {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.85rem;
            border-radius: 999px;
            border: 1px solid var(--org-line);
            background: #fff;
            color: var(--org-ink);
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            transition-property: background-color, border-color, color;
            transition-duration: 150ms;
            transition-timing-function: ease-out;
        }

        .org-tab__count {
            font-size: 0.72rem;
            padding: 0.08rem 0.4rem;
            border-radius: 999px;
            background: #EEF4F6;
            color: var(--org-ink);
            font-variant-numeric: tabular-nums;
        }

        @media (hover: hover) {
            .org-tab:hover {
                background: #F4F8F9;
                border-color: #B8CDD2;
                color: var(--org-ink);
            }
        }

        .org-tab.active {
            background: var(--org-ink);
            border-color: var(--org-ink);
            color: #fff;
        }

        .org-tab.active .org-tab__count {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        /* ================= Tables & Empty States ================= */
        .org-table {
            width: 100%;
            margin-bottom: 0;
            vertical-align: middle;
        }

        .org-table thead th {
            background: #F7FAFB;
            color: var(--org-muted);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--org-line);
            white-space: nowrap;
        }

        .org-table tbody td {
            padding: 0.9rem 1rem;
            border-bottom: 1px solid #EEF3F5;
            font-size: 0.88rem;
            color: var(--org-text);
        }

        .org-table tbody tr:last-child td {
            border-bottom: 0;
        }

        @media (hover: hover) {
            .org-table tbody tr:hover {
                background: #FAFDFE;
            }
        }

        .org-empty {
            text-align: center;
            padding: 3rem 1.25rem;
            color: var(--org-muted);
        }

        .org-empty__icon {
            width: 52px;
            height: 52px;
            margin: 0 auto 0.9rem;
            border-radius: 14px;
            background: #EDF5F7;
            color: var(--org-teal);
            display: grid;
            place-items: center;
            font-size: 1.35rem;
        }

        .org-empty h3,
        .org-empty h2 {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--org-ink);
            margin: 0 0 0.3rem;
        }

        .org-empty p {
            font-size: 0.875rem;
            max-width: 38ch;
            margin: 0 auto 1.15rem;
        }

        /* ================= Dropdown & Modal Contain ================= */
        .org-dropdown .dropdown-menu {
            border: 1px solid rgba(27, 60, 83, 0.14);
            border-radius: 14px;
            padding: 6px;
            box-shadow: var(--org-shadow-hover);
            overscroll-behavior: contain;
            min-width: 220px;
        }

        .org-dropdown .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--org-ink);
            transition-property: background-color, color;
            transition-duration: 140ms;
            transition-timing-function: ease-out;
        }

        .org-dropdown .dropdown-item i {
            width: 1rem;
            text-align: center;
            opacity: 0.85;
        }

        @media (hover: hover) {
            .org-dropdown .dropdown-item:hover {
                background: #EDF5F7;
                color: var(--org-ink);
            }
        }

        .modal-content {
            border-radius: 16px;
            border: 1px solid var(--org-line);
            overscroll-behavior: contain;
        }

        .modal-body {
            overscroll-behavior: contain;
        }

        .form-control,
        .form-select {
            border: 1.5px solid #C8D8DE;
            border-radius: 10px;
            background-color: #fff;
            color: var(--org-text);
            font-size: 0.9rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--org-teal);
            box-shadow: 0 0 0 0.2rem rgba(44, 122, 110, 0.18);
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
    </style>

    @stack('styles')
</head>
<body>
    @include('components.organization-sidebar')

    <div class="org-shell">
        <header class="org-topbar d-lg-none">
            <div class="org-topbar__left">
                <button type="button"
                        id="orgDrawerToggle"
                        class="org-icon-btn"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#orgSidebar"
                        aria-controls="orgSidebar"
                        aria-label="Open navigation">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
                <p class="org-topbar__title">@yield('page_title', $orgShellOrganization->org_name ?? 'Organization Portal')</p>
            </div>
            @if(!request()->routeIs('organization.events.create'))
                <a href="{{ route('organization.events.create') }}" class="org-btn org-btn--primary org-btn--sm org-btn--icon">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    <span>Post Event</span>
                </a>
            @endif
        </header>

        <main class="org-main">
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('select[data-autosubmit], input[data-autosubmit]').forEach(function (el) {
                el.addEventListener('change', function () {
                    if (el.form) el.form.submit();
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
