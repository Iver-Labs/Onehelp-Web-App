<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'OneHelp - Connecting Hearts to Communities')</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('partials.typography')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-teal: #90C7D0;
            --secondary-teal: #5FB9A8;
            --dark-teal: #2C7A6E;
            --accent-yellow: #F4D58D;
            --light-yellow: #FFF4D6;
            --cream: #FFF9E6;
            --navy: #1A4D5E;
            --text-dark: #2C3E50;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            color: var(--text-dark);
            overflow-x: hidden;
        }

        /* Navbar */
        .navbar {
            background: #1B3C53;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            color: white !important;
            font-weight: 700;
            font-size: 1.5rem;
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
        }

        .navbar-logo {
            height: 40px;
            width: auto;
            max-width: 150px;
            object-fit: contain;
            display: block;
        }

        .nav-link {
            color: rgba(255,255,255,0.88) !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            transition-property: color;
            transition-duration: 0.18s;
            transition-timing-function: ease;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
        }

        @media (hover: hover) {
            .nav-link:hover {
                color: var(--accent-yellow) !important;
            }
        }

        .nav-link.active {
            color: var(--accent-yellow) !important;
            font-weight: 700;
        }

        .btn-dashboard {
            background: var(--accent-yellow);
            color: #1B3C53 !important;
            border: 2px solid var(--accent-yellow);
            padding: 0.46rem 1.15rem !important;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            white-space: nowrap;
            text-decoration: none;
            margin-left: 0.5rem;
            transition-property: background-color, border-color, transform;
            transition-duration: 0.16s;
            transition-timing-function: ease;
        }

        .btn-dashboard i {
            font-size: 0.9em;
        }

        @media (hover: hover) {
            .btn-dashboard:hover {
                background: #EBC163;
                border-color: #EBC163;
                color: #1B3C53 !important;
            }
        }

        .btn-dashboard:focus-visible {
            outline: 2px solid var(--accent-yellow);
            outline-offset: 3px;
        }

        .navbar-user-toggle {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 999px;
            padding: 0.44rem 0.95rem !important;
            margin-left: 0.5rem;
            text-transform: none !important;
            letter-spacing: 0 !important;
            font-size: 0.875rem !important;
            font-weight: 600 !important;
            color: #fff !important;
            max-width: 240px;
            transition-property: background-color, border-color, transform;
            transition-duration: 0.16s;
            transition-timing-function: ease;
        }

        .navbar-user-name {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        @media (hover: hover) {
            .navbar-user-toggle:hover,
            .navbar-user-toggle[aria-expanded="true"] {
                background: rgba(255, 255, 255, 0.17);
                border-color: rgba(255, 255, 255, 0.42);
                color: #fff !important;
            }
        }

        .navbar .dropdown-menu {
            margin-top: 0.5rem;
            min-width: 220px;
            border: 1px solid rgba(27, 60, 83, 0.14);
            border-radius: 14px;
            padding: 0.4rem;
            box-shadow: 0 10px 28px rgba(15, 35, 50, 0.16), 0 2px 6px rgba(15, 35, 50, 0.08);
            overscroll-behavior: contain;
        }

        .navbar .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            border-radius: 8px;
            padding: 0.55rem 0.85rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: #1B3C53;
            transition-property: background-color, color;
            transition-duration: 0.14s;
            transition-timing-function: ease;
        }

        .navbar .dropdown-item i {
            width: 1rem;
            text-align: center;
            opacity: 0.85;
        }

        @media (hover: hover) {
            .navbar .dropdown-item:hover,
            .navbar .dropdown-item:focus-visible {
                background: #EDF5F7;
                color: #1B3C53;
            }
        }

        .btn-login {
            background: transparent;
            color: white !important;
            border: 2px solid white;
            padding: 0.5rem 1.5rem !important;
            border-radius: 25px;
            font-weight: 600;
            transition-property: background-color, color, transform;
            transition-duration: 0.2s;
            transition-timing-function: ease;
            text-transform: uppercase;
            font-size: 0.85rem;
            margin-left: 0.5rem !important;
        }

        @media (hover: hover) {
            .btn-login:hover {
                background: white;
                color: var(--dark-teal) !important;
            }
        }

        .btn-signup {
            background: var(--accent-yellow);
            color: var(--navy) !important;
            border: 2px solid var(--accent-yellow);
            padding: 0.5rem 1.5rem !important;
            border-radius: 25px;
            font-weight: 700;
            transition-property: background-color, color, transform;
            transition-duration: 0.2s;
            transition-timing-function: ease;
            text-transform: uppercase;
            font-size: 0.85rem;
            margin-left: 0.5rem !important;
        }

        @media (hover: hover) {
            .btn-signup:hover {
                background: transparent;
                color: var(--accent-yellow) !important;
                border-color: var(--accent-yellow);
            }
        }

        @media (prefers-reduced-motion: no-preference) {
            .btn-dashboard:active,
            .navbar-user-toggle:active,
            .btn-login:active,
            .btn-signup:active,
            .btn-browse-events:active,
            .btn-hero-secondary:active {
                transform: scale(0.96);
            }
        }

        @media (max-width: 991.98px) {
            .navbar .navbar-nav {
                align-items: stretch !important;
                gap: 0.25rem;
                padding-top: 0.75rem;
            }

            .navbar .nav-link {
                padding: 0.55rem 0.25rem !important;
            }

            .btn-dashboard,
            .navbar-user-toggle,
            .btn-login,
            .btn-signup {
                margin-left: 0 !important;
                width: 100%;
                max-width: none;
                justify-content: center;
            }
        }

        /* Hero Section */
        .hero-section {
            position: relative;
            min-height: 600px;
            background: linear-gradient(rgba(28, 77, 94, 0.6), rgba(28, 77, 94, 0.6)), 
                        url('https://via.placeholder.com/1920x800/7DD3C0/ffffff?text=Upload+Your+Hero+Image+Here') center/cover;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding: 4rem 2rem;
        }

        .hero-content h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            line-height: 1.2;
        }

        .hero-content p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.6;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.95rem;
            border-radius: 999px;
            background: rgba(17, 41, 57, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #fff;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            margin-bottom: 1.25rem;
            backdrop-filter: blur(8px);
        }

        .hero-eyebrow i {
            color: var(--accent-yellow);
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.9rem;
        }

        .btn-browse-events {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            background: var(--accent-yellow);
            color: #1B3C53;
            padding: 0.95rem 2.25rem;
            border-radius: 50px;
            border: 2px solid var(--accent-yellow);
            font-size: 1rem;
            font-weight: 700;
            text-decoration: none;
            transition-property: background-color, border-color, transform, box-shadow;
            transition-duration: 0.2s;
            transition-timing-function: ease;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            box-shadow: 0 5px 20px rgba(244, 213, 141, 0.35);
        }

        @media (hover: hover) {
            .btn-browse-events:hover {
                background: #EBC163;
                border-color: #EBC163;
                color: #1B3C53;
                transform: translateY(-2px);
                box-shadow: 0 8px 26px rgba(244, 213, 141, 0.5);
            }
        }

        .btn-hero-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            background: rgba(17, 41, 57, 0.72);
            color: #fff;
            padding: 0.95rem 2rem;
            border-radius: 50px;
            border: 2px solid rgba(255, 255, 255, 0.8);
            font-size: 1rem;
            font-weight: 700;
            text-decoration: none;
            backdrop-filter: blur(8px);
            transition-property: background-color, border-color, color, transform;
            transition-duration: 0.2s;
            transition-timing-function: ease;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        @media (hover: hover) {
            .btn-hero-secondary:hover {
                background: #fff;
                border-color: #fff;
                color: #1B3C53;
                transform: translateY(-2px);
            }
        }

        .btn-browse-events:focus-visible,
        .btn-hero-secondary:focus-visible {
            outline: 3px solid var(--accent-yellow);
            outline-offset: 3px;
        }

        .hero-sdg-badge {
            position: absolute;
            bottom: 1.5rem;
            right: 2rem;
            z-index: 10;
        }

        .hero-sdg-badge img {
            height: 60px;
            width: auto;
            display: block;
        }

        .hero-stats {
            display: flex;
            gap: 3rem;
            justify-content: center;
            margin-top: 3rem;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            display: block;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }

        /* How It Works Section */
        .how-it-works {
            background: var(--primary-teal);
            padding: 5rem 0;
        }

        .how-it-works h2 {
            color: var(--navy);
            font-size: 2.5rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 4rem;
        }

        .how-card {
            background: white;
            border: 3px solid var(--navy);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            text-align: center;
            transition: all 0.3s ease;
            height: 100%;
        }

        .how-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .how-icon {
            width: 100px;
            height: 100px;
            background: var(--primary-teal);
            border: 3px solid var(--navy);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 3rem;
        }

        .how-card h3 {
            color: var(--navy);
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-transform: uppercase;
        }

        .how-card p {
            color: var(--text-dark);
            line-height: 1.6;
            font-size: 0.95rem;
        }

        /* Featured Events Section */
        .featured-events {
            background: var(--accent-yellow);
            padding: 5rem 0;
        }

        .featured-events h2 {
            color: var(--navy);
            font-size: 2.5rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 4rem;
            text-transform: uppercase;
        }

        .event-card {
            background: var(--primary-teal);
            border: 3px solid var(--navy);
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .event-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }

        .event-image {
            width: calc(100% - 2rem);
            height: 200px;
            background: white;
            border: 3px solid var(--navy);
            margin: 1rem auto 0;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .event-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 12px;
        }

        .event-content {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .event-title {
            color: var(--navy);
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .event-org {
            color: var(--navy);
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .event-description {
            color: var(--navy);
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 1rem;
            flex-grow: 1;
        }

        .event-meta {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: var(--navy);
        }

        .event-meta i {
            margin-right: 0.3rem;
        }

        .event-tags {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .event-tag {
            background: white;
            color: var(--navy);
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            border: 2px solid var(--navy);
        }

        .btn-view-details {
            background: var(--accent-yellow);
            color: var(--navy);
            padding: 0.8rem 2rem;
            border-radius: 25px;
            border: 2px solid var(--navy);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            text-align: center;
            display: inline-block;
            text-decoration: none;
        }

        .btn-view-details:hover {
            background: white;
            color: var(--navy);
            transform: translateY(-2px);
        }

        /* Visible attribution for licensed photos (partials/photo-credit) */
        .event-image { position: relative; }

        .event-status-badge {
            position: absolute;
            top: 0.65rem;
            left: 0.65rem;
            z-index: 2;
            pointer-events: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.7rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: 0.01em;
            box-shadow: 0 2px 8px rgba(15, 35, 50, 0.24);
        }

        .event-status-badge--approved {
            background: #1D5F55;
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.28);
        }

        .event-status-badge--pending {
            background: #FFF4D6;
            color: #1B3C53;
            border: 1px solid rgba(27, 60, 83, 0.28);
        }

        .photo-credit {
            position: absolute;
            right: .5rem;
            bottom: .5rem;
            z-index: 1;
            max-width: calc(100% - 1rem);
            padding: .15rem .5rem;
            border-radius: 8px;
            background: rgba(15, 35, 50, .8);
            color: #fff;
            font-size: .68rem;
            line-height: 1.45;
            letter-spacing: .01em;
            text-align: right;
            /* Wraps instead of truncating: the license must stay readable */
        }

        .photo-credit a {
            white-space: nowrap; /* never split "CC BY 2.0" or the author's name */
            color: #fff;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .photo-credit a:hover,
        .photo-credit a:focus-visible {
            color: var(--accent-yellow);
        }

        .photo-credit--hero {
            top: 1rem;
            right: 1rem;
            bottom: auto;
            font-size: .72rem;
        }

        /* Featured events: centered, wrapping card grid (works for any card count) */
        .event-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: stretch;
            gap: 1.75rem;
        }

        .event-grid-item {
            flex: 1 1 16.5rem;
            max-width: 20rem;
            display: flex;
        }

        :is(.featured-events, .event-browse) .event-card {
            width: 100%;
        }

        :is(.featured-events, .event-browse) .event-image {
            height: auto;
            aspect-ratio: 4 / 3;
        }

        :is(.featured-events, .event-browse) .event-content {
            padding: 1.25rem 1.25rem 1.5rem;
        }

        :is(.featured-events, .event-browse) .event-title {
            font-size: 1.2rem;
            line-height: 1.3;
            margin-bottom: 0.35rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        :is(.featured-events, .event-browse) .event-org {
            margin-bottom: 0.75rem;
        }

        :is(.featured-events, .event-browse) .event-description {
            margin-bottom: 1.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        :is(.featured-events, .event-browse) .event-meta {
            flex-wrap: wrap;
            gap: 0.5rem 1.25rem;
            margin-top: auto;
        }

        :is(.featured-events, .event-browse) .event-tags {
            margin-bottom: 1.25rem;
        }

        :is(.featured-events, .event-browse) .btn-view-details {
            display: block;
            width: 100%;
            padding: 0.75rem 1rem;
            margin-top: 0.25rem;
        }

        @media (max-width: 768px) {
            .featured-events {
                padding: 3.5rem 0;
            }

            .featured-events h2 {
                margin-bottom: 2.5rem;
            }

            .event-grid {
                gap: 1.25rem;
            }
        }

        @media (max-width: 575.98px) {
            .event-grid-item {
                max-width: 24rem;
            }
        }

        /* Sustainable Future Section */
        .sustainable-section {
            background: var(--primary-teal);
            padding: 5rem 0;
        }

        .sustainable-section h2 {
            color: var(--navy);
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 2rem;
        }

        .sustainable-section p {
            color: var(--navy);
            font-size: 1.1rem;
            line-height: 1.8;
            margin-bottom: 3rem;
        }

        .sdg-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            max-width: 500px;
        }

        .sdg-item {
            width: 100%;
            aspect-ratio: 1;
            background: white;
            border: 3px solid var(--navy);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .sdg-item:hover {
            transform: scale(1.05);
        }

        .sdg-logo {
            width: 100%;
            margin-top: 2rem;
        }

        /* Footer */
        footer {
            background: var(--accent-yellow);
            padding: 3rem 0 1.5rem;
        }

        .footer-brand {
            color: var(--navy);
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .footer-tagline {
            color: var(--navy);
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .footer-social {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .social-icon {
            width: 40px;
            height: 40px;
            background: white;
            border: 2px solid var(--navy);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--navy);
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .social-icon:hover {
            background: var(--navy);
            color: white;
            transform: translateY(-3px);
        }

        .footer-links {
            display: flex;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-column h4 {
            color: var(--navy);
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-transform: uppercase;
        }

        .footer-column ul {
            list-style: none;
            padding: 0;
        }

        .footer-column ul li {
            margin-bottom: 0.5rem;
        }

        .footer-column ul li a {
            color: var(--navy);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .footer-column ul li a:hover {
            color: var(--dark-teal);
            padding-left: 5px;
        }

        .footer-bottom {
            border-top: 2px solid var(--navy);
            padding-top: 1.5rem;
            text-align: center;
            color: var(--navy);
            font-size: 0.85rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-section {
                padding: 3.5rem 1.25rem 5.5rem;
            }

            .hero-content h1 {
                font-size: 2.5rem;
            }

            .hero-sdg-badge {
                bottom: 1rem;
                right: 1rem;
            }

            .hero-sdg-badge img {
                height: 44px;
            }

            .hero-stats {
                flex-direction: column;
                gap: 1.5rem;
            }

            .how-it-works h2,
            .featured-events h2,
            .sustainable-section h2 {
                font-size: 2rem;
            }

            .sdg-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .footer-links {
                flex-direction: column;
                gap: 2rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    @include('components.navbar')

    <main>
        @yield('content')
    </main>

    @include('components.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>