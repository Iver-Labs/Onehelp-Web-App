@extends('layouts.app')

@section('title', 'Browse Events - OneHelp')

@php
  $filters = ['search', 'category', 'location', 'date'];
  $hasFilters = collect(request()->only($filters))->filter(fn ($v) => filled($v))->isNotEmpty();
  $total = $events->total();
@endphp

@section('content')
<!-- Events Hero -->
<section class="hero-section" style="background: linear-gradient(rgba(28, 77, 94, 0.6), rgba(28, 77, 94, 0.6)), url('{{ asset('images/community_photo.jpg') }}') center/cover; min-height: 400px;">
    <div class="hero-content">
        <h1>Volunteer Events</h1>
        <p>Find opportunities to make a difference in your community</p>
    </div>
</section>

<!-- Events Filters & Grid -->
<section class="event-browse">
    <div class="container">

        <!-- Filter Bar -->
        <form class="eb-filters" method="GET" action="{{ route('events') }}" role="search" aria-label="Filter events">
            <div class="eb-field eb-field--search">
                <label for="eb-search" class="eb-label">Search</label>
                <div class="eb-input-icon">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="eb-search" name="search" class="form-control" placeholder="Event, cause or place" value="{{ request('search') }}">
                </div>
            </div>

            @if($categories->isNotEmpty())
            <div class="eb-field">
                <label for="eb-category" class="eb-label">Category</label>
                <select id="eb-category" name="category" class="form-select">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="eb-field">
                <label for="eb-location" class="eb-label">Location</label>
                <select id="eb-location" name="location" class="form-select">
                    <option value="">All locations</option>
                    @foreach($locations as $location)
                        <option value="{{ $location }}" @selected(request('location') === $location)>{{ $location }}</option>
                    @endforeach
                </select>
            </div>

            <div class="eb-field">
                <label for="eb-date" class="eb-label">From date</label>
                <input type="date" id="eb-date" name="date" class="form-control" value="{{ request('date') }}" min="{{ now()->toDateString() }}">
            </div>

            <div class="eb-actions">
                <button type="submit" class="eb-btn eb-btn--primary">
                    <i class="fas fa-sliders" aria-hidden="true"></i> Apply filters
                </button>
                @if($hasFilters)
                    <a href="{{ route('events') }}" class="eb-clear">Clear</a>
                @endif
            </div>
        </form>

        <!-- Results summary -->
        <p class="eb-summary" role="status">
            @if($total === 0)
                No events found
            @else
                Showing <strong>{{ $events->firstItem() }}–{{ $events->lastItem() }}</strong> of <strong>{{ $total }}</strong>
                upcoming {{ \Illuminate\Support\Str::plural('event', $total) }}
            @endif
            @if($hasFilters)<span> · filtered</span>@endif
        </p>

        <!-- Events Grid -->
        @if($events->isNotEmpty())
            <div class="event-grid">
                @foreach ($events as $event)
                    @include('partials.event-card', [
                        'event' => $event,
                        'registrationStatus' => $myRegistrations[$event->event_id] ?? null,
                    ])
                @endforeach
            </div>
        @else
            <div class="eb-empty">
                <i class="far fa-calendar-xmark" aria-hidden="true"></i>
                @if($hasFilters)
                    <h2>No events match your filters</h2>
                    <p>Try a different search, location or date.</p>
                    <a href="{{ route('events') }}" class="eb-btn eb-btn--primary">Clear filters</a>
                @else
                    <h2>No upcoming events yet</h2>
                    <p>New volunteer opportunities are added regularly. Check back soon.</p>
                @endif
            </div>
        @endif

        <!-- Pagination -->
        @if($events->hasPages())
            <nav class="eb-pagination" aria-label="Events pages">
                {{ $events->links('pagination::bootstrap-5') }}
            </nav>
        @endif
    </div>
</section>
@endsection

