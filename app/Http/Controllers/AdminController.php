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
        $query = User::with(['volunteer', 'organization']);

        // Filter by user type
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('user_type', $request->type);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function($q) use ($request) {
                $q->where('email', 'like', '%' . $request->search . '%')
                  ->orWhereHas('volunteer', function($q2) use ($request) {
                      $q2->where('first_name', 'like', '%' . $request->search . '%')
                         ->orWhere('last_name', 'like', '%' . $request->search . '%');
                  })
                  ->orWhereHas('organization', function($q2) use ($request) {
                      $q2->where('organization_name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.users', compact('users'));
    }

    /**
     * Display all organizations
     */
    public function organizations()
    {
        $organizations = Organization::with(['user', 'events'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.organizations', compact('organizations'));
    }

    /**
     * Display all events
     */
    public function events(Request $request)
    {
        $query = Event::with(['organization']);

        // Filter by status
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where('event_name', 'like', '%' . $request->search . '%');
        }

        $events = $query->orderBy('event_date', 'desc')->paginate(15);

        return view('admin.events', compact('events'));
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
        $user = User::findOrFail($id);
        $user->is_active = !$user->is_active;
        $user->save();

        $status = $user->is_active ? 'activated' : 'deactivated';
        return redirect()->back()->with('success', "User {$status} successfully!");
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

        $user->delete();
        return redirect()->back()->with('success', 'User deleted successfully!');
    }

    /**
     * Display analytics page
     */
    public function analytics()
    {
        // Get data for charts
        $chartData = [
            'userGrowth' => $this->getUserGrowthData(),
            'eventStats' => $this->getEventStatsData(),
            'registrationTrends' => $this->getRegistrationTrendsData(),
            'topOrganizations' => $this->getTopOrganizationsData(),
        ];

        return view('admin.analytics', compact('chartData'));
    }

    private function getUserGrowthData()
    {
        $months = [];
        $volunteers = [];
        $organizations = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $months[] = $date->format('M Y');
            
            $volunteers[] = Volunteer::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
                
            $organizations[] = Organization::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }

        return [
            'labels' => $months,
            'volunteers' => $volunteers,
            'organizations' => $organizations
        ];
    }

    private function getEventStatsData()
    {
        return [
            'open' => Event::where('status', 'open')->count(),
            'closed' => Event::where('status', 'closed')->count(),
            'cancelled' => Event::where('status', 'cancelled')->count(),
        ];
    }

    private function getRegistrationTrendsData()
    {
        $months = [];
        $registrations = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $months[] = $date->format('M Y');
            
            $registrations[] = EventRegistration::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }

        return [
            'labels' => $months,
            'data' => $registrations
        ];
    }

    private function getTopOrganizationsData()
    {
        return Organization::withCount('events')
            ->orderBy('events_count', 'desc')
            ->take(5)
            ->get()
            ->map(function($org) {
                return [
                    'name' => $org->organization_name,
                    'events' => $org->events_count
                ];
            });
    }
}
