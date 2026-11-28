<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Volunteer;
use App\Models\Organization;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\OrganizationVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AdminController extends Controller
{
    /** Date ranges (in days) the dashboard can show */
    private const DASHBOARD_RANGES = [7, 30, 90];

    /**
     * Display the admin dashboard
     */
    public function dashboard(Request $request)
    {
        $range = in_array((int) $request->query('range'), self::DASHBOARD_RANGES, true)
            ? (int) $request->query('range')
            : 30;

        // Current period = the last $range days including today; previous = the $range days before it
        $periodStart = now()->startOfDay()->subDays($range - 1);
        $periodEnd = now();
        $prevStart = $periodStart->copy()->subDays($range);
        $prevEnd = $periodStart->copy()->subSecond();
        $today = now()->toDateString();

        $between = fn ($query, $column, $from, $to) => $query->whereBetween($column, [$from, $to]);
        $periodCounts = function ($model, $column = 'created_at') use ($between, $periodStart, $periodEnd, $prevStart, $prevEnd) {
            return [
                'current' => $between($model::query(), $column, $periodStart, $periodEnd)->count(),
                'previous' => $between($model::query(), $column, $prevStart, $prevEnd)->count(),
            ];
        };

        $kpis = [
            'users' => ['total' => User::count()] + $periodCounts(User::class),
            'organizations' => ['total' => Organization::count()] + $periodCounts(Organization::class),
            'activeEvents' => [
                'total' => Event::where('status', 'open')->where('event_date', '>=', $today)->count(),
            ] + $periodCounts(Event::class),
            'registrations' => ['total' => EventRegistration::count()] + $periodCounts(EventRegistration::class),
        ];

        $stats = [
            'totalVolunteers' => Volunteer::count(),
            'totalEvents' => Event::count(),
            'completedEvents' => Event::where('event_date', '<', $today)->count(),
            'pendingVerifications' => OrganizationVerification::where('status', 'pending')->count(),
            'pendingRegistrations' => EventRegistration::where('status', 'pending')->count(),
            'approvedRegistrations' => EventRegistration::where('status', 'approved')->count(),
        ];

        $attention = $this->getAttentionItems($stats);
        $upcomingEvents = Event::with('organization')
            ->where('status', 'open')
            ->where('event_date', '>=', $today)
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->take(6)
            ->get();
        $trend = $this->getTrendData($range, $periodStart);
        $activities = $this->getRecentActivities();

        return view('admin.dashboard', compact(
            'range', 'kpis', 'stats', 'attention', 'upcomingEvents', 'trend', 'activities'
        ));
    }

    /**
     * Things an admin should act on, most urgent first
     */
    private function getAttentionItems(array $stats)
    {
        $items = [];

        if ($stats['pendingVerifications'] > 0) {
            $n = $stats['pendingVerifications'];
            $items[] = [
                'tone' => 'warning',
                'icon' => 'fa-building-circle-check',
                'title' => $n . ' organization ' . ($n === 1 ? 'verification' : 'verifications') . ' waiting for review',
                'detail' => 'Organizations can’t be trusted publicly until they’re verified.',
                'action' => 'Review',
                'url' => route('admin.verifications'),
            ];
        }

        // Events in the next 14 days with under a quarter of spots filled
        $lowSignup = Event::where('status', 'open')
            ->whereBetween('event_date', [now()->toDateString(), now()->addDays(14)->toDateString()])
            ->where('max_volunteers', '>', 0)
            ->whereRaw('registered_count * 4 < max_volunteers')
            ->orderBy('event_date')
            ->take(3)
            ->get();
        foreach ($lowSignup as $event) {
            $days = (int) now()->startOfDay()->diffInDays(Carbon::parse($event->event_date)->startOfDay(), false);
            $items[] = [
                'tone' => $days <= 7 ? 'serious' : 'warning',
                'icon' => 'fa-user-clock',
                'title' => "{$event->event_name} has few sign-ups",
                'detail' => ($days <= 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : "In {$days} days"))
                    . " · {$event->registered_count} of {$event->max_volunteers} spots filled",
                'action' => 'View event',
                'url' => route('events.show', $event->event_id),
            ];
        }

        if ($stats['pendingRegistrations'] > 0) {
            $n = $stats['pendingRegistrations'];
            $items[] = [
                'tone' => 'info',
                'icon' => 'fa-hourglass-half',
                'title' => $n . ' volunteer ' . ($n === 1 ? 'application' : 'applications') . ' awaiting organizers',
                'detail' => 'Organizers approve these; follow up if they sit for long.',
                'action' => 'See events',
                'url' => route('admin.events'),
            ];
        }

        return $items;
    }

    /**
     * New users, events and registrations per day (7/30 days) or per week (90 days)
     */
    private function getTrendData(int $range, Carbon $periodStart)
    {
        $weekly = $range > 30;
        $buckets = [];
        $cursor = $periodStart->copy();
        while ($cursor->lte(now())) {
            $key = $weekly ? $cursor->copy()->startOfWeek()->toDateString() : $cursor->toDateString();
            $buckets[$key] ??= [
                'label' => $weekly
                    ? 'Week of ' . $cursor->copy()->startOfWeek()->format('M j')
                    : $cursor->format('M j'),
                'short' => $weekly ? $cursor->copy()->startOfWeek()->format('M j') : $cursor->format('M j'),
                'users' => 0, 'events' => 0, 'registrations' => 0,
            ];
            $cursor->addDay();
        }

        $sources = [
            'users' => User::query(),
            'events' => Event::query(),
            'registrations' => EventRegistration::query(),
        ];
        foreach ($sources as $series => $query) {
            $rows = $query->where('created_at', '>=', $periodStart)
                ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
                ->groupBy('day')
                ->pluck('total', 'day');
            foreach ($rows as $day => $total) {
                $date = Carbon::parse($day);
                $key = $weekly ? $date->startOfWeek()->toDateString() : $date->toDateString();
                if (isset($buckets[$key])) {
                    $buckets[$key][$series] += (int) $total;
                }
            }
        }

        $buckets = array_values($buckets);

        return [
            'weekly' => $weekly,
            'labels' => array_column($buckets, 'short'),
            'tooltips' => array_column($buckets, 'label'),
            'series' => [
                'users' => array_column($buckets, 'users'),
                'events' => array_column($buckets, 'events'),
                'registrations' => array_column($buckets, 'registrations'),
            ],
            'rows' => $buckets,
        ];
    }

    /**
     * Latest activity across the platform (people, events, applications, verifications)
     */
    private function getRecentActivities()
    {
        $activities = collect();

        $displayName = function ($user) {
            if (! $user) {
                return 'Unknown user';
            }
            if ($user->user_type === 'volunteer' && $user->volunteer) {
                return trim($user->volunteer->first_name . ' ' . $user->volunteer->last_name) ?: $user->email;
            }
            if ($user->user_type === 'organization' && $user->organization) {
                return $user->organization->org_name;
            }
            return $user->email;
        };

        User::with(['volunteer', 'organization'])->whereNotNull('created_at')
            ->orderByDesc('created_at')->take(10)->get()
            ->each(function ($user) use ($activities, $displayName) {
                $activities->push([
                    'type' => 'people',
                    'icon' => match ($user->user_type) {
                        'organization' => 'fa-building',
                        'admin' => 'fa-user-shield',
                        default => 'fa-user-plus',
                    },
                    'subject' => $displayName($user),
                    'text' => match ($user->user_type) {
                        'organization' => 'joined as an organization',
                        'admin' => 'was added as an admin',
                        default => 'signed up as a volunteer',
                    },
                    'meta' => $user->email,
                    'url' => route('admin.users', ['search' => $user->email]),
                    'at' => Carbon::parse($user->created_at),
                ]);
            });

        Event::with('organization')->whereNotNull('created_at')
            ->orderByDesc('created_at')->take(10)->get()
            ->each(function ($event) use ($activities) {
                $activities->push([
                    'type' => 'events',
                    'icon' => 'fa-calendar-plus',
                    'subject' => $event->organization->org_name ?? 'An organization',
                    'text' => 'created ' . $event->event_name,
                    'meta' => Carbon::parse($event->event_date)->format('M j, Y'),
                    'url' => route('events.show', $event->event_id),
                    'at' => Carbon::parse($event->created_at),
                ]);
            });

        EventRegistration::with(['volunteer', 'event'])->whereNotNull('created_at')
            ->orderByDesc('created_at')->take(10)->get()
            ->each(function ($registration) use ($activities) {
                $name = $registration->volunteer
                    ? trim($registration->volunteer->first_name . ' ' . $registration->volunteer->last_name)
                    : 'A volunteer';
                $activities->push([
                    'type' => 'registrations',
                    'icon' => 'fa-clipboard-check',
                    'subject' => $name ?: 'A volunteer',
                    'text' => 'applied to ' . ($registration->event->event_name ?? 'an event'),
                    'meta' => ucfirst($registration->status ?? 'pending'),
                    'url' => $registration->event ? route('events.show', $registration->event_id) : null,
                    'at' => Carbon::parse($registration->created_at),
                ]);
            });

        OrganizationVerification::with('organization')->whereNotNull('submitted_at')
            ->orderByDesc('submitted_at')->take(10)->get()
            ->each(function ($verification) use ($activities) {
                $activities->push([
                    'type' => 'verifications',
                    'icon' => 'fa-file-shield',
                    'subject' => $verification->organization->org_name ?? 'An organization',
                    'text' => 'requested verification',
                    'meta' => ucfirst($verification->status ?? 'pending'),
                    'url' => route('admin.verifications'),
                    'at' => Carbon::parse($verification->submitted_at),
                ]);
            });

        return $activities->sortByDesc('at')->take(15)->values();
    }

    /**
     * Display all users
     */
    public function users(Request $request)
    {
        $types = ['volunteer', 'organization', 'admin'];
        $type = in_array($request->query('type'), $types, true) ? $request->query('type') : null;
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : null;
        $search = trim((string) $request->query('search', ''));

        $sorts = ['name', 'last_login', 'joined'];
        $sort = in_array($request->query('sort'), $sorts, true) ? $request->query('sort') : 'joined';
        $defaultDir = $sort === 'name' ? 'asc' : 'desc';
        $dir = in_array($request->query('dir'), ['asc', 'desc'], true) ? $request->query('dir') : $defaultDir;

        // Search + status apply to the list and to the tab counts; the type is the tab itself
        $filtered = function () use ($search, $status) {
            $query = User::query();
            if ($search !== '') {
                $term = '%' . $search . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('users.email', 'like', $term)
                      ->orWhereHas('volunteer', function ($v) use ($term) {
                          $v->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term);
                      })
                      ->orWhereHas('organization', function ($o) use ($term) {
                          $o->where('org_name', 'like', $term);
                      });
                });
            }
            if ($status) {
                $query->where('users.is_active', $status === 'active');
            }
            return $query;
        };

        $typeCounts = $filtered()->selectRaw('user_type, COUNT(*) as total')->groupBy('user_type')->pluck('total', 'user_type');
        $counts = ['all' => (int) $typeCounts->sum()];
        foreach ($types as $t) {
            $counts[$t] = (int) ($typeCounts[$t] ?? 0);
        }

        $query = $filtered()
            ->select('users.*')
            ->with([
                'volunteer' => fn ($q) => $q->withCount('registrations'),
                'organization' => fn ($q) => $q->withCount('events'),
            ]);
        if ($type) {
            $query->where('users.user_type', $type);
        }

        switch ($sort) {
            case 'name':
                // Display name = volunteer name, else organization name, else email (portable SQL, no CONCAT)
                $query->leftJoin('volunteers', 'volunteers.user_id', '=', 'users.user_id')
                      ->leftJoin('organizations', 'organizations.user_id', '=', 'users.user_id')
                      ->orderByRaw("LOWER(COALESCE(volunteers.first_name, organizations.org_name, users.email)) {$dir}")
                      ->orderByRaw("LOWER(COALESCE(volunteers.last_name, '')) {$dir}");
                break;
            case 'last_login':
                // Users who never logged in always go last
                $query->orderByRaw('CASE WHEN users.last_login IS NULL THEN 1 ELSE 0 END')
                      ->orderBy('users.last_login', $dir);
                break;
            default:
                $query->orderBy('users.created_at', $dir);
        }
        $query->orderBy('users.user_id', 'desc');

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users', compact('users', 'counts', 'type', 'status', 'search', 'sort', 'dir'));
    }

    /**
     * Display all organizations
     */
    public function organizations(Request $request)
    {
        $states = ['verified', 'pending', 'unverified'];
        $state = in_array($request->query('state'), $states, true) ? $request->query('state') : null;
        $orgType = trim((string) $request->query('org_type', ''));
        $search = trim((string) $request->query('search', ''));

        $sorts = ['name', 'events', 'joined'];
        $sort = in_array($request->query('sort'), $sorts, true) ? $request->query('sort') : 'joined';
        $dir = in_array($request->query('dir'), ['asc', 'desc'], true)
            ? $request->query('dir')
            : ($sort === 'name' ? 'asc' : 'desc');

        $hasPending = fn ($q) => $q->where('status', 'pending');

        // Search + type apply to the list and the tab counts; the verification state is the tab
        $filtered = function () use ($search, $orgType) {
            $query = Organization::query();
            if ($search !== '') {
                $term = '%' . $search . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('org_name', 'like', $term)
                      ->orWhere('contact_person', 'like', $term)
                      ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $term));
                });
            }
            if ($orgType !== '') {
                $query->where('org_type', $orgType);
            }
            return $query;
        };
        $applyState = function ($query, $state) use ($hasPending) {
            return match ($state) {
                'verified' => $query->where('is_verified', true),
                'pending' => $query->where('is_verified', false)->whereHas('verifications', $hasPending),
                'unverified' => $query->where('is_verified', false)->whereDoesntHave('verifications', $hasPending),
                default => $query,
            };
        };

        $counts = ['all' => $filtered()->count()];
        foreach ($states as $s) {
            $counts[$s] = $applyState($filtered(), $s)->count();
        }

        $today = now()->toDateString();
        $query = $applyState($filtered(), $state)
            ->with('user')
            ->withCount([
                'events',
                'events as upcoming_events_count' => fn ($q) => $q->where('event_date', '>=', $today),
                'eventRegistrations',
                'verifications as pending_verifications_count' => $hasPending,
            ]);

        match ($sort) {
            'name' => $query->orderByRaw('LOWER(org_name) ' . $dir),
            'events' => $query->orderBy('events_count', $dir),
            default => $query->orderBy('created_at', $dir),
        };
        $query->orderBy('organization_id', 'desc');

        $organizations = $query->paginate(15)->withQueryString();

        $orgTypes = Organization::whereNotNull('org_type')->where('org_type', '!=', '')
            ->distinct()->orderBy('org_type')->pluck('org_type');

        return view('admin.organizations', compact(
            'organizations', 'counts', 'state', 'orgType', 'orgTypes', 'search', 'sort', 'dir'
        ));
    }

    /**
     * Display all events
     */
    public function events(Request $request)
    {
        $states = ['upcoming', 'past', 'cancelled'];
        $state = in_array($request->query('state'), $states, true) ? $request->query('state') : null;
        $orgId = $request->filled('org') && ctype_digit((string) $request->query('org')) ? (int) $request->query('org') : null;
        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('search', ''));

        $sorts = ['date', 'name', 'signups'];
        $sort = in_array($request->query('sort'), $sorts, true) ? $request->query('sort') : 'date';
        $dir = in_array($request->query('dir'), ['asc', 'desc'], true)
            ? $request->query('dir')
            : ($sort === 'name' ? 'asc' : 'desc');

        $today = Carbon::today()->toDateString();

        $filtered = function () use ($search, $orgId, $category) {
            $query = Event::query();
            if ($search !== '') {
                $term = '%' . $search . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('event_name', 'like', $term)
                        ->orWhere('location', 'like', $term)
                        ->orWhere('category', 'like', $term)
                        ->orWhereHas('organization', fn ($o) => $o->where('org_name', 'like', $term));
                });
            }
            if ($orgId !== null) {
                $query->where('organization_id', $orgId);
            }
            if ($category !== '') {
                $query->where('category', $category);
            }
            return $query;
        };

        $applyState = function ($query, $state) use ($today) {
            return match ($state) {
                'upcoming' => $query->where('status', '!=', 'cancelled')->whereDate('event_date', '>=', $today),
                'past' => $query->where('status', '!=', 'cancelled')->whereDate('event_date', '<', $today),
                'cancelled' => $query->where('status', 'cancelled'),
                default => $query,
            };
        };

        $counts = ['all' => $filtered()->count()];
        foreach ($states as $s) {
            $counts[$s] = $applyState($filtered(), $s)->count();
        }

        $query = $applyState($filtered(), $state)
            ->with(['organization', 'primaryImage', 'images'])
            ->withCount([
                'registrations',
                'registrations as pending_registrations_count' => fn ($q) => $q->where('status', 'pending'),
                'registrations as approved_registrations_count' => fn ($q) => $q->where('status', 'approved'),
            ]);

        match ($sort) {
            'name' => $query->orderByRaw('LOWER(event_name) ' . $dir),
            'signups' => $query->orderBy('registered_count', $dir),
            default => $query->orderBy('event_date', $dir),
        };
        $query->orderBy('event_id', 'desc');

        $events = $query->paginate(15)->withQueryString();
        $organizationsList = Organization::orderBy('org_name')->get(['organization_id', 'org_name']);
        $categories = Event::whereNotNull('category')->where('category', '!=', '')
            ->distinct()->orderBy('category')->pluck('category');

        return view('admin.events', compact(
            'events', 'counts', 'state', 'orgId', 'organizationsList', 'category', 'categories', 'search', 'sort', 'dir'
        ));
    }

    /**
     * Display organization verifications
     */
    public function verifications()
    {
        $verifications = OrganizationVerification::with(['organization.user'])
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.verifications', compact('verifications'));
    }

    /**
     * Update organization verification status
     */
    public function updateVerification(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string|max:1000'
        ]);

        $verification = OrganizationVerification::findOrFail($id);
        $verification->update([
            'status' => $request->status,
            'verified_by' => auth()->id(),
            'admin_notes' => $request->admin_notes,
            'verified_at' => now()
        ]);

        // Update organization verification status
        $organization = $verification->organization;
        if ($organization) {
            $organization->is_verified = ($request->status === 'approved');
            $organization->save();
        }

        return redirect()->back()->with('success', 'Verification status updated successfully!');
    }

    /**
     * Deactivate/activate user
     */
    public function toggleUserStatus($id)
    {
        $user = User::with(['volunteer', 'organization'])->findOrFail($id);

        // Deactivating your own account would lock you out of the admin area
        if ($user->user_id === auth()->id()) {
            return redirect()->back()->with('error', 'You can’t deactivate your own account.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $name = $this->userDisplayName($user);
        return redirect()->back()->with('success', $user->is_active
            ? "{$name} was activated and can log in again."
            : "{$name} was deactivated and can no longer log in.");
    }

    /**
     * Volunteer name, organization name, or email
     */
    private function userDisplayName(User $user): string
    {
        if ($user->user_type === 'volunteer' && $user->volunteer) {
            $name = trim($user->volunteer->first_name . ' ' . $user->volunteer->last_name);
            if ($name !== '') {
                return $name;
            }
        }
        if ($user->user_type === 'organization' && $user->organization) {
            return $user->organization->org_name;
        }
        return $user->email;
    }

    /**
     * Delete user
     */
    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        
        // Prevent admin from deleting themselves
        if ($user->user_id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot delete your own account!');
        }

        $name = $this->userDisplayName($user->loadMissing(['volunteer', 'organization']));
        $user->delete();
        return redirect()->back()->with('success', "{$name} was deleted.");
    }

    /**
     * Display analytics page
     */
    public function analytics()
    {
        $start = Carbon::now()->startOfMonth()->subMonths(5);
        $end = Carbon::now()->startOfMonth();
        $period = $start->year === $end->year
            ? $start->format('M') . ' – ' . $end->format('M Y')
            : $start->format('M Y') . ' – ' . $end->format('M Y');

        $eventStats = $this->getEventStatsData();
        $totalEvents = array_sum($eventStats);

        $chartData = [
            'userGrowth' => $this->getUserGrowthData($start),
            'eventStats' => $eventStats,
            'registrationTrends' => $this->getRegistrationTrendsData($start),
            'topOrganizations' => $this->getTopOrganizationsData(),
        ];

        return view('admin.analytics', compact('chartData', 'period', 'totalEvents'));
    }

    private function getUserGrowthData(Carbon $start)
    {
        $months = [];
        $short = [];
        $volunteers = [];
        $organizations = [];

        for ($i = 0; $i < 6; $i++) {
            $date = $start->copy()->addMonths($i);
            $months[] = $date->format('M Y');
            $short[] = $date->format('M');

            $volunteers[] = Volunteer::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();

            $organizations[] = Organization::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }

        return [
            'labels' => $months,
            'short' => $short,
            'volunteers' => $volunteers,
            'organizations' => $organizations,
        ];
    }

    private function getEventStatsData()
    {
        $today = Carbon::today();

        return [
            'upcoming' => Event::where('status', '!=', 'cancelled')->whereDate('event_date', '>=', $today)->count(),
            'past' => Event::where('status', '!=', 'cancelled')->whereDate('event_date', '<', $today)->count(),
            'cancelled' => Event::where('status', 'cancelled')->count(),
        ];
    }

    private function getRegistrationTrendsData(Carbon $start)
    {
        $months = [];
        $short = [];
        $registrations = [];

        for ($i = 0; $i < 6; $i++) {
            $date = $start->copy()->addMonths($i);
            $months[] = $date->format('M Y');
            $short[] = $date->format('M');

            $registrations[] = EventRegistration::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }

        return [
            'labels' => $months,
            'short' => $short,
            'data' => $registrations,
        ];
    }

    private function getTopOrganizationsData()
    {
        return Organization::withCount('events')
            ->orderBy('events_count', 'desc')
            ->take(5)
            ->get()
            ->filter(fn ($org) => $org->events_count > 0)
            ->values()
            ->map(function ($org) {
                return [
                    'name' => $org->organization_name,
                    'events' => (int) $org->events_count,
                ];
            });
    }
}
