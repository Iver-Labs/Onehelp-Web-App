@extends('layouts.volunteer-app')

@section('title', 'Messages - OneHelp')
@section('page-title', 'Messages')

@section('content')
<div class="vm-head">
    <h2 class="vm-head__title">Organizer messages</h2>
    <p class="vm-head__sub">Ask questions about schedules, roles or requirements directly with organizers.</p>
</div>

<section class="card vm-shell mb-0" aria-label="Conversations">
    <div class="vm-grid {{ $selectedUser ? 'has-selected' : '' }}">
        {{-- Conversation list --}}
        <aside class="vm-list-col">
            <div class="vm-list-head">
                <label for="convSearch" class="visually-hidden">Search conversations</label>
                <div class="vm-search">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="convSearch" class="form-control" placeholder="Search conversations">
                </div>
            </div>

            <div class="vm-list-body">
                @if($conversations->isEmpty())
                    <div class="vol-empty">
                        <span class="vol-empty__icon" aria-hidden="true"><i class="far fa-envelope"></i></span>
                        <h6>No conversations yet</h6>
                        <p>Open any event page and click <strong>Message organizer</strong> to start a conversation.</p>
                        <a href="{{ route('volunteer.events') }}" class="btn btn-outline-secondary vol-btn">Browse events</a>
                    </div>
                @else
                    @foreach($conversations as $conversation)
                        @php
                            $peer = $conversation['user'];
                            $peerName = $peer->organization->org_name ?? $peer->email;
                            $peerInitials = mb_strtoupper(mb_substr($peerName, 0, 2));
                            $isSelected = $selectedUser && (int) $selectedUser->user_id === (int) $peer->user_id;
                        @endphp
                        <a href="{{ route('volunteer.messages', ['user_id' => $peer->user_id]) }}"
                           class="vm-conv {{ $isSelected ? 'is-active' : '' }}"
                           data-conv-name="{{ strtolower($peerName) }}">
                            <span class="vm-conv__avatar" aria-hidden="true">{{ $peerInitials }}</span>
                            <div class="vm-conv__body">
                                <div class="vm-conv__top">
                                    <strong>{{ $peerName }}</strong>
                                    @if($conversation['latest_message'])
                                        <time>{{ $conversation['latest_message']->created_at->diffForHumans(null, true) }}</time>
                                    @endif
                                </div>
                                <div class="vm-conv__preview">
                                    {{ $conversation['latest_message'] ? Str::limit($conversation['latest_message']->message, 52) : 'Start chatting' }}
                                </div>
                                @if($conversation['unread_count'] > 0)
                                    <span class="vm-unread">{{ $conversation['unread_count'] }} new</span>
                                @endif
                            </div>
                        </a>
                    @endforeach
                    <div class="vol-empty" id="convEmptyFiltered" hidden>
                        <p class="mb-0">No conversations match your search.</p>
                    </div>
                @endif
            </div>
        </aside>

        {{-- Thread --}}
        <div class="vm-thread-col">
            @if($selectedUser)
                @php
                    $selName = $selectedUser->organization->org_name ?? $selectedUser->email;
                    $selInitials = mb_strtoupper(mb_substr($selName, 0, 2));
                @endphp
                <div class="vm-thread-head">
                    <a href="{{ route('volunteer.messages') }}" class="btn btn-sm btn-outline-secondary d-md-none me-1" aria-label="All conversations">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    </a>
                    <span class="vm-conv__avatar vm-conv__avatar--teal" aria-hidden="true">{{ $selInitials }}</span>
                    <div>
                        <h3 class="vm-thread-head__name">{{ $selName }}</h3>
                        <p class="vm-thread-head__role">{{ $selectedUser->organization ? 'Organizer' : 'Member' }}</p>
                    </div>
                </div>

                <div class="vm-thread-body">
                    @forelse($messages as $message)
                        @php $isMine = (int) $message->sender_id === (int) auth()->id(); @endphp
                        <div class="vm-msg {{ $isMine ? 'is-mine' : 'is-theirs' }}">
                            <div class="vm-msg__bubble">{{ $message->message }}</div>
                            <div class="vm-msg__meta">
                                {{ $message->created_at->format('M j, g:i A') }}
                                @if($isMine && $message->is_read)
                                    <span class="vm-read" title="Read">· Read</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="vol-empty my-auto">
                            <span class="vol-empty__icon" aria-hidden="true"><i class="far fa-comment-dots"></i></span>
                            <h6>Say hello to {{ $selName }}</h6>
                            <p>Send a message below to ask about schedules, expectations or logistics.</p>
                        </div>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('volunteer.messages.send') }}" class="vm-composer">
                    @csrf
                    <input type="hidden" name="receiver_id" value="{{ $selectedUser->user_id }}">
                    <label for="msgInput" class="visually-hidden">Message</label>
                    <input type="text" id="msgInput" name="message" class="form-control" placeholder="Write a message…" required maxlength="1000">
                    <button type="submit" class="btn btn-primary vol-btn flex-shrink-0">Send</button>
                </form>
            @else
                <div class="vol-empty my-auto">
                    <span class="vol-empty__icon" aria-hidden="true"><i class="far fa-comments"></i></span>
                    <h6>Select a conversation</h6>
                    <p>Choose a thread on the left, or click <strong>Message organizer</strong> on any event page.</p>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('styles')
