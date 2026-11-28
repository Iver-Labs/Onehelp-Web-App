@extends('layouts.volunteer-app')

@section('title', 'Browse Events - OneHelp')
@section('page-title', 'Browse Events')

@php
    $hasFilters = request()->filled('search') || request()->filled('category') || request()->filled('skill') || request()->filled('location') || request()->filled('sort');
@endphp

@section('content')
<div class="ve-head">
    <div>
        <h2 class="ve-head__title">Find an opportunity</h2>
        <p class="ve-head__sub">Explore open volunteer events and apply in one click.</p>
    </div>
</div>

{{-- Filter Bar --}}
<form action="{{ route('volunteer.events') }}" method="GET" class="card ve-toolbar" role="search">
    <div class="ve-search">
        <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
        <label for="volEventSearch" class="visually-hidden">Search events</label>
        <input type="search" id="volEventSearch" name="search" class="form-control" placeholder="Search event, keyword or location" value="{{ request('search') }}">
    </div>

    @if($categories->isNotEmpty())
        <label for="volEventCategory" class="visually-hidden">Category</label>
        <select id="volEventCategory" name="category" class="form-select ve-select" data-autosubmit>
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
            @endforeach
        </select>
    @endif

    @if($skills->isNotEmpty())
        <label for="volEventSkill" class="visually-hidden">Skill</label>
        <select id="volEventSkill" name="skill" class="form-select ve-select" data-autosubmit>
            <option value="">All skills</option>
            @foreach($skills as $skill)
                <option value="{{ $skill->skill_id }}" @selected((string) request('skill') === (string) $skill->skill_id)>{{ $skill->skill_name }}</option>
            @endforeach
        </select>
    @endif

    @if($locations->isNotEmpty())
        <label for="volEventLocation" class="visually-hidden">Location</label>
        <select id="volEventLocation" name="location" class="form-select ve-select" data-autosubmit>
            <option value="">All locations</option>
            @foreach($locations as $location)
                <option value="{{ $location }}" @selected(request('location') === $location)>{{ $location }}</option>
            @endforeach
        </select>
    @endif

    <label for="volEventSort" class="visually-hidden">Sort order</label>
    <select id="volEventSort" name="sort" class="form-select ve-select" data-autosubmit>
        <option value="">Soonest first</option>
        <option value="date_desc" @selected(request('sort') === 'date_desc')>Latest first</option>
    </select>

    <button type="submit" class="btn btn-primary vol-btn">Apply</button>
    @if($hasFilters)
        <a href="{{ route('volunteer.events') }}" class="ve-clear">Clear</a>
    @endif
</form>

{{-- Event Cards --}}
@if($events->isNotEmpty())
    <div class="ve-grid">
        @foreach($events as $event)
            @php
                $imgPath = $event->primaryImage?->image_url ?? $event->images->first()?->image_url;
                $imgUrl = $imgPath ? asset($imgPath) : asset('images/community_photo.jpg');
                $day = \Carbon\Carbon::parse($event->event_date);
                $time = $event->start_time ? \Carbon\Carbon::parse($event->start_time)->format('g:i A') : null;
                $max = (int) $event->max_volunteers;
                $reg = (int) $event->registered_count;
                $spotsLeft = max(0, $max - $reg);
                $myStatus = $myRegistrations[$event->event_id] ?? null;
                $isFull = $max > 0 && $spotsLeft === 0;
            @endphp
            <article class="card ve-card mb-0">
                <div class="ve-card__img">
                    <img src="{{ $imgUrl }}" alt="{{ $event->event_name }}" loading="lazy">
                </div>
                <div class="ve-card__body">
                    <div class="ve-card__chips">
                        @if($myStatus === 'approved')
                            <span class="ve-chip ve-chip--good"><i class="fas fa-circle-check" aria-hidden="true"></i> Registered</span>
                        @elseif($myStatus === 'pending')
                            <span class="ve-chip ve-chip--warn"><i class="fas fa-hourglass-half" aria-hidden="true"></i> Pending review</span>
                        @elseif($isFull)
                            <span class="ve-chip ve-chip--muted">Full</span>
                        @elseif($max > 0)
                            <span class="ve-chip ve-chip--soft">{{ $spotsLeft }} {{ \Illuminate\Support\Str::plural('spot', $spotsLeft) }} left</span>
                        @endif
                        @if($event->category)
                            <span class="ve-chip ve-chip--neutral">{{ $event->category }}</span>
                        @endif
                    </div>

                    <h3 class="ve-card__title">{{ $event->event_name }}</h3>
                    <p class="ve-card__org">{{ $event->organization->org_name ?? 'Community Partner' }}</p>
                    @if($event->description)
                        <p class="ve-card__desc">{{ Str::limit($event->description, 105) }}</p>
                    @endif

                    <ul class="ve-card__meta">
                        <li><i class="far fa-calendar" aria-hidden="true"></i> {{ $day->format('M j, Y') }}@if($time) · {{ $time }}@endif</li>
                        @if(filled($event->location))
                            <li><i class="fas fa-location-dot" aria-hidden="true"></i> {{ $event->location }}</li>
                        @endif
                    </ul>

                    @if($event->skills->isNotEmpty())
                        <div class="ve-card__skills">
                            @foreach($event->skills->take(3) as $skill)
                                <span>{{ $skill->skill_name }}</span>
                            @endforeach
                        </div>
                    @endif

                    <a href="{{ route('events.show', $event->event_id) }}" class="btn {{ $myStatus ? 'btn-outline-secondary vol-btn' : 'btn-primary vol-btn' }} w-100 mt-auto">
                        {{ $myStatus ? 'View application' : 'View details & apply' }}
                    </a>
                </div>
            </article>
        @endforeach
    </div>

    @if($events->hasPages())
        <nav class="mt-4 d-flex justify-content-center" aria-label="Events pages">
            {{ $events->links('pagination::bootstrap-5') }}
        </nav>
    @endif
