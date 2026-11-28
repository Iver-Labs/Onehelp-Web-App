{{-- Event card used on the home page and in "Similar events". Expects $event. --}}
<div class="event-grid-item">
    <div class="event-card">
        <div class="event-image">
            @if($event->images && $event->images->isNotEmpty())
                <img src="{{ asset($event->images->first()->image_url) }}" alt="{{ $event->event_name }}" loading="lazy">
            @else
                <img src="{{ asset('images/community_photo.jpg') }}" alt="{{ $event->event_name }}" loading="lazy">
            @endif
            @include('partials.photo-credit', ['path' => optional($event->images->first())->image_url])
        </div>
        <div class="event-content">
            <h3 class="event-title">{{ $event->event_name }}</h3>
            <p class="event-org">{{ $event->organization->org_name ?? 'Community Partner' }}</p>
            <p class="event-description">{{ Str::limit($event->description, 150) }}</p>
            <div class="event-meta">
                <span><i class="far fa-calendar" aria-hidden="true"></i> {{ \Carbon\Carbon::parse($event->event_date)->format('M d, Y') }}</span>
                <span><i class="far fa-clock" aria-hidden="true"></i> {{ \Carbon\Carbon::parse($event->start_time)->format('g:i A') }}</span>
            </div>
            @if(filled($event->category))
            <div class="event-tags">
                <span class="event-tag">{{ $event->category }}</span>
            </div>
            @endif
            <a href="{{ route('events.show', $event->event_id) }}" class="btn-view-details">View Details</a>
        </div>
    </div>
</div>
