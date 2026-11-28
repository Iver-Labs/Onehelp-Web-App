@extends('layouts.app')

@section('title', $event->event_name . ' · OneHelp')

@php
  // ---- Dates & times ----------------------------------------------------
  $day   = \Carbon\Carbon::parse($event->event_date)->startOfDay();
  $start = $event->start_time ? $day->copy()->setTimeFromTimeString($event->start_time) : null;
  $end   = $event->end_time ? $day->copy()->setTimeFromTimeString($event->end_time) : null;

  $timeLabel = $start
      ? $start->format('g:i A') . ($end ? ' – ' . $end->format('g:i A') : '')
      : 'Time to be announced';

  $durationLabel = null;
  if ($start && $end && $end->gt($start)) {
      $mins = (int) $start->diffInMinutes($end);
      $h = intdiv($mins, 60);
      $m = $mins % 60;
      $durationLabel = trim(($h ? $h . ' ' . \Illuminate\Support\Str::plural('hour', $h) : '') . ($m ? " {$m} min" : ''));
  }

  $endsAt   = $end ?? $start ?? $day->copy()->endOfDay();
  $isPast   = $endsAt->isPast();
  $daysAway = (int) now()->startOfDay()->diffInDays($day, false);

  $countdown = match (true) {
      $isPast        => 'This event has ended',
      $daysAway <= 0 => 'Happening today',
      $daysAway === 1 => 'Tomorrow',
      default        => "In {$daysAway} days",
  };

  // ---- Capacity & status -------------------------------------------------
  $max        = (int) $event->max_volunteers;
  $registered = (int) $event->registered_count;
  $spotsLeft  = max(0, $max - $registered);
  $fillPct    = $max > 0 ? min(100, (int) round($registered / $max * 100)) : 0;
  $almostFullAt = max(3, (int) ceil($max * 0.2));

  [$statusLabel, $statusTone] = match (true) {
      $isPast                     => ['Ended', 'muted'],
      $event->status !== 'open'   => ['Registration closed', 'muted'],
      $max > 0 && $spotsLeft === 0 => ['Full', 'danger'],
      $spotsLeft <= $almostFullAt => ['Almost full', 'warning'],
      default                     => ['Open', 'success'],
  };

  $canApply = ! $isPast && $event->status === 'open' && ($max === 0 || $spotsLeft > 0);

  // ---- Call to action (shared by the sidebar and the mobile bar) ---------
  $user = auth()->user();
  $cta = ['type' => 'disabled', 'label' => match ($statusLabel) {
      'Ended' => 'This event has ended',
      'Full'  => 'Event is full',
      default => 'Registration closed',
  }, 'icon' => 'fa-ban', 'tone' => 'muted', 'note' => null];

  if (! $user) {
      if ($canApply) {
          $cta = ['type' => 'link', 'href' => route('login', ['redirect' => route('events.show', $event->event_id, false)]), 'label' => 'Log in to apply', 'icon' => 'fa-right-to-bracket', 'tone' => 'primary',
                  'note' => 'signup'];
      }
  } elseif ($user->user_type !== 'volunteer') {
      $cta = ['type' => 'info', 'label' => 'Only volunteer accounts can apply to events.', 'icon' => 'fa-circle-info', 'tone' => 'muted', 'note' => null];
  } elseif ($isRegistered) {
      $cta = match ($userRegistration->status) {
          'pending'  => ['type' => 'state', 'label' => 'Application pending', 'icon' => 'fa-hourglass-half', 'tone' => 'warning',
                         'note' => 'The organizer is reviewing your application. Its status will update here and on your dashboard.'],
          'approved' => ['type' => 'state', 'label' => "You're registered", 'icon' => 'fa-circle-check', 'tone' => 'success',
                         'note' => 'See you there! Add the event to your calendar so you don’t miss it.'],
          default    => ['type' => 'state', 'label' => 'Application not accepted', 'icon' => 'fa-circle-xmark', 'tone' => 'danger',
                         'note' => 'This one didn’t work out. Take a look at other events below.'],
      };
  } elseif ($canApply) {
      $cta = ['type' => 'modal', 'label' => !empty($wasCancelled) ? 'Apply again' : 'Apply to volunteer', 'icon' => 'fa-hand-holding-heart', 'tone' => 'primary',
              'note' => !empty($wasCancelled) ? 'You previously withdrew from this event.' : 'The organizer reviews every application.'];
  }

  // ---- Media, organizer, links ------------------------------------------
  $images   = $event->images ?? collect();
  $coverUrl = $images->isNotEmpty() ? asset($images->first()->image_url) : asset('images/community_photo.jpg');

  $org      = $event->organization;
  $orgName  = $org->org_name ?? 'Community Partner';
  $orgInitials = collect(preg_split('/\s+/', trim($orgName)))->filter()->take(2)
      ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

  $eventUrl      = route('events.show', $event->event_id);
  $directionsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($event->location ?? '');

  $calDates = $start
      ? $start->format('Ymd\THis') . '/' . ($end ?? $start->copy()->addHours(2))->format('Ymd\THis')
      : $day->format('Ymd') . '/' . $day->copy()->addDay()->format('Ymd');
  $googleCalUrl = 'https://calendar.google.com/calendar/render?' . http_build_query([
      'action'   => 'TEMPLATE',
      'text'     => $event->event_name,
      'dates'    => $calDates,
      'details'  => trim(($event->description ?? '') . "\n\n" . $eventUrl),
      'location' => $event->location,
  ]);

  $skills         = $event->skills ?? collect();
  $requiredSkills = $skills->filter(fn ($s) => (bool) optional($s->pivot)->is_required);
  $optionalSkills = $skills->reject(fn ($s) => (bool) optional($s->pivot)->is_required);
