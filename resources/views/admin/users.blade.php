@extends('layouts.admin-app')

@section('title', 'Manage Users')
@section('page-title', 'User Management')

@php
    $tabs = [
        'all' => ['label' => 'All', 'value' => null],
        'volunteer' => ['label' => 'Volunteers', 'value' => 'volunteer'],
        'organization' => ['label' => 'Organizations', 'value' => 'organization'],
        'admin' => ['label' => 'Admins', 'value' => 'admin'],
    ];
    $roles = [
        'volunteer' => ['label' => 'Volunteer', 'icon' => 'fa-hand-holding-heart'],
        'organization' => ['label' => 'Organization', 'icon' => 'fa-building'],
        'admin' => ['label' => 'Admin', 'icon' => 'fa-user-shield'],
    ];

    // Query string helpers: keep the current filters, reset to page 1
    $baseQuery = array_filter(['type' => $type, 'status' => $status, 'search' => $search, 'sort' => $sort, 'dir' => $dir], fn ($v) => filled($v));
    $urlWith = fn (array $changes) => route('admin.users', array_filter(array_merge($baseQuery, $changes), fn ($v) => filled($v)));

    $sortLink = function (string $column) use ($sort, $dir, $urlWith) {
        $nextDir = $sort === $column ? ($dir === 'asc' ? 'desc' : 'asc') : ($column === 'name' ? 'asc' : 'desc');
        return $urlWith(['sort' => $column, 'dir' => $nextDir]);
    };
    $ariaSort = fn (string $column) => $sort === $column ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none';
    $sortIcon = fn (string $column) => $sort !== $column ? 'fa-sort' : ($dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down');

    $displayName = function ($user) {
        if ($user->user_type === 'volunteer' && $user->volunteer) {
            $n = trim($user->volunteer->first_name . ' ' . $user->volunteer->last_name);
            if ($n !== '') return $n;
        }
        if ($user->user_type === 'organization' && $user->organization) {
            return $user->organization->org_name;
        }
        return $user->user_type === 'admin' ? 'Administrator' : $user->email;
    };
    $initials = function (string $name) {
        $words = preg_split('/[\s@._-]+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        return mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2)))) ?: '?';
    };
    $hasFilters = filled($search) || filled($status);
@endphp

@section('content')
<section class="card um" aria-labelledby="usersHeading">
    {{-- Header --}}
    <div class="al-head">
        <div>
            <h2 class="al-title" id="usersHeading">Users</h2>
            <p class="al-sub">
                @if($users->total() > 0)
                    Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} {{ \Illuminate\Support\Str::plural('user', $users->total()) }}
                @else
                    No users to show
                @endif
            </p>
        </div>
        <a href="{{ route('reports.export.users') }}" class="btn btn-outline-secondary al-btn">
            <i class="fas fa-file-excel" aria-hidden="true"></i> Export to Excel
        </a>
    </div>

    {{-- Type tabs with counts --}}
    <nav class="al-tabs" aria-label="User type">
        @foreach($tabs as $key => $tab)
            @php $active = $type === $tab['value']; @endphp
            <a href="{{ $urlWith(['type' => $tab['value'], 'page' => null]) }}" class="al-tab {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>
                {{ $tab['label'] }}
                <span class="al-tab__count">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Toolbar --}}
    <form method="GET" action="{{ route('admin.users') }}" class="al-toolbar" role="search" id="usersFilter">
        @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <div class="al-search">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <label for="umSearch" class="visually-hidden">Search users</label>
            <input type="search" id="umSearch" name="search" class="form-control" placeholder="Search name or email" value="{{ $search }}">
        </div>
        <label for="umStatus" class="visually-hidden">Status</label>
        <select id="umStatus" name="status" class="form-select al-status" data-autosubmit>
            <option value="">Any status</option>
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="inactive" @selected($status === 'inactive')>Inactive</option>
        </select>
        <button type="submit" class="btn btn-primary al-btn">Apply</button>
        @if($hasFilters)
            <a href="{{ $urlWith(['search' => null, 'status' => null, 'page' => null]) }}" class="al-clear">Clear</a>
        @endif
    </form>

    {{-- Table --}}
    @if($users->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-hover al-table">
                <thead>
                    <tr>
                        <th scope="col" aria-sort="{{ $ariaSort('name') }}">
                            <a href="{{ $sortLink('name') }}" class="al-sort">User <i class="fas {{ $sortIcon('name') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="d-none d-md-table-cell">Role</th>
                        <th scope="col" class="d-none d-md-table-cell">Status</th>
                        <th scope="col" class="d-none d-md-table-cell" aria-sort="{{ $ariaSort('last_login') }}">
                            <a href="{{ $sortLink('last_login') }}" class="al-sort">Last active <i class="fas {{ $sortIcon('last_login') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="d-none d-lg-table-cell" aria-sort="{{ $ariaSort('joined') }}">
                            <a href="{{ $sortLink('joined') }}" class="al-sort">Joined <i class="fas {{ $sortIcon('joined') }}" aria-hidden="true"></i></a>
                        </th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        @php
                            $name = $displayName($user);
                            $role = $roles[$user->user_type] ?? ['label' => ucfirst($user->user_type), 'icon' => 'fa-user'];
                            $isSelf = $user->user_id === auth()->id();
                            $logo = $user->user_type === 'organization' && $user->organization && $user->organization->logo_image
                                ? asset('storage/' . $user->organization->logo_image) : null;
                        @endphp
                        <tr class="{{ $user->is_active ? '' : 'is-inactive' }}">
                            <td>
                                <div class="al-user">
                                    <span class="al-avatar al-avatar--{{ $user->user_type }}" aria-hidden="true">
                                        @if($logo)<img src="{{ $logo }}" alt="">@else{{ $initials($name) }}@endif
                                    </span>
                                    <div class="al-user__text">
                                        <button type="button" class="al-user__name" data-drawer="user-{{ $user->user_id }}">
                                            {{ $name }}
                                            @if($isSelf)<span class="al-you">You</span>@endif
                                        </button>
                                        <div class="al-user__email al-truncate" title="{{ $user->email }}">{{ $user->email }}</div>
                                        <div class="al-user__meta d-md-none">
                                            <span class="al-role al-role--{{ $user->user_type }}"><i class="fas {{ $role['icon'] }}" aria-hidden="true"></i> {{ $role['label'] }}</span>
                                            <span class="al-status al-status--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <span class="al-role al-role--{{ $user->user_type }}">
                                    <i class="fas {{ $role['icon'] }}" aria-hidden="true"></i> {{ $role['label'] }}
                                </span>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <span class="al-status al-status--{{ $user->is_active ? 'active' : 'inactive' }}">
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="d-none d-md-table-cell al-muted">
                                @if($user->last_login)
                                    <time datetime="{{ $user->last_login->toIso8601String() }}" title="{{ $user->last_login->format('M j, Y g:i A') }}">{{ $user->last_login->diffForHumans() }}</time>
                                @else
                                    Never
                                @endif
                            </td>
                            <td class="d-none d-lg-table-cell al-muted">
                                @if($user->created_at)
                                    <time datetime="{{ $user->created_at->toDateString() }}">{{ $user->created_at->format('M j, Y') }}</time>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button type="button" class="al-more" data-bs-toggle="dropdown" aria-expanded="false"
                                            data-bs-popper-config='{"strategy":"fixed"}'
                                            aria-label="Actions for {{ $name }}">
                                        <i class="fas fa-ellipsis" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end al-menu">
                                        <li>
                                            <button type="button" class="dropdown-item" data-drawer="user-{{ $user->user_id }}">
                                                <i class="far fa-id-card" aria-hidden="true"></i> View profile
                                            </button>
                                        </li>
                                        @unless($isSelf)
                                            <li>
                                                <form method="POST" action="{{ route('admin.users.toggle-status', $user->user_id) }}">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item">
                                                        @if($user->is_active)
                                                            <i class="fas fa-ban" aria-hidden="true"></i> Deactivate
                                                        @else
                                                            <i class="fas fa-circle-check" aria-hidden="true"></i> Activate
                                                        @endif
                                                    </button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <button type="button" class="dropdown-item al-danger"
                                                        data-bs-toggle="modal" data-bs-target="#deleteUserModal"
                                                        data-delete-url="{{ route('admin.users.delete', $user->user_id) }}"
                                                        data-delete-name="{{ $name }}">
                                                    <i class="far fa-trash-can" aria-hidden="true"></i> Delete user…
                                                </button>
                                            </li>
                                        @endunless
                                    </ul>
                                </div>

                                {{-- Profile drawer content, copied into the shared drawer on demand --}}
                                <template id="drawer-tpl-user-{{ $user->user_id }}">
                                    <div class="al-profile">
                                        <div class="al-profile__head">
                                            <span class="al-avatar al-avatar--lg al-avatar--{{ $user->user_type }}" aria-hidden="true">
                                                @if($logo)<img src="{{ $logo }}" alt="">@else{{ $initials($name) }}@endif
                                            </span>
                                            <div>
                                                <div class="al-profile__name">{{ $name }}</div>
                                                <div class="al-user__email">{{ $user->email }}</div>
                                                <div class="al-profile__chips">
                                                    <span class="al-role al-role--{{ $user->user_type }}"><i class="fas {{ $role['icon'] }}" aria-hidden="true"></i> {{ $role['label'] }}</span>
                                                    <span class="al-status al-status--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <h3 class="al-profile__section">Account</h3>
                                        <dl class="al-dl">
                                            <div><dt>Joined</dt><dd>{{ $user->created_at ? $user->created_at->format('M j, Y') : '—' }}</dd></div>
                                            <div><dt>Last active</dt><dd>{{ $user->last_login ? $user->last_login->format('M j, Y g:i A') : 'Never' }}</dd></div>
                                            <div><dt>Email</dt><dd>{{ $user->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
                                            <div><dt>User ID</dt><dd>{{ $user->user_id }}</dd></div>
                                        </dl>

                                        @if($user->user_type === 'volunteer' && $user->volunteer)
                                            @php $v = $user->volunteer; @endphp
                                            <h3 class="al-profile__section">Volunteer</h3>
                                            <div class="al-stats">
                                                <div><strong>{{ $v->registrations_count }}</strong><span>Applications</span></div>
                                                <div><strong>{{ (int) $v->events_completed }}</strong><span>Completed</span></div>
                                                <div><strong>{{ (float) $v->total_hours + 0 }}</strong><span>Hours</span></div>
                                            </div>
                                            <dl class="al-dl">
                                                @if($v->phone)<div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $v->phone) }}">{{ $v->phone }}</a></dd></div>@endif
                                                @if($v->location || $v->address)<div><dt>Location</dt><dd>{{ $v->location ?: $v->address }}</dd></div>@endif
                                            </dl>
                                            @if($v->bio)<p class="al-profile__bio">{{ $v->bio }}</p>@endif
                                        @elseif($user->user_type === 'organization' && $user->organization)
                                            @php $o = $user->organization; @endphp
                                            <h3 class="al-profile__section">Organization</h3>
                                            <div class="al-stats">
                                                <div><strong>{{ $o->events_count }}</strong><span>Events</span></div>
                                                <div><strong>{{ $o->is_verified ? 'Yes' : 'No' }}</strong><span>Verified</span></div>
                                                <div><strong>{{ $o->founded_year ?: '—' }}</strong><span>Founded</span></div>
                                            </div>
                                            <dl class="al-dl">
                                                @if($o->org_type)<div><dt>Type</dt><dd>{{ $o->org_type }}</dd></div>@endif
                                                @if($o->contact_person)<div><dt>Contact</dt><dd>{{ $o->contact_person }}</dd></div>@endif
                                                @if($o->phone)<div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $o->phone) }}">{{ $o->phone }}</a></dd></div>@endif
                                                @if($o->address)<div><dt>Address</dt><dd>{{ $o->address }}</dd></div>@endif
                                            </dl>
                                            @if($o->description)<p class="al-profile__bio">{{ $o->description }}</p>@endif
                                        @endif

                                        <div class="al-profile__actions">
                                            @if($isSelf)
                                                <p class="al-muted mb-0">This is your account.</p>
                                            @else
                                                <form method="POST" action="{{ route('admin.users.toggle-status', $user->user_id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-secondary al-btn">
                                                        {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-outline-danger al-btn"
                                                        data-bs-toggle="modal" data-bs-target="#deleteUserModal"
                                                        data-delete-url="{{ route('admin.users.delete', $user->user_id) }}"
                                                        data-delete-name="{{ $name }}">
                                                    Delete user…
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <nav class="al-pagination" aria-label="Users pages">
                {{ $users->links('pagination::bootstrap-5') }}
            </nav>
        @endif
    @else
        <div class="al-empty">
            <span class="al-empty__icon" aria-hidden="true"><i class="fas fa-user-slash"></i></span>
            @if($hasFilters)
                <h3>No users match your filters</h3>
                <p>Try a different name, email or status.</p>
                <a href="{{ $urlWith(['search' => null, 'status' => null, 'page' => null]) }}" class="btn btn-outline-secondary al-btn">Clear filters</a>
            @else
                <h3>No {{ $type ? strtolower($tabs[$type]['label']) : 'users' }} yet</h3>
                <p>New accounts will appear here as people sign up.</p>
            @endif
        </div>
    @endif
</section>

@include('admin.partials.list-drawer', ['drawerTitle' => 'User profile'])

{{-- Shared delete confirmation --}}
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" class="modal-content al-modal" id="deleteUserForm">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h2 class="modal-title" id="deleteUserTitle">Delete <span data-delete-target>this user</span>?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">They won’t be able to log in, and they’ll be removed from this list.</p>
                <p class="al-muted mb-0">Their event history is kept. If you only want to stop them logging in for now, deactivate the account instead.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary al-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger al-btn">Delete user</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
    @include('admin.partials.list-styles')
@endpush

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    // Delete confirmation: fill the shared modal from the button that opened it
    var modal = document.getElementById('deleteUserModal');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            if (!btn) return;
            document.getElementById('deleteUserForm').setAttribute('action', btn.getAttribute('data-delete-url'));
            modal.querySelector('[data-delete-target]').textContent = btn.getAttribute('data-delete-name');
            var openDrawer = document.querySelector('#listDrawer.show');
            if (openDrawer) bootstrap.Offcanvas.getOrCreateInstance(openDrawer).hide();
        });
        document.getElementById('deleteUserForm').addEventListener('submit', function (e) {
            if (!this.getAttribute('action')) { e.preventDefault(); return; }
            var submit = this.querySelector('[type="submit"]');
            submit.disabled = true;
            submit.textContent = 'Deleting…';
        });
    }
})();
</script>
@endpush