@push('styles')
<style>
    .event-browse {
        --eb-ink: #1B3C53;
        --eb-line: #D9E6E9;
        --eb-muted: #56656D;
        background: #F4F8F9;
        padding: 3.5rem 0 5rem;
    }

    /* ---------- Filter panel ---------- */
    .eb-filters {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 1rem;
        background: #fff;
        border: 1px solid var(--eb-line);
        border-radius: 16px;
        padding: 1.25rem 1.5rem;
        box-shadow: 0 1px 2px rgba(27,60,83,.04), 0 8px 24px rgba(27,60,83,.06);
        margin-bottom: 1.5rem;
    }
    .eb-field { display: flex; flex-direction: column; flex: 1 1 11rem; min-width: 0; }
    .eb-field--search { flex: 2 1 16rem; }
    .eb-label {
        font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
        color: var(--eb-muted); margin-bottom: .35rem;
    }
    .event-browse .form-select,
    .event-browse .form-control {
        min-height: 46px;
        border: 2px solid var(--eb-line);
        border-radius: 12px;
        font-weight: 600;
        color: var(--eb-ink);
        padding: .55rem .9rem;
    }
    .event-browse .form-select { padding-right: 2.4rem; } /* keep room for the arrow */
    .event-browse .form-select:hover,
    .event-browse .form-control:hover { border-color: #B8CDD2; }
    .event-browse .form-select:focus,
    .event-browse .form-control:focus {
        border-color: #2C7A6E;
        box-shadow: 0 0 0 .2rem rgba(44, 122, 110, .18);
    }
    .eb-input-icon { position: relative; }
    .eb-input-icon i {
        position: absolute; left: .95rem; top: 50%; transform: translateY(-50%);
        color: var(--eb-muted); pointer-events: none;
    }
    .event-browse .eb-input-icon .form-control { padding-left: 2.5rem; }

    .eb-actions { display: flex; align-items: center; gap: 1rem; flex: 0 0 auto; }
    .eb-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
        min-height: 46px; padding: .6rem 1.4rem;
        border-radius: 999px; border: 2px solid var(--eb-ink);
        font-weight: 700; font-size: .95rem; text-decoration: none; cursor: pointer;
        transition: background-color .2s ease, transform .2s ease, box-shadow .2s ease;
    }
    .eb-btn--primary { background: #F4D58D; color: var(--eb-ink); }
    .eb-btn--primary:hover { background: #EBC163; color: var(--eb-ink); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(27,60,83,.15); }
    .eb-btn:focus-visible, .eb-clear:focus-visible { outline: 3px solid #2C7A6E; outline-offset: 3px; }
    .eb-clear { color: var(--eb-ink); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
    .eb-clear:hover { color: #2C7A6E; }

    /* ---------- Grid: columns span the full width so cards line up with the filter bar ---------- */
    .event-browse .event-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 16.5rem), 1fr));
        gap: 1.75rem;
    }
    .event-browse .event-grid-item { max-width: none; }

    /* ---------- Summary ---------- */
    .eb-summary { color: var(--eb-muted); margin: 0 0 1.5rem; font-size: .95rem; }
    .eb-summary strong { color: var(--eb-ink); }

    /* ---------- Empty state ---------- */
    .eb-empty {
        text-align: center;
        background: #fff;
        border: 1px dashed #B8CDD2;
        border-radius: 16px;
        padding: 3.5rem 1.5rem;
        color: var(--eb-muted);
    }
    .eb-empty i { font-size: 2.5rem; color: #90C7D0; margin-bottom: 1rem; }
    .eb-empty h2 { font-size: 1.3rem; font-weight: 800; color: var(--eb-ink); margin-bottom: .4rem; }
    .eb-empty p { margin-bottom: 1.25rem; }

    /* ---------- Pagination ---------- */
    .eb-pagination { margin-top: 3rem; display: flex; justify-content: center; }
    .eb-pagination .pagination { gap: .35rem; margin: 0; flex-wrap: wrap; justify-content: center; }
    .eb-pagination .page-link {
        min-width: 42px; text-align: center;
        color: var(--eb-ink); border: 2px solid var(--eb-line); border-radius: 10px !important;
        font-weight: 700;
    }
    .eb-pagination .page-link:hover { background: #F4D58D; border-color: var(--eb-ink); color: var(--eb-ink); }
    .eb-pagination .page-item.active .page-link { background: var(--eb-ink); border-color: var(--eb-ink); color: #fff; }
    .eb-pagination .page-item.disabled .page-link { color: #9AA8AE; background: transparent; }

    /* ---------- Responsive ---------- */
    @media (max-width: 767.98px) {
        .event-browse { padding: 2rem 0 3.5rem; }
        .eb-filters { padding: 1rem; }
        .eb-field, .eb-field--search { flex-basis: 100%; }
        .eb-actions { width: 100%; }
        .eb-actions .eb-btn { flex: 1; }
    }
</style>
@endpush