@endphp

@section('content')
<div class="ed-page">

  {{-- ============ HERO ============ --}}
  <header class="ed-hero">
    <img class="ed-hero__img" src="{{ $coverUrl }}" alt="" fetchpriority="high">
    <div class="ed-hero__shade" aria-hidden="true"></div>
    @include('partials.photo-credit', ['path' => optional($images->first())->image_url, 'class' => 'photo-credit--hero'])

    <div class="container ed-hero__inner">
      <nav aria-label="Breadcrumb">
        <ol class="ed-crumbs">
          @if($user && $user->isVolunteer())
            <li><a href="{{ route('volunteer.dashboard') }}">Dashboard</a></li>
            <li><a href="{{ route('volunteer.events') }}">Browse Events</a></li>
          @else
            <li><a href="{{ route('home') }}">Home</a></li>
            <li><a href="{{ route('events') }}">Events</a></li>
          @endif
          <li aria-current="page">{{ \Illuminate\Support\Str::limit($event->event_name, 40) }}</li>
        </ol>
      </nav>

      <div class="ed-hero__chips">
        @if(filled($event->category))
          <span class="ed-chip ed-chip--glass">{{ $event->category }}</span>
        @endif
        <span class="ed-chip ed-chip--{{ $statusTone }}">{{ $statusLabel }}</span>
        <span class="ed-chip ed-chip--glass"><i class="far fa-clock" aria-hidden="true"></i> {{ $countdown }}</span>
      </div>

      <h1 class="ed-title">{{ $event->event_name }}</h1>

      <p class="ed-hero__org">
        Hosted by <strong>{{ $orgName }}</strong>
        @if($org && $org->is_verified)
          <span class="ed-verified" title="Verified organization">
            <i class="fas fa-circle-check" aria-hidden="true"></i> Verified
          </span>
        @endif
      </p>
    </div>
  </header>

  {{-- ============ BODY ============ --}}
  <div class="container ed-body">
    <div class="row gx-4 gx-xl-5">

      {{-- ---- Sidebar: key facts + apply (first on mobile) ---- --}}
      <aside class="col-lg-4 order-lg-2" aria-label="Event summary">
        <div class="ed-panel ed-sidebar" id="applyCard">

          @if(session('success'))
            <div class="ed-alert ed-alert--success" role="status">
              <i class="fas fa-circle-check" aria-hidden="true"></i>
              <div>
                <div>{{ session('success') }}</div>
                @if($user && $user->isVolunteer())
                  <div class="d-flex flex-wrap gap-3 mt-1">
                    <a href="{{ route('volunteer.dashboard') }}" class="ed-link">View in dashboard</a>
                    <a href="{{ route('volunteer.events') }}" class="ed-link">Browse more events</a>
                  </div>
                @endif
              </div>
            </div>
          @endif
          @if(session('error'))
            <div class="ed-alert ed-alert--danger" role="alert">
              <i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ session('error') }}
            </div>
          @endif

          <div class="ed-date">
            <div class="ed-date__tile" aria-hidden="true">
              <span>{{ $day->format('M') }}</span>
              <strong>{{ $day->format('j') }}</strong>
            </div>
            <div>
              <div class="ed-date__full">{{ $day->format('l, F j, Y') }}</div>
              <div class="ed-date__rel ed-text-{{ $isPast ? 'muted' : 'teal' }}">{{ $countdown }}</div>
            </div>
          </div>

          <ul class="ed-facts">
            <li>
              <i class="far fa-clock" aria-hidden="true"></i>
              <div>
                <span class="ed-facts__label">Time</span>
                {{ $timeLabel }}
                @if($durationLabel)<span class="ed-muted"> · {{ $durationLabel }}</span>@endif
              </div>
            </li>
            @if(filled($event->location))
            <li>
              <i class="fas fa-location-dot" aria-hidden="true"></i>
              <div>
                <span class="ed-facts__label">Location</span>
                {{ $event->location }}
                <a class="ed-link" href="{{ $directionsUrl }}" target="_blank" rel="noopener">
                  Get directions <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                  <span class="visually-hidden">(opens in a new tab)</span>
                </a>
              </div>
            </li>
            @endif
          </ul>

          @if($max > 0)
          <div class="ed-spots">
            <div class="ed-spots__head">
              <span class="ed-facts__label mb-0">Volunteer spots</span>
              <span class="ed-chip ed-chip--{{ $statusTone }} ed-chip--sm">{{ $statusLabel }}</span>
            </div>
            <div class="ed-progress" role="progressbar" aria-label="Volunteer spots filled"
                 aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ $registered }}"
                 aria-valuetext="{{ $registered }} of {{ $max }} spots filled">
              <span class="ed-progress__bar ed-progress__bar--{{ $statusTone }}" style="width: {{ $fillPct }}%"></span>
            </div>
            <div class="ed-spots__foot">
              <span><strong>{{ $registered }}</strong> of {{ $max }} joined</span>
              <span><strong>{{ $spotsLeft }}</strong> {{ \Illuminate\Support\Str::plural('spot', $spotsLeft) }} left</span>
            </div>
          </div>
          @endif

          {{-- Call to action --}}
          <div class="ed-cta">
            @switch($cta['type'])
              @case('modal')
                <button type="button" class="ed-btn ed-btn--primary ed-btn--block" data-bs-toggle="modal" data-bs-target="#applyModal">
                  <i class="fas {{ $cta['icon'] }}" aria-hidden="true"></i> {{ $cta['label'] }}
                </button>
                @break
              @case('link')
                <a href="{{ $cta['href'] }}" class="ed-btn ed-btn--primary ed-btn--block">
                  <i class="fas {{ $cta['icon'] }}" aria-hidden="true"></i> {{ $cta['label'] }}
                </a>
                @break
              @case('state')
                <div class="ed-state ed-state--{{ $cta['tone'] }}" role="status">
                  <i class="fas {{ $cta['icon'] }}" aria-hidden="true"></i> {{ $cta['label'] }}
                </div>
                @if($userRegistration && !$isPast && in_array($userRegistration->status, ['pending', 'approved'], true))
                  <button type="button" class="ed-btn ed-btn--ghost ed-btn--block mt-2" data-bs-toggle="modal" data-bs-target="#withdrawEventModal">
                    <i class="fas fa-xmark" aria-hidden="true"></i> Withdraw application
                  </button>
                @endif
                @break
              @case('info')
                <div class="ed-state ed-state--muted">
                  <i class="fas {{ $cta['icon'] }}" aria-hidden="true"></i> {{ $cta['label'] }}
                </div>
                @break
              @default
                <button type="button" class="ed-btn ed-btn--disabled ed-btn--block" disabled>
                  <i class="fas {{ $cta['icon'] }}" aria-hidden="true"></i> {{ $cta['label'] }}
                </button>
            @endswitch

            @if($cta['note'] === 'signup')
              <p class="ed-cta__note">New to OneHelp? <a class="ed-link" href="{{ route('register') }}">Create a free account</a></p>
            @elseif($cta['note'])
              <p class="ed-cta__note">{{ $cta['note'] }}</p>
            @endif
          </div>

          {{-- Secondary actions --}}
          <div class="ed-actions">
            @unless($isPast)
            <div class="dropdown flex-fill">
              <button class="ed-btn ed-btn--ghost ed-btn--block dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="far fa-calendar-plus" aria-hidden="true"></i> Add to calendar
              </button>
              <ul class="dropdown-menu ed-menu">
                <li>
                  <a class="dropdown-item" href="{{ $googleCalUrl }}" target="_blank" rel="noopener">
                    <i class="fab fa-google" aria-hidden="true"></i> Google Calendar
                    <span class="visually-hidden">(opens in a new tab)</span>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="{{ route('events.calendar', $event->event_id) }}">
                    <i class="fas fa-download" aria-hidden="true"></i> Apple / Outlook (.ics)
                  </a>
                </li>
              </ul>
            </div>
            @endunless
            <button type="button" class="ed-btn ed-btn--ghost flex-fill" data-share
                    data-url="{{ $eventUrl }}" data-title="{{ $event->event_name }}"
                    data-text="Volunteer with me at {{ $event->event_name }} on {{ $day->format('M j') }}">
              <i class="fas fa-share-nodes" aria-hidden="true"></i> <span data-share-label>Share</span>
            </button>
          </div>
          <span class="visually-hidden" aria-live="polite" id="shareStatus"></span>
        </div>
      </aside>

      {{-- ---- Main content ---- --}}
      <div class="col-lg-8 order-lg-1">

        <section class="ed-panel" aria-labelledby="aboutHeading">
          <h2 class="ed-h2" id="aboutHeading">About this event</h2>
          @if(filled($event->description) && filled($event->long_description) && $event->description !== $event->long_description)
            <p class="ed-lead">{{ $event->description }}</p>
          @endif
          <div class="ed-prose">
            {!! nl2br(e($event->long_description ?: $event->description)) !!}
          </div>
        </section>

        @if($skills->isNotEmpty())
        <section class="ed-panel" aria-labelledby="skillsHeading">
          <h2 class="ed-h2" id="skillsHeading">Skills that help</h2>
          @if($requiredSkills->isNotEmpty())
            <h3 class="ed-h3">Required</h3>
            <ul class="ed-skills">
              @foreach($requiredSkills as $skill)
                <li class="ed-skill ed-skill--required"><i class="fas fa-star" aria-hidden="true"></i> {{ $skill->skill_name }}</li>
              @endforeach
            </ul>
          @endif
          @if($optionalSkills->isNotEmpty())
            <h3 class="ed-h3">Nice to have</h3>
            <ul class="ed-skills">
              @foreach($optionalSkills as $skill)
                <li class="ed-skill">{{ $skill->skill_name }}</li>
              @endforeach
            </ul>
          @endif
          @if($requiredSkills->isEmpty())
            <p class="ed-muted ed-small mb-0">No experience needed — everyone is welcome.</p>
          @endif
        </section>
        @endif

        @if($images->count() > 1)
        <section class="ed-panel" aria-labelledby="photosHeading">
          <h2 class="ed-h2" id="photosHeading">Photos</h2>
          <div class="ed-gallery">
            @foreach($images as $image)
              <figure class="ed-gallery__fig">
                <a href="{{ asset($image->image_url) }}" target="_blank" rel="noopener" class="ed-gallery__item">
                  <img src="{{ asset($image->image_url) }}" alt="Photo {{ $loop->iteration }} from {{ $event->event_name }}" loading="lazy">
                </a>
                @include('partials.photo-credit', ['path' => $image->image_url])
              </figure>
            @endforeach
          </div>
        </section>
        @endif

        <section class="ed-panel" aria-labelledby="orgHeading">
          <h2 class="ed-h2" id="orgHeading">About the organizer</h2>
          <div class="ed-org">
            <div class="ed-org__avatar" aria-hidden="true">
              @if($org && $org->logo_image)
                <img src="{{ asset('storage/' . $org->logo_image) }}" alt="">
              @else
                {{ $orgInitials ?: 'OH' }}
              @endif
            </div>
            <div>
              <h3 class="ed-org__name">
                {{ $orgName }}
                @if($org && $org->is_verified)
                  <span class="ed-chip ed-chip--success ed-chip--sm"><i class="fas fa-circle-check" aria-hidden="true"></i> Verified</span>
                @endif
              </h3>
              @php
                $orgMeta = array_filter([
                    $org->org_type ?? null,
                    ($org && $org->founded_year) ? 'Since ' . $org->founded_year : null,
                    ($org && (float) $org->rating > 0) ? '★ ' . number_format((float) $org->rating, 1) . ' rating' : null,
                ]);
              @endphp
              @if($orgMeta)
                <p class="ed-org__meta">{{ implode(' · ', $orgMeta) }}</p>
              @endif
            </div>
          </div>

          @if($org && filled($org->description))
            <p class="ed-prose mt-3 mb-0">{{ $org->description }}</p>
          @endif

          @if($org && ($org->contact_person || $org->phone || $org->address))
          <dl class="ed-contact">
            @if($org->contact_person)
              <div><dt><i class="far fa-user" aria-hidden="true"></i> Contact</dt><dd>{{ $org->contact_person }}</dd></div>
            @endif
            @if($org->phone)
              <div><dt><i class="fas fa-phone" aria-hidden="true"></i> Phone</dt><dd><a class="ed-link" href="tel:{{ preg_replace('/[^\d+]/', '', $org->phone) }}">{{ $org->phone }}</a></dd></div>
            @endif
            @if($org->address)
              <div><dt><i class="far fa-building" aria-hidden="true"></i> Address</dt><dd>{{ $org->address }}</dd></div>
            @endif
          </dl>
          @endif

          @if($user && $user->isVolunteer() && $org && $org->user_id)
            <div class="mt-3">
              <a href="{{ route('volunteer.messages', ['user_id' => $org->user_id]) }}" class="ed-btn ed-btn--ghost">
                <i class="far fa-envelope" aria-hidden="true"></i> Message organizer
              </a>
            </div>
          @endif
        </section>
      </div>
    </div>
  </div>

  {{-- ============ SIMILAR EVENTS ============ --}}
  @if($similarEvents->isNotEmpty())
  <section class="featured-events ed-similar" aria-labelledby="similarHeading">
    <div class="container">
      <div class="ed-similar__head">
        <div>
          <h2 class="ed-similar__title" id="similarHeading">More ways to help</h2>
          <p class="ed-similar__sub">Other upcoming events you might like</p>
        </div>
        <a href="{{ route('events') }}" class="ed-btn ed-btn--ghost">
          Browse all events <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
      <div class="event-grid">
        @foreach($similarEvents as $similar)
          @include('partials.event-card', [
              'event' => $similar,
              'registrationStatus' => $myRegistrations[$similar->event_id] ?? null,
          ])
        @endforeach
      </div>
    </div>
  </section>
  @endif

  {{-- ============ MOBILE APPLY BAR ============ --}}
  @if(in_array($cta['type'], ['modal', 'link']))
  <div class="ed-mobilebar d-lg-none" id="mobileApplyBar" aria-hidden="true">
    <div class="ed-mobilebar__info">
      <strong>{{ $day->format('D, M j') }}</strong>
      <span>{{ $start ? $start->format('g:i A') : 'Time TBA' }}@if($max > 0) · {{ $spotsLeft }} left @endif</span>
    </div>
    @if($cta['type'] === 'modal')
      <button type="button" class="ed-btn ed-btn--primary" data-bs-toggle="modal" data-bs-target="#applyModal" tabindex="-1">{{ $cta['label'] }}</button>
    @else
      <a href="{{ $cta['href'] }}" class="ed-btn ed-btn--primary" tabindex="-1">{{ $cta['label'] }}</a>
    @endif
  </div>
  @endif

  {{-- ============ APPLY CONFIRMATION ============ --}}
  @if($cta['type'] === 'modal')
  <div class="modal fade" id="applyModal" tabindex="-1" aria-labelledby="applyModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content ed-modal" method="POST" action="{{ route('events.register', $event->event_id) }}" id="applyForm">
        @csrf
        <div class="modal-header">
          <h2 class="modal-title" id="applyModalTitle">Confirm your application</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="mb-3">You’re applying to volunteer at <strong>{{ $event->event_name }}</strong>.</p>
          <ul class="ed-facts ed-facts--compact">
            <li><i class="far fa-calendar" aria-hidden="true"></i><div>{{ $day->format('l, F j, Y') }}</div></li>
            <li><i class="far fa-clock" aria-hidden="true"></i><div>{{ $timeLabel }}</div></li>
            @if(filled($event->location))
              <li><i class="fas fa-location-dot" aria-hidden="true"></i><div>{{ $event->location }}</div></li>
            @endif
          </ul>
          <p class="ed-modal__note">
            <i class="fas fa-circle-info" aria-hidden="true"></i>
            {{ $orgName }} reviews every application. Its status will show on this page.
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="ed-btn ed-btn--ghost" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="ed-btn ed-btn--primary" id="applySubmit">
            <i class="fas fa-paper-plane" aria-hidden="true"></i> Confirm application
          </button>
        </div>
      </form>
    </div>
  </div>
  @endif