@else
    <div class="card">
        <div class="vol-empty">
            <span class="vol-empty__icon" aria-hidden="true"><i class="far fa-calendar"></i></span>
            <h3>No matching events found</h3>
            <p>Try clearing some filters or check back soon for new opportunities.</p>
            @if($hasFilters)
                <a href="{{ route('volunteer.events') }}" class="btn btn-outline-secondary vol-btn">Clear filters</a>
            @endif
        </div>
    </div>
@endif
@endsection

@push('styles')
<style>
    .ve-head { margin-bottom: 1.25rem; }
    .ve-head__title { font-size: 1.55rem; font-weight: 800; color: var(--vol-ink); margin: 0; }
    .ve-head__sub { color: var(--vol-muted); margin: .2rem 0 0; font-size: .95rem; }

    .ve-toolbar {
        display: flex; flex-direction: row; flex-wrap: wrap; align-items: center; gap: .6rem;
        padding: 1rem 1.25rem; margin-bottom: 1.5rem;
    }
    .ve-search { position: relative; flex: 1 1 16rem; min-width: 0; }
    .ve-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: var(--vol-muted); pointer-events: none; }
    .ve-search .form-control { padding-left: 2.35rem; }
    .ve-select { width: auto; max-width: 14rem; min-width: 0; }
    .ve-clear { font-weight: 600; font-size: .9rem; color: var(--vol-ink); text-decoration: underline; text-underline-offset: 3px; padding: 0 .35rem; }

    .ve-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.25rem; }
    .ve-card { display: flex; flex-direction: column; overflow: hidden; transition: box-shadow .15s ease, transform .15s ease; }
    .ve-card__img { aspect-ratio: 16 / 9; overflow: hidden; background: var(--vol-bg); }
    .ve-card__img img { width: 100%; height: 100%; object-fit: cover; outline: 1px solid oklch(0 0 0 / 0.1); outline-offset: -1px; }
    .ve-card__body { padding: 1.15rem 1.25rem 1.25rem; display: flex; flex-direction: column; flex: 1; }
    .ve-card__chips { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: .65rem; }
    .ve-chip { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .6rem; border-radius: 999px; font-size: .74rem; font-weight: 700; }
    .ve-chip--good { background: #DDF3EC; color: #1C6152; }
    .ve-chip--warn { background: #FFF1D6; color: #8A5A00; }
    .ve-chip--soft { background: var(--vol-teal-soft); color: var(--vol-teal); }
    .ve-chip--neutral { background: #EDF1F3; color: #3F4F57; }
    .ve-chip--muted { background: #EDF1F3; color: #5B6B73; }

    .ve-card__title { font-size: 1.12rem; font-weight: 800; color: var(--vol-ink); margin: 0 0 .2rem; line-height: 1.3; }
    .ve-card__org { font-size: .86rem; font-weight: 600; color: var(--vol-teal); margin: 0 0 .6rem; }
    .ve-card__desc { font-size: .9rem; color: var(--vol-muted); line-height: 1.5; margin: 0 0 .85rem; }
    .ve-card__meta { list-style: none; padding: 0; margin: 0 0 .85rem; display: grid; gap: .35rem; font-size: .84rem; color: var(--vol-muted); }
    .ve-card__meta i { width: 1rem; text-align: center; color: var(--vol-teal); margin-right: .25rem; }
    .ve-card__skills { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: 1rem; }
    .ve-card__skills span { padding: .2rem .55rem; border-radius: 6px; background: var(--vol-bg); color: var(--vol-ink); font-size: .76rem; font-weight: 600; }

    @media (hover: hover) {
        .ve-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(16, 40, 56, .09); }
        .ve-clear:hover { color: var(--vol-teal); }
    }
    @media (max-width: 1199.98px) {
        .ve-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .ve-grid { grid-template-columns: 1fr; }
        .ve-search { flex: 1 1 100%; }
        .ve-select { flex: 1 1 100%; width: 100%; max-width: 100%; }
    }
</style>
@endpush