<style>
    .vm-head { margin-bottom: 1.25rem; }
    .vm-head__title { font-size: 1.55rem; font-weight: 800; color: var(--vol-ink); margin: 0; }
    .vm-head__sub { color: var(--vol-muted); margin: .2rem 0 0; font-size: .95rem; }

    .vm-shell { padding: 0; overflow: hidden; }
    .vm-grid { display: grid; grid-template-columns: 320px minmax(0, 1fr); height: 580px; }

    .vm-list-col { display: flex; flex-direction: column; border-right: 1px solid var(--vol-line); min-height: 0; background: #fff; }
    .vm-list-head { padding: 1rem; border-bottom: 1px solid var(--vol-line); }
    .vm-search { position: relative; }
    .vm-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: var(--vol-muted); pointer-events: none; }
    .vm-search .form-control { padding-left: 2.3rem; }
    .vm-list-body { flex: 1; overflow-y: auto; overscroll-behavior: contain; }

    .vm-conv {
        display: flex; align-items: flex-start; gap: .75rem;
        padding: .9rem 1rem; border-bottom: 1px solid #EEF2F4;
        text-decoration: none; color: inherit;
        transition: background-color .15s ease;
    }
    .vm-conv.is-active { background: var(--vol-teal-soft); }
    .vm-conv__avatar {
        flex: none; width: 40px; height: 40px; border-radius: 50%;
        display: grid; place-items: center; background: var(--vol-accent); color: var(--vol-ink);
        font-weight: 800; font-size: .82rem;
    }
    .vm-conv__avatar--teal { background: var(--vol-teal); color: #fff; }
    .vm-conv__body { flex: 1; min-width: 0; }
    .vm-conv__top { display: flex; justify-content: space-between; align-items: baseline; gap: .5rem; }
    .vm-conv__top strong { font-size: .9rem; color: var(--vol-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .vm-conv__top time { flex: none; font-size: .74rem; color: var(--vol-muted); }
    .vm-conv__preview { font-size: .82rem; color: var(--vol-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: .15rem; }
    .vm-unread { display: inline-block; margin-top: .35rem; padding: .1rem .5rem; border-radius: 999px; background: var(--vol-teal); color: #fff; font-size: .7rem; font-weight: 700; }

    .vm-thread-col { display: flex; flex-direction: column; min-height: 0; background: #FAFCFC; }
    .vm-thread-head { display: flex; align-items: center; gap: .75rem; padding: .95rem 1.25rem; border-bottom: 1px solid var(--vol-line); background: #fff; }
    .vm-thread-head__name { font-size: 1rem; font-weight: 800; color: var(--vol-ink); margin: 0; }
    .vm-thread-head__role { font-size: .78rem; color: var(--vol-muted); margin: 0; }
    .vm-thread-body { flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 1.25rem; display: flex; flex-direction: column; gap: .85rem; }

    .vm-msg { display: flex; flex-direction: column; max-width: 75%; }
    .vm-msg.is-mine { align-self: flex-end; align-items: flex-end; }
    .vm-msg.is-theirs { align-self: flex-start; align-items: flex-start; }
    .vm-msg__bubble { padding: .7rem 1rem; border-radius: 14px; font-size: .92rem; line-height: 1.5; overflow-wrap: anywhere; }
    .vm-msg.is-mine .vm-msg__bubble { background: var(--vol-teal); color: #fff; border-bottom-right-radius: 4px; }
    .vm-msg.is-theirs .vm-msg__bubble { background: #fff; border: 1px solid var(--vol-line); color: var(--vol-text); border-bottom-left-radius: 4px; }
    .vm-msg__meta { font-size: .72rem; color: var(--vol-muted); margin-top: .25rem; }
    .vm-read { color: var(--vol-teal); font-weight: 600; }

    .vm-composer { display: flex; gap: .6rem; padding: .9rem 1.25rem; border-top: 1px solid var(--vol-line); background: #fff; }

    @media (hover: hover) {
        .vm-conv:hover { background: var(--vol-bg); }
        .vm-conv.is-active:hover { background: var(--vol-teal-soft); }
    }

    @media (max-width: 767.98px) {
        .vm-grid { grid-template-columns: 1fr; height: auto; min-height: 460px; }
        .vm-grid:not(.has-selected) .vm-thread-col { display: none; }
        .vm-grid.has-selected .vm-list-col { display: none; }
        .vm-thread-col { min-height: 480px; }
    }
</style>
@endpush

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var search = document.getElementById('convSearch');
    var items = document.querySelectorAll('.vm-conv');
    var empty = document.getElementById('convEmptyFiltered');
    if (!search || !items.length) return;

    search.addEventListener('input', function () {
        var q = search.value.trim().toLowerCase();
        var visible = 0;
        items.forEach(function (el) {
            var match = q === '' || (el.getAttribute('data-conv-name') || '').includes(q) || el.textContent.toLowerCase().includes(q);
            el.hidden = !match;
            if (match) visible++;
        });
        if (empty) empty.hidden = visible > 0;
    });
})();
</script>
@endpush
