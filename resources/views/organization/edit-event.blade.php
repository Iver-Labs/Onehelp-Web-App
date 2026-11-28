@extends('layouts.organization-app')

@section('title', 'Edit ' . $event->event_name . ' - OneHelp')
@section('page_title', 'Edit Event')

@section('content')
<header class="org-page-head">
    <div>
        <h1 class="org-page-title">Edit Event</h1>
        <p class="org-page-sub">Update schedule, volunteer capacity, or registration details for {{ $event->event_name }}.</p>
    </div>
    <div class="org-page-actions">
        <a href="{{ route('events.show', $event->event_id) }}" class="org-btn org-btn--secondary org-btn--icon">
            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
            <span>View public page</span>
        </a>
        <a href="{{ route('organization.events') }}" class="org-btn org-btn--secondary org-btn--icon">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span>Back to events</span>
        </a>
    </div>
</header>

@include('organization.partials.event-form', [
    'action' => route('organization.events.update', $event->event_id),
    'method' => 'PUT',
    'event' => $event,
    'submitLabel' => 'Save Changes',
    'cancelUrl' => route('organization.events'),
])
@endsection
