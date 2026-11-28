@extends('layouts.organization-app')

@section('title', 'Post Event - OneHelp')
@section('page_title', 'Post Event')

@section('content')
<header class="org-page-head">
    <div>
        <h1 class="org-page-title">Post New Event</h1>
        <p class="org-page-sub">Publish a volunteer opportunity for community members to discover and join.</p>
    </div>
    <div class="org-page-actions">
        <a href="{{ route('organization.events') }}" class="org-btn org-btn--secondary org-btn--icon">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to events</span>
        </a>
    </div>
</header>

@include('organization.partials.event-form', [
    'action' => route('organization.events.store'),
    'method' => 'POST',
    'event' => null,
    'submitLabel' => 'Create Event',
    'cancelUrl' => route('organization.dashboard'),
])
@endsection