</div>

@if($isRegistered && $userRegistration && !$isPast && in_array($userRegistration->status, ['pending', 'approved'], true))
<div class="modal fade" id="withdrawEventModal" tabindex="-1" aria-labelledby="withdrawEventModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content ed-modal" method="POST" action="{{ route('volunteer.registrations.cancel', $userRegistration->registration_id) }}">
      @csrf
      <div class="modal-header">
        <h2 class="modal-title" id="withdrawEventModalTitle">Withdraw application</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0">Are you sure you want to withdraw your application for <strong>{{ $event->event_name }}</strong>? You can apply again later if spots are open.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="ed-btn ed-btn--ghost" data-bs-dismiss="modal">Keep application</button>
        <button type="submit" class="ed-btn ed-btn--primary">Confirm withdrawal</button>
      </div>
    </form>
  </div>
</div>
@endif
@endsection

@push('styles')
<style>
  .ed-page {
    --ed-ink: #1B3C53;
    --ed-navy: #1A4D5E;
    --ed-teal: #2C7A6E;
    --ed-teal-soft: #E3F1F3;
    --ed-yellow: #F4D58D;
    --ed-yellow-strong: #EBC163;
    --ed-line: #D9E6E9;
    --ed-muted: #56656D;
    --ed-bg: #F4F8F9;
    --ed-radius: 16px;
    background: var(--ed-bg);
    color: var(--ed-ink);
  }

  /* ---------- Hero ---------- */
  .ed-hero {
    position: relative;
    min-height: clamp(320px, 42vw, 480px);
    display: flex;
    align-items: flex-end;
    overflow: hidden;
    background: var(--ed-ink);
    isolation: isolate;
  }
  .ed-hero__img {
    position: absolute; inset: 0;
    width: 100%; height: 100%;
    object-fit: cover;
    object-position: center 30%;
    z-index: -2;
  }
  .ed-hero__shade {
    position: absolute; inset: 0; z-index: -1;
    background:
      linear-gradient(to top, rgba(27, 60, 83, .96) 0%, rgba(27, 60, 83, .72) 38%, rgba(27, 60, 83, .15) 75%, rgba(27, 60, 83, .35) 100%);
  }
  .ed-hero__inner {
    padding-top: 2rem;
    padding-bottom: 4.5rem; /* room for the overlapping body */
    color: #fff;
  }
  .ed-crumbs {
    display: flex; flex-wrap: wrap; gap: .25rem;
    list-style: none; padding: 0; margin: 0 0 1.25rem;
    font-size: .85rem; color: rgba(255,255,255,.8);
  }
  .ed-crumbs li + li::before { content: "›"; margin: 0 .4rem 0 .15rem; opacity: .7; }
  .ed-crumbs a { color: #fff; text-decoration: none; text-underline-offset: 3px; }
  .ed-crumbs a:hover { text-decoration: underline; }
  .ed-hero__chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: .9rem; }
  .ed-title {
    font-size: clamp(2rem, 4.6vw, 3.25rem);
    font-weight: 800;
    line-height: 1.08;
    letter-spacing: -.01em;
    margin: 0 0 .75rem;
    max-width: 20ch;
    text-wrap: balance;
  }
  .ed-hero__org { margin: 0; font-size: 1.05rem; color: rgba(255,255,255,.88); display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
  .ed-hero__org strong { color: #fff; }
  .ed-verified {
    display: inline-flex; align-items: center; gap: .3rem;
    font-size: .8rem; font-weight: 700;
    color: var(--ed-yellow);
  }

  /* ---------- Chips ---------- */
  .ed-chip {
    display: inline-flex; align-items: center; gap: .35rem;
    padding: .3rem .75rem;
    border-radius: 999px;
    font-size: .78rem; font-weight: 700;
    letter-spacing: .01em;
    line-height: 1.3;
    white-space: nowrap;
  }
  .ed-chip--sm { padding: .15rem .55rem; font-size: .72rem; }
  .ed-chip--glass   { background: rgba(255,255,255,.16); color: #fff; border: 1px solid rgba(255,255,255,.35); backdrop-filter: blur(6px); }
  .ed-chip--success { background: #DDF3EC; color: #1C6152; }
  .ed-chip--warning { background: #FFEFC9; color: #7A4E00; }
  .ed-chip--danger  { background: #FBE1DD; color: #9A3324; }
  .ed-chip--muted   { background: #E7ECEE; color: #45545C; }

  /* ---------- Layout & panels ---------- */
  .ed-body { position: relative; margin-top: -3rem; padding-bottom: 4rem; }
  /* Vertical spacing via row-gap so Bootstrap's gutter doesn't cancel the hero overlap */
  .ed-body > .row { margin-top: 0; row-gap: 1.5rem; }
  .ed-panel {
    background: #fff;
    border: 1px solid var(--ed-line);
    border-radius: var(--ed-radius);
    padding: clamp(1.25rem, 2.5vw, 2rem);
    box-shadow: 0 1px 2px rgba(27,60,83,.04), 0 8px 24px rgba(27,60,83,.06);
  }
  .ed-panel + .ed-panel { margin-top: 1.5rem; }
  .ed-h2 { font-size: 1.3rem; font-weight: 800; color: var(--ed-ink); margin: 0 0 1rem; }
  .ed-h3 { font-size: .78rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--ed-muted); margin: 0 0 .6rem; }
  .ed-h3 + .ed-skills { margin-bottom: 1.25rem; }
  .ed-lead { font-size: 1.12rem; font-weight: 600; color: var(--ed-navy); line-height: 1.55; margin-bottom: .85rem; }
  .ed-prose { font-size: 1.02rem; line-height: 1.75; color: #33464F; max-width: 68ch; }
  .ed-muted { color: var(--ed-muted); }
  .ed-small { font-size: .9rem; }
  .ed-text-teal { color: var(--ed-teal); }
  .ed-text-muted { color: var(--ed-muted); }
  .ed-link { color: var(--ed-teal); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; text-decoration-thickness: 1px; }
  .ed-link:hover { color: var(--ed-ink); }

  /* ---------- Sidebar ---------- */
  .ed-sidebar { position: sticky; top: 1.5rem; }
  .ed-alert {
    display: flex; gap: .6rem; align-items: flex-start;
    border-radius: 12px; padding: .8rem 1rem; margin-bottom: 1.25rem;
    font-size: .92rem; font-weight: 600;
  }
  .ed-alert i { margin-top: .2rem; }
  .ed-alert--success { background: #DDF3EC; color: #1C6152; }
  .ed-alert--danger  { background: #FBE1DD; color: #9A3324; }

  .ed-date { display: flex; align-items: center; gap: 1rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--ed-line); }
  .ed-date__tile {
    flex: none; width: 64px; height: 68px;
    border-radius: 14px; overflow: hidden;
    border: 2px solid var(--ed-ink);
    display: flex; flex-direction: column; text-align: center;
    background: #fff;
  }
  .ed-date__tile span { background: var(--ed-ink); color: #fff; font-size: .72rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; padding: .2rem 0; }
  .ed-date__tile strong { flex: 1; display: grid; place-items: center; font-size: 1.6rem; font-weight: 800; line-height: 1; color: var(--ed-ink); }
  .ed-date__full { font-weight: 700; font-size: 1.02rem; line-height: 1.3; }
  .ed-date__rel { font-size: .9rem; font-weight: 600; margin-top: .15rem; }

  .ed-facts { list-style: none; padding: 0; margin: 1.25rem 0; display: grid; gap: 1rem; }
  .ed-facts li { display: grid; grid-template-columns: 1.25rem 1fr; gap: .75rem; align-items: start; font-size: .95rem; line-height: 1.5; }
  .ed-facts li > i { color: var(--ed-teal); margin-top: .2rem; text-align: center; }
  .ed-facts__label { display: block; font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--ed-muted); margin-bottom: .1rem; }
  .ed-facts .ed-link { display: inline-block; margin-top: .25rem; font-size: .88rem; }
  .ed-facts--compact { margin: 0 0 1rem; gap: .6rem; background: var(--ed-bg); border-radius: 12px; padding: 1rem; }

  .ed-spots { padding: 1.25rem 0; border-top: 1px solid var(--ed-line); }
  .ed-spots__head { display: flex; justify-content: space-between; align-items: center; margin-bottom: .6rem; }
  .ed-progress { height: 10px; background: #E6EEF0; border-radius: 999px; overflow: hidden; }
  .ed-progress__bar { display: block; height: 100%; min-width: 4px; border-radius: inherit; background: var(--ed-teal); transition: width .6s ease; }
  .ed-progress__bar--warning { background: #D99A1B; }
  .ed-progress__bar--danger  { background: #C4513F; }
  .ed-progress__bar--muted   { background: #9AA8AE; }
  .ed-spots__foot { display: flex; justify-content: space-between; margin-top: .5rem; font-size: .85rem; color: var(--ed-muted); }
  .ed-spots__foot strong { color: var(--ed-ink); }

  .ed-cta { padding-top: .25rem; }
  .ed-cta__note { font-size: .85rem; color: var(--ed-muted); text-align: center; margin: .75rem 0 0; }
  .ed-state {
    display: flex; align-items: center; justify-content: center; gap: .5rem;
    padding: .85rem 1rem; border-radius: 999px;
    font-weight: 700; text-align: center;
  }
  .ed-state--success { background: #DDF3EC; color: #1C6152; }
  .ed-state--warning { background: #FFEFC9; color: #7A4E00; }
  .ed-state--danger  { background: #FBE1DD; color: #9A3324; }
  .ed-state--muted   { background: #E7ECEE; color: #45545C; font-weight: 600; font-size: .92rem; border-radius: 12px; }

  .ed-actions { display: flex; gap: .6rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--ed-line); }
  .ed-menu { border-radius: 12px; border-color: var(--ed-line); box-shadow: 0 12px 32px rgba(27,60,83,.14); padding: .4rem; min-width: 100%; }
  .ed-menu .dropdown-item { border-radius: 8px; padding: .55rem .75rem; font-size: .92rem; color: var(--ed-ink); display: flex; gap: .6rem; align-items: center; }
  .ed-menu .dropdown-item:hover, .ed-menu .dropdown-item:focus { background: var(--ed-teal-soft); }

  /* ---------- Buttons ---------- */
  .ed-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
    min-height: 44px;
    padding: .7rem 1.35rem;
    border-radius: 999px;
    border: 2px solid var(--ed-ink);
    font-weight: 700; font-size: .95rem;
    line-height: 1.2;
    text-decoration: none;
    cursor: pointer;
    transition: background-color .2s ease, color .2s ease, transform .2s ease, box-shadow .2s ease;
  }
  .ed-btn:focus-visible { outline: 3px solid var(--ed-teal); outline-offset: 3px; }
  .ed-btn--block { width: 100%; }
  .ed-btn--primary { background: var(--ed-yellow); color: var(--ed-ink); }
  .ed-btn--primary:hover { background: var(--ed-yellow-strong); color: var(--ed-ink); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(27,60,83,.15); }
  .ed-btn--ghost { background: #fff; color: var(--ed-ink); border-color: var(--ed-line); font-size: .88rem; padding: .6rem .9rem; }
  .ed-btn--ghost:hover { border-color: var(--ed-ink); color: var(--ed-ink); }
  .ed-btn--disabled, .ed-btn:disabled { background: #E7ECEE; color: #5F6E75; border-color: #E7ECEE; cursor: not-allowed; transform: none; box-shadow: none; }
  .ed-btn.dropdown-toggle::after { margin-left: .15rem; }

  /* ---------- Skills ---------- */
  .ed-skills { list-style: none; padding: 0; margin: 0; display: flex; flex-wrap: wrap; gap: .5rem; }
  .ed-skill {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .45rem .9rem; border-radius: 999px;
    background: var(--ed-teal-soft); color: var(--ed-navy);
    font-weight: 600; font-size: .9rem;
  }
  .ed-skill--required { background: var(--ed-ink); color: #fff; }
  .ed-skill--required i { color: var(--ed-yellow); font-size: .75rem; }

  /* ---------- Gallery ---------- */
  .ed-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .75rem; }
  .ed-gallery__item { display: block; aspect-ratio: 4 / 3; border-radius: 12px; overflow: hidden; }
  .ed-gallery__item img { width: 100%; height: 100%; object-fit: cover; transition: transform .35s ease; }
  .ed-gallery__item:hover img { transform: scale(1.04); }
  .ed-gallery__fig { position: relative; margin: 0; }

  /* ---------- Organizer ---------- */
  .ed-org { display: flex; align-items: center; gap: 1rem; }
  .ed-org__avatar {
    flex: none; width: 64px; height: 64px; border-radius: 16px;
    background: var(--ed-yellow); color: var(--ed-ink);
    border: 2px solid var(--ed-ink);
    display: grid; place-items: center;
    font-weight: 800; font-size: 1.3rem; overflow: hidden;
  }
  .ed-org__avatar img { width: 100%; height: 100%; object-fit: cover; }
  .ed-org__name { font-size: 1.15rem; font-weight: 800; margin: 0; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
  .ed-org__meta { margin: .2rem 0 0; color: var(--ed-muted); font-size: .9rem; }
  .ed-contact {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;
    margin: 1.25rem 0 0; padding-top: 1.25rem; border-top: 1px solid var(--ed-line);
  }
  .ed-contact dt { font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--ed-muted); margin-bottom: .2rem; }
  .ed-contact dt i { color: var(--ed-teal); margin-right: .25rem; }
  .ed-contact dd { margin: 0; font-size: .95rem; }

  /* ---------- Similar events ---------- */
  /* Sits on the page background (not the yellow band) so it stays distinct from the yellow footer */
  .ed-similar { background: var(--ed-bg); padding: 0 0 5rem; }
  .ed-similar > .container { position: relative; padding-top: 3.5rem; }
  .ed-similar > .container::before { /* divider aligned with the content edges, not the container padding */
    content: ""; position: absolute; top: 0;
    left: calc(var(--bs-gutter-x) * .5); right: calc(var(--bs-gutter-x) * .5);
    border-top: 1px solid var(--ed-line);
  }
  .ed-similar__head {
    display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between;
    gap: 1rem 2rem; margin-bottom: 2rem;
  }
  .featured-events .ed-similar__title {
    font-size: clamp(1.5rem, 2.6vw, 1.9rem); font-weight: 800;
    text-align: left; text-transform: none; letter-spacing: -.01em;
    color: var(--ed-ink); margin: 0;
  }
  .ed-similar__sub { margin: .35rem 0 0; color: var(--ed-muted); }
  .ed-similar .event-grid { justify-content: flex-start; }

  /* ---------- Modal ---------- */
  .ed-modal { border-radius: 20px; border: 0; overflow: hidden; }
  .ed-modal .modal-header { border-bottom: 1px solid var(--ed-line); padding: 1.25rem 1.5rem; }
  .ed-modal .modal-title { font-size: 1.2rem; font-weight: 800; color: var(--ed-ink); }
  .ed-modal .modal-body { padding: 1.5rem; color: #33464F; }
  .ed-modal .modal-footer { border-top: 0; padding: 0 1.5rem 1.5rem; gap: .5rem; }
  .ed-modal .modal-footer > * { margin: 0; }
  .ed-modal__note { display: flex; gap: .5rem; font-size: .88rem; color: var(--ed-muted); margin: 0; }
  .ed-modal__note i { color: var(--ed-teal); margin-top: .2rem; }

  /* ---------- Mobile apply bar ---------- */
  .ed-mobilebar {
    position: fixed; left: 0; right: 0; bottom: 0; z-index: 1030;
    display: flex; align-items: center; justify-content: space-between; gap: 1rem;
    padding: .75rem 1rem calc(.75rem + env(safe-area-inset-bottom));
    background: #fff;
    border-top: 1px solid var(--ed-line);
    box-shadow: 0 -8px 24px rgba(27,60,83,.12);
    transform: translateY(110%);
    transition: transform .25s ease;
  }
  .ed-mobilebar.is-visible { transform: translateY(0); }
  .ed-mobilebar__info { display: flex; flex-direction: column; line-height: 1.25; font-size: .85rem; color: var(--ed-muted); min-width: 0; }
  .ed-mobilebar__info strong { color: var(--ed-ink); font-size: .95rem; }
  .ed-mobilebar .ed-btn { flex: none; padding-inline: 1.25rem; }

  /* ---------- Responsive ---------- */
  @media (max-width: 991.98px) {
    .ed-sidebar { position: static; }
    .ed-page:has(.ed-mobilebar) { padding-bottom: 76px; }
  }
  @media (max-width: 575.98px) {
    .ed-hero__inner { padding-top: 3rem; padding-bottom: 4rem; } /* clears the photo credit */
    .ed-body { margin-top: -2.5rem; padding-bottom: 2.5rem; }
    .ed-actions { flex-direction: column; }
    .ed-similar { padding-bottom: 3rem; }
    .ed-similar > .container { padding-top: 2.5rem; }
    .ed-similar__head .ed-btn { width: 100%; }
    .ed-similar .event-grid { justify-content: center; }
  }

  @media (prefers-reduced-motion: reduce) {
    .ed-page *, .ed-page *::before, .ed-page *::after { transition: none !important; }
  }
</style>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
  (function () {
    // Prevent double submission of the application
    var form = document.getElementById('applyForm');
    if (form) {
      form.addEventListener('submit', function () {
        var btn = document.getElementById('applySubmit');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Submitting…';
      });
    }

    // Share: native share sheet where available, otherwise copy the link
    var status = document.getElementById('shareStatus');
    document.querySelectorAll('[data-share]').forEach(function (btn) {
      var label = btn.querySelector('[data-share-label]');
      btn.addEventListener('click', function () {
        var data = { title: btn.dataset.title, text: btn.dataset.text, url: btn.dataset.url };
        if (navigator.share) {
          navigator.share(data).catch(function () {});
          return;
        }
        var done = function (msg) {
          label.textContent = msg;
          if (status) status.textContent = msg;
          setTimeout(function () { label.textContent = 'Share'; }, 2200);
        };
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(data.url).then(function () { done('Link copied'); }, function () {
            window.prompt('Copy this link:', data.url);
          });
        } else {
          window.prompt('Copy this link:', data.url);
        }
      });
    });

    // Mobile: reveal the sticky apply bar once the summary card scrolls out of view
    var card = document.getElementById('applyCard');
    var bar = document.getElementById('mobileApplyBar');
    if (card && bar && 'IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        var e = entries[0];
        var show = !e.isIntersecting && e.boundingClientRect.top < 0;
        bar.classList.toggle('is-visible', show);
        bar.setAttribute('aria-hidden', show ? 'false' : 'true');
        bar.querySelectorAll('a, button').forEach(function (el) { el.tabIndex = show ? 0 : -1; });
      }).observe(card);
    }
  })();
</script>
@endpush
