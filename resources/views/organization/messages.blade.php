@extends('layouts.organization-app')

@section('title', 'Messages - OneHelp')
@section('page_title', 'Messages')

@push('styles')
<style>
    .org-chat-card {
        display: grid;
        grid-template-columns: 330px 1fr;
        min-height: 540px;
        height: min(74vh, 700px);
    }

    .org-chat-threads {
        border-right: 1px solid var(--org-line);
        display: flex;
        flex-direction: column;
        min-height: 0;
        background: #fff;
    }

    .org-chat-threads__head {
        padding: 1rem 1.1rem;
        border-bottom: 1px solid var(--org-line);
    }

    .org-chat-threads__list {
        flex: 1;
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    .org-thread-item {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.85rem 1.1rem;
        border-bottom: 1px solid #EEF3F5;
        text-decoration: none;
        color: inherit;
        transition-property: background-color;
        transition-duration: 140ms;
        transition-timing-function: ease-out;
    }

    @media (hover: hover) {
        .org-thread-item:hover {
            background: #F4F8F9;
        }
    }

    .org-thread-item.active {
        background: #E8F2F5;
    }

    .org-chat-avatar {
        width: 42px;
        height: 42px;
        border-radius: 999px;
        background: var(--org-teal-soft);
        color: var(--org-ink);
        display: grid;
        place-items: center;
        font-size: 0.85rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .org-chat-pane {
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        background: #F8FBFC;
    }

    .org-chat-pane__head {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.9rem 1.25rem;
        background: #fff;
        border-bottom: 1px solid var(--org-line);
    }

    .org-chat-stream {
        flex: 1;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }

    .org-msg {
        display: flex;
        flex-direction: column;
        max-width: min(76%, 540px);
    }

    .org-msg--out {
        align-self: flex-end;
        align-items: flex-end;
    }

    .org-msg--in {
        align-self: flex-start;
        align-items: flex-start;
    }

    .org-msg__bubble {
        padding: 0.7rem 0.95rem;
        border-radius: 14px;
        font-size: 0.9rem;
        line-height: 1.48;
        overflow-wrap: anywhere;
    }

    .org-msg--out .org-msg__bubble {
        background: var(--org-ink);
        color: #fff;
        border-bottom-right-radius: 4px;
    }

    .org-msg--in .org-msg__bubble {
        background: #fff;
        color: var(--org-text);
        border: 1px solid var(--org-line);
        border-bottom-left-radius: 4px;
    }

    .org-msg__meta {
        font-size: 0.72rem;
        color: var(--org-muted);
        margin-top: 0.25rem;
        font-variant-numeric: tabular-nums;
    }

    .org-chat-composer {
        padding: 0.85rem 1.15rem;
        background: #fff;
        border-top: 1px solid var(--org-line);
    }

    @media (max-width: 767.98px) {
        .org-chat-card {
            grid-template-columns: 1fr;
            height: auto;
            min-height: 460px;
        }

        .org-chat-card--selected .org-chat-threads {
            display: none;
        }

        .org-chat-card:not(.org-chat-card--selected) .org-chat-pane {
            display: none;
        }

        .org-chat-threads {
            border-right: 0;
            max-height: 70vh;
        }

        .org-chat-pane {
            height: 72vh;
        }
    }
</style>
@endpush

@section('content')
<header class="org-page-head">
    <div>
        <h1 class="org-page-title">Messages</h1>
        <p class="org-page-sub">Coordinate directly with volunteers across your events.</p>
    </div>

    @if($contactableVolunteers->isNotEmpty())
        <div class="org-page-actions">
            <form method="GET" action="{{ route('organization.messages') }}" class="d-flex align-items-center gap-2">
                <label for="newConversationSelect" class="visually-hidden">Start conversation with a volunteer</label>
                <select id="newConversationSelect" name="user_id" class="form-select form-select-sm" data-autosubmit style="min-width: 220px;">
                    <option value="">Message a volunteer…</option>
                    @foreach($contactableVolunteers as $volUser)
                        @php
                            $vName = $volUser->volunteer
                                ? trim($volUser->volunteer->first_name . ' ' . $volUser->volunteer->last_name)
                                : $volUser->email;
                        @endphp
                        <option value="{{ $volUser->user_id }}" @selected(optional($selectedUser)->user_id === $volUser->user_id)>
                            {{ $vName }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    @endif
</header>

@if(session('success'))
    <div class="org-alert org-alert--success" role="status">
        <i class="fas fa-circle-check" aria-hidden="true"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

@if($errors->any())
    <div class="org-alert org-alert--danger" role="alert">
        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
        <div>{{ $errors->first() }}</div>
    </div>
@endif

<section class="org-card" aria-label="Organizer inbox">
    <div class="org-chat-card {{ $selectedUser ? 'org-chat-card--selected' : '' }}">
        {{-- Left Thread List --}}
        <div class="org-chat-threads">
            <div class="org-chat-threads__head">
                <label for="threadSearch" class="visually-hidden">Search conversations</label>
                <input type="search"
                       id="threadSearch"
                       placeholder="Search conversations…"
                       class="form-control form-control-sm">
            </div>

            <div class="org-chat-threads__list" id="orgThreadList">
                @if($conversations->isEmpty())
                    <div class="org-empty py-5">
                        <div class="org-empty__icon">
                            <i class="far fa-envelope" aria-hidden="true"></i>
                        </div>
                        <h3>No messages yet</h3>
                        <p class="mb-0">
                            @if($contactableVolunteers->isNotEmpty())
                                Pick a volunteer from “Message a volunteer…” above to start a conversation.
                            @else
                                Conversations will appear here once volunteers apply or message you.
                            @endif
                        </p>
                    </div>
                @else
                    @foreach($conversations as $conversation)
                        @php
                            $peer = $conversation['user'];
                            $peerName = $peer->volunteer
                                ? trim(($peer->volunteer->first_name ?? '') . ' ' . ($peer->volunteer->last_name ?? ''))
                                : ($peer->email ?? 'Volunteer');
                            $peerInitials = collect(preg_split('/\s+/', trim($peerName)))->filter()->take(2)
                                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'VL';
                            $isSelected = optional($selectedUser)->user_id == $peer->user_id;
                        @endphp
                        <a href="{{ route('organization.messages', ['user_id' => $peer->user_id]) }}"
                           class="org-thread-item {{ $isSelected ? 'active' : '' }}"
                           data-name="{{ mb_strtolower($peerName . ' ' . $peer->email) }}">
                            <div class="org-chat-avatar">{{ $peerInitials }}</div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-baseline gap-2">
                                    <span class="fw-bold text-truncate" style="font-size: 0.9rem; color: var(--org-ink);">
                                        {{ $peerName }}
                                    </span>
                                    @if($conversation['latest_message'])
                                        <span class="text-muted flex-shrink-0" style="font-size: 0.72rem;">
                                            {{ $conversation['latest_message']->created_at->diffForHumans(null, true) }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mb-0 text-muted text-truncate" style="font-size: 0.82rem;">
                                    {{ optional($conversation['latest_message'])->message }}
                                </p>
                                @if($conversation['unread_count'] > 0)
                                    <span class="org-badge org-badge--info mt-1">{{ $conversation['unread_count'] }} new</span>
                                @endif
                            </div>
                        </a>
                    @endforeach
                @endif
            </div>
        </div>

        {{-- Right Conversation Stream --}}
        <div class="org-chat-pane">
            @if($selectedUser)
                @php
                    $selName = $selectedUser->volunteer
                        ? trim(($selectedUser->volunteer->first_name ?? '') . ' ' . ($selectedUser->volunteer->last_name ?? ''))
                        : ($selectedUser->email ?? 'Volunteer');
                    $selInitials = collect(preg_split('/\s+/', trim($selName)))->filter()->take(2)
                        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'VL';
                @endphp
                <div class="org-chat-pane__head">
                    <a href="{{ route('organization.messages') }}"
                       class="org-btn org-btn--secondary org-btn--sm d-md-none"
                       aria-label="Back to conversations">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    </a>
                    <div class="org-chat-avatar">{{ $selInitials }}</div>
                    <div class="min-w-0">
                        <h2 class="fs-6 fw-bold mb-0 text-truncate" style="color: var(--org-ink);">{{ $selName }}</h2>
                        <p class="mb-0 text-muted small">Volunteer</p>
                    </div>
                </div>

                <div class="org-chat-stream" id="orgMessageStream">
                    @if($messages->isEmpty())
                        <div class="org-empty my-auto">
                            <div class="org-empty__icon">
                                <i class="far fa-comment-dots" aria-hidden="true"></i>
                            </div>
                            <h3>Start the conversation</h3>
                            <p class="mb-0">Send a welcome note, shift reminder, or quick question to {{ $selName }}.</p>
                        </div>
                    @else
                        @foreach($messages as $message)
                            @php $isCurrentUser = $message->sender_id == auth()->id(); @endphp
                            <div class="org-msg {{ $isCurrentUser ? 'org-msg--out' : 'org-msg--in' }}">
                                <div class="org-msg__bubble">{{ $message->message }}</div>
                                <div class="org-msg__meta">
                                    {{ \Carbon\Carbon::parse($message->created_at)->format('M j, g:i A') }}
                                    @if($isCurrentUser && $message->is_read)
                                        <span class="ms-1" style="color: var(--org-teal); font-weight: 700;">Read</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                <div class="org-chat-composer">
                    <form method="POST" action="{{ route('organization.messages.send') }}" class="d-flex gap-2 align-items-center">
                        @csrf
                        <input type="hidden" name="receiver_id" value="{{ $selectedUser->user_id }}">
                        <label for="orgMessageInput" class="visually-hidden">Message text</label>
                        <input type="text"
                               id="orgMessageInput"
                               name="message"
                               placeholder="Write a message to {{ $selName }}…"
                               required
                               maxlength="1000"
                               class="form-control">
                        <button type="submit" class="org-btn org-btn--primary org-btn--icon">
                            <i class="fas fa-paper-plane" aria-hidden="true"></i>
                            <span>Send</span>
                        </button>
                    </form>
                </div>
            @else
                <div class="org-empty my-auto">
                    <div class="org-empty__icon">
                        <i class="far fa-comments" aria-hidden="true"></i>
                    </div>
                    <h3>Select a conversation</h3>
                    <p class="mb-0">Choose an active thread on the left or pick a volunteer from the menu above.</p>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('threadSearch');
    var listEl = document.getElementById('orgThreadList');
    if (searchInput && listEl) {
        searchInput.addEventListener('input', function () {
            var q = searchInput.value.trim().toLowerCase();
            listEl.querySelectorAll('.org-thread-item').forEach(function (item) {
                var hay = (item.getAttribute('data-name') || '').toLowerCase();
                item.style.display = hay.indexOf(q) !== -1 ? '' : 'none';
            });
        });
    }

    var stream = document.getElementById('orgMessageStream');
    if (stream) {
        stream.scrollTop = stream.scrollHeight;
    }
});
</script>
@endpush
