<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventImage;
use App\Models\EventRegistration;
use App\Models\Message;
use App\Models\Organization;
use App\Models\User;
use App\Models\Volunteer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{
    /**
     * Resolve the authenticated user's organization profile.
     */
    private function currentOrganization(): ?Organization
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        return Organization::where('user_id', $user->user_id)->first();
    }

    /**
     * Share pending applications count with legacy views.
     */
    private function sharePendingCount($organizationId): int
    {
        $pendingCount = EventRegistration::whereHas('event', function ($query) use ($organizationId) {
            $query->where('organization_id', $organizationId);
        })->where('status', 'pending')->count();

        view()->share('pendingCount', $pendingCount);

        return $pendingCount;
    }

    /**
     * Recalculate a volunteer's cached impact totals from approved registrations.
     */
    private function syncVolunteerImpactStats(?Volunteer $volunteer): void
    {
        if (!$volunteer) {
            return;
        }

        $today = now()->toDateString();

        $totalHours = (int) EventRegistration::where('volunteer_id', $volunteer->volunteer_id)
            ->where('status', 'approved')
            ->sum('hours_contributed');

        $eventsCompleted = EventRegistration::where('volunteer_id', $volunteer->volunteer_id)
            ->where('status', 'approved')
            ->where(function ($q) use ($today) {
                $q->where('hours_contributed', '>', 0)
                    ->orWhereHas('event', fn ($ev) => $ev->whereDate('event_date', '<', $today));
            })
            ->count();

        $volunteer->update([
            'total_hours' => $totalHours,
            'events_completed' => $eventsCompleted,
        ]);
    }

    /**
     * Build profile completeness checklist for the dashboard & profile page.
     */
    private function buildProfileChecklist(Organization $organization): array
    {
        $items = [
            ['label' => 'Organization logo', 'done' => filled($organization->logo_image)],
            ['label' => 'About description', 'done' => filled($organization->description)],
            ['label' => 'Founded year', 'done' => filled($organization->founded_year)],
            ['label' => 'Contact phone', 'done' => filled($organization->phone)],
            ['label' => 'Street address', 'done' => filled($organization->address)],
            ['label' => 'Contact person', 'done' => filled($organization->contact_person)],
        ];

        $completed = collect($items)->where('done', true)->count();
        $total = count($items);
        $missing = collect($items)->where('done', false)->pluck('label')->values()->all();

        return [
            'items' => $items,
            'completed' => $completed,
            'total' => $total,
            'percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 100,
            'missing' => $missing,
        ];
    }

    /**
     * Display the organization dashboard.
     */
    public function dashboard()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login first.');
        }

        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $stats = $this->getOrganizationStats($organization->organization_id);
        $recentActivities = $this->getRecentActivities($organization->organization_id);
        $monthlyImpact = $this->getMonthlyImpact($organization->organization_id);
        $pendingCount = $this->sharePendingCount($organization->organization_id);

        $upcomingEvents = Event::where('organization_id', $organization->organization_id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('event_date', '>=', now()->toDateString())
            ->with(['primaryImage', 'images'])
            ->withCount(['registrations as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->take(4)
            ->get();

        $profileChecklist = $this->buildProfileChecklist($organization);

        return view('organization.dashboard', compact(
            'organization',
            'stats',
            'recentActivities',
            'monthlyImpact',
            'pendingCount',
            'upcomingEvents',
            'profileChecklist'
        ));
    }

    /**
     * Calculate organization statistics.
     */
    private function getOrganizationStats($organizationId): array
    {
        $totalEvents = Event::where('organization_id', $organizationId)->count();

        $completedEvents = Event::where('organization_id', $organizationId)
            ->where('status', '!=', 'cancelled')
            ->whereDate('event_date', '<', now()->toDateString())
            ->count();

        $volunteersMobilized = EventRegistration::whereHas('event', function ($query) use ($organizationId) {
            $query->where('organization_id', $organizationId);
        })
            ->where('status', 'approved')
            ->distinct('volunteer_id')
            ->count('volunteer_id');

        $communityHours = (int) (EventRegistration::whereHas('event', function ($query) use ($organizationId) {
            $query->where('organization_id', $organizationId);
        })
            ->where('status', 'approved')
            ->sum('hours_contributed') ?? 0);

        return [
            'totalEvents' => $totalEvents,
            'completedEvents' => $completedEvents,
            'volunteersMobilized' => $volunteersMobilized,
            'communityHours' => $communityHours,
        ];
    }

    /**
     * Get recent activities for the dashboard timeline.
     */
    private function getRecentActivities($organizationId)
    {
        $activities = [];

        $recentRegistrations = EventRegistration::whereHas('event', function ($query) use ($organizationId) {
            $query->where('organization_id', $organizationId);
        })
            ->with(['volunteer', 'event'])
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        foreach ($recentRegistrations as $reg) {
            if (!$reg->volunteer || !$reg->event) {
                continue;
            }

            $volunteerName = trim($reg->volunteer->first_name . ' ' . $reg->volunteer->last_name);
            $eventName = $reg->event->event_name;

            if ($reg->status === 'pending') {
                $activities[] = [
                    'message' => "New application from {$volunteerName} for {$eventName}",
                    'date' => Carbon::parse($reg->created_at)->format('M j, Y'),
                    'color' => '#D97706',
                    'url' => route('organization.applications', ['status' => 'pending', 'event_id' => $reg->event_id]),
                    'timestamp' => $reg->created_at,
                ];
            } elseif ($reg->status === 'approved') {
                $activities[] = [
                    'message' => "Approved {$volunteerName} for {$eventName}",
                    'date' => Carbon::parse($reg->updated_at ?? $reg->created_at)->format('M j, Y'),
                    'color' => '#2C7A6E',
                    'url' => route('organization.applications', ['status' => 'approved', 'event_id' => $reg->event_id]),
                    'timestamp' => $reg->updated_at ?? $reg->created_at,
                ];
            }
        }

        $recentEvents = Event::where('organization_id', $organizationId)
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        foreach ($recentEvents as $event) {
            $activities[] = [
                'message' => "{$event->event_name} created",
                'date' => Carbon::parse($event->created_at)->format('M j, Y'),
                'color' => '#257DE0',
                'url' => route('organization.events.edit', $event->event_id),
                'timestamp' => $event->created_at,
            ];
        }

        $completedEvents = Event::where('organization_id', $organizationId)
            ->where('status', '!=', 'cancelled')
            ->whereDate('event_date', '<', now()->toDateString())
            ->whereDate('event_date', '>', now()->subDays(30)->toDateString())
            ->orderBy('event_date', 'desc')
            ->take(5)
            ->get();

        foreach ($completedEvents as $event) {
            $activities[] = [
                'message' => "{$event->event_name} completed",
                'date' => Carbon::parse($event->event_date)->format('M j, Y'),
                'color' => '#2C7A6E',
                'url' => route('organization.events.edit', $event->event_id),
                'timestamp' => $event->event_date,
            ];
        }

        usort($activities, fn ($a, $b) => strtotime((string) $b['timestamp']) <=> strtotime((string) $a['timestamp']));

        return collect($activities)->take(8);
    }

    /**
     * Get monthly impact statistics.
     */
    private function getMonthlyImpact($organizationId): array
    {
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $eventsCreated = Event::where('organization_id', $organizationId)
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->count();

        $newVolunteers = EventRegistration::whereHas('event', function ($query) use ($organizationId) {
            $query->where('organization_id', $organizationId);
        })
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->where('status', 'approved')
            ->distinct('volunteer_id')
            ->count('volunteer_id');

        $hoursOrganized = (int) (EventRegistration::whereHas('event', function ($query) use ($organizationId) {
            $query->where('organization_id', $organizationId);
        })
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->where('status', 'approved')
            ->sum('hours_contributed') ?? 0);

        return [
            'eventsCreated' => $eventsCreated,
            'newVolunteers' => $newVolunteers,
            'hoursOrganized' => $hoursOrganized,
        ];
    }

    /**
     * Show the organization profile & settings page.
     */
    public function profile()
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $profileChecklist = $this->buildProfileChecklist($organization);
        $this->sharePendingCount($organization->organization_id);

        return view('organization.profile', compact('organization', 'profileChecklist'));
    }

    /**
     * Update the organization's profile and optional logo image.
     */
    public function updateProfile(Request $request)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $validated = $request->validate([
            'org_name' => 'required|string|max:255',
            'org_type' => 'nullable|string|max:100',
            'founded_year' => 'nullable|integer|min:1800|max:' . date('Y'),
            'registration_number' => 'nullable|string|max:100',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'logo_image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        if ($request->hasFile('logo_image')) {
            $newLogoPath = $request->file('logo_image')->store('organizations', 'public');
            if ($organization->logo_image && Storage::disk('public')->exists($organization->logo_image)) {
                Storage::disk('public')->delete($organization->logo_image);
            }
            $validated['logo_image'] = $newLogoPath;
        } else {
            unset($validated['logo_image']);
        }

        $organization->update($validated);

        return redirect()->route('organization.profile')
            ->with('success', 'Organization profile updated successfully.');
    }

    /**
     * Display the organization's events list ("My Events").
     */
    public function events(Request $request)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $today = now()->toDateString();
        $tab = in_array($request->get('tab'), ['upcoming', 'past', 'cancelled'], true)
            ? $request->get('tab')
            : 'upcoming';
        $search = trim((string) $request->get('search', ''));
        $statusFilter = in_array($request->get('status'), ['open', 'closed'], true)
            ? $request->get('status')
            : '';
        $sort = in_array($request->get('sort'), ['date', 'name', 'signups'], true)
            ? $request->get('sort')
            : 'date';

        $baseQuery = function () use ($organization, $search) {
            $q = Event::where('organization_id', $organization->organization_id);
            if ($search !== '') {
                $term = '%' . $search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('event_name', 'like', $term)
                        ->orWhere('location', 'like', $term)
                        ->orWhere('category', 'like', $term);
                });
            }
            return $q;
        };

        $tabCounts = [
            'upcoming' => $baseQuery()->where('status', '!=', 'cancelled')->whereDate('event_date', '>=', $today)->count(),
            'past' => $baseQuery()->where('status', '!=', 'cancelled')->whereDate('event_date', '<', $today)->count(),
            'cancelled' => $baseQuery()->where('status', 'cancelled')->count(),
        ];

        $query = $baseQuery()
            ->with(['primaryImage', 'images'])
            ->withCount(['registrations as pending_count' => fn ($q) => $q->where('status', 'pending')]);

        if ($tab === 'upcoming') {
            $query->where('status', '!=', 'cancelled')->whereDate('event_date', '>=', $today);
            if ($statusFilter !== '') {
                $query->where('status', $statusFilter);
            }
        } elseif ($tab === 'past') {
            $query->where('status', '!=', 'cancelled')->whereDate('event_date', '<', $today);
        } else {
            $query->where('status', 'cancelled');
        }

        if ($sort === 'name') {
            $query->orderBy('event_name');
        } elseif ($sort === 'signups') {
            $query->orderByDesc('registered_count')->orderBy('event_date');
        } elseif ($tab === 'upcoming') {
            $query->orderBy('event_date')->orderBy('start_time');
        } else {
            $query->orderByDesc('event_date')->orderByDesc('start_time');
        }

        $events = $query->paginate(12)->withQueryString();
        $this->sharePendingCount($organization->organization_id);

        return view('organization.events', compact(
            'organization',
            'events',
            'tab',
            'tabCounts',
            'search',
            'statusFilter',
            'sort'
        ));
    }

    /**
     * Show the form for creating a new event.
     */
    public function createEvent()
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $this->sharePendingCount($organization->organization_id);

        return view('organization.create-event', compact('organization'));
    }

    /**
     * Store a newly created event.
     */
    public function storeEvent(Request $request)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $validated = $request->validate([
            'event_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'long_description' => 'nullable|string|max:5000',
            'category' => 'nullable|string|max:100',
            'event_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'location' => 'required|string|max:255',
            'max_volunteers' => 'required|integer|min:1',
            'status' => 'nullable|string|in:open,closed,cancelled',
            'event_image' => 'required|image|mimes:jpeg,jpg,png|max:2048',
        ]);

        if (strtotime($validated['end_time']) <= strtotime($validated['start_time'])) {
            return back()->withErrors(['end_time' => 'The end time must be after the start time.'])->withInput();
        }

        $event = Event::create([
            'organization_id' => $organization->organization_id,
            'event_name' => $validated['event_name'],
            'description' => $validated['description'] ?? null,
            'long_description' => $validated['long_description'] ?? null,
            'category' => $validated['category'] ?? null,
            'event_date' => $validated['event_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'location' => $validated['location'],
            'max_volunteers' => $validated['max_volunteers'],
            'status' => $validated['status'] ?? 'open',
            'registered_count' => 0,
        ]);

        $image = $request->file('event_image');
        $imagePath = $image->store('events', 'public');

        EventImage::create([
            'event_id' => $event->event_id,
            'image_url' => 'storage/' . $imagePath,
            'is_primary' => true,
            'uploaded_at' => now(),
        ]);

        return redirect()->route('organization.dashboard')
            ->with('success', 'Event "' . $event->event_name . '" created successfully!');
    }

    /**
     * Show the edit event form (ownership-scoped).
     */
    public function editEvent($id)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $event = Event::where('organization_id', $organization->organization_id)
            ->with(['primaryImage', 'images'])
            ->findOrFail($id);

        $this->sharePendingCount($organization->organization_id);

        return view('organization.edit-event', compact('organization', 'event'));
    }

    /**
     * Update an existing event (ownership-scoped).
     */
    public function updateEvent(Request $request, $id)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $event = Event::where('organization_id', $organization->organization_id)
            ->findOrFail($id);

        $validated = $request->validate([
            'event_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'long_description' => 'nullable|string|max:5000',
            'category' => 'nullable|string|max:100',
            'event_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'location' => 'required|string|max:255',
            'max_volunteers' => 'required|integer|min:1',
            'status' => 'nullable|string|in:open,closed,cancelled',
            'event_image' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
        ]);

        if (strtotime($validated['end_time']) <= strtotime($validated['start_time'])) {
            return back()->withErrors(['end_time' => 'The end time must be after the start time.'])->withInput();
        }

        $event->update([
            'event_name' => $validated['event_name'],
            'description' => $validated['description'] ?? null,
            'long_description' => $validated['long_description'] ?? null,
            'category' => $validated['category'] ?? null,
            'event_date' => $validated['event_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'location' => $validated['location'],
            'max_volunteers' => $validated['max_volunteers'],
            'status' => $validated['status'] ?? $event->status,
        ]);

        if ($request->hasFile('event_image')) {
            $imagePath = $request->file('event_image')->store('events', 'public');
            EventImage::where('event_id', $event->event_id)->update(['is_primary' => false]);
            EventImage::create([
                'event_id' => $event->event_id,
                'image_url' => 'storage/' . $imagePath,
                'is_primary' => true,
                'uploaded_at' => now(),
            ]);
        }

        return redirect()->route('organization.events')
            ->with('success', 'Event "' . $event->event_name . '" updated successfully.');
    }

    /**
     * Quick status update for an event (open / closed / cancelled).
     */
    public function updateEventStatus(Request $request, $id)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $validated = $request->validate([
            'status' => 'required|in:open,closed,cancelled',
        ]);

        $event = Event::where('organization_id', $organization->organization_id)
            ->findOrFail($id);

        $event->update(['status' => $validated['status']]);

        $label = match ($validated['status']) {
            'open' => 'reopened',
            'closed' => 'closed for new sign-ups',
            'cancelled' => 'cancelled',
        };

        return redirect()->back()->with('success', "Event \"{$event->event_name}\" has been {$label}.");
    }

    /**
     * Display manage applications page with portable sorting & filters.
     */
    public function applications(Request $request)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $statusFilter = in_array($request->get('status'), ['pending', 'approved', 'rejected', 'cancelled'], true)
            ? $request->get('status')
            : 'all';
        $eventIdFilter = $request->filled('event_id') ? (int) $request->get('event_id') : null;
        $search = trim((string) $request->get('search', ''));

        $orgId = $organization->organization_id;

        $scopedQuery = fn () => EventRegistration::whereHas('event', fn ($q) => $q->where('organization_id', $orgId));

        $countsQuery = $scopedQuery();
        if ($eventIdFilter) {
            $countsQuery->where('event_id', $eventIdFilter);
        }

        $statusCounts = [
            'all' => (clone $countsQuery)->count(),
            'pending' => (clone $countsQuery)->where('status', 'pending')->count(),
            'approved' => (clone $countsQuery)->where('status', 'approved')->count(),
            'rejected' => (clone $countsQuery)->where('status', 'rejected')->count(),
            'cancelled' => (clone $countsQuery)->where('status', 'cancelled')->count(),
        ];

        $query = $scopedQuery()->with(['volunteer.user', 'event']);

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($eventIdFilter) {
            $query->where('event_id', $eventIdFilter);
        }

        if ($search !== '') {
            $term = '%' . $search . '%';
            $query->where(function ($sub) use ($term) {
                $sub->whereHas('volunteer', function ($vq) use ($term) {
                    $vq->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', $term));
                })->orWhereHas('event', fn ($eq) => $eq->where('event_name', 'like', $term));
            });
        }

        $applications = $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END")
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        $orgEvents = Event::where('organization_id', $orgId)
            ->orderByDesc('event_date')
            ->get(['event_id', 'event_name', 'event_date']);

        $this->sharePendingCount($orgId);

        return view('organization.applications', compact(
            'applications',
            'organization',
            'orgEvents',
            'statusFilter',
            'eventIdFilter',
            'search',
            'statusCounts'
        ));
    }

    /**
     * Update application status safely (ownership check + atomic capacity sync).
     */
    public function updateApplicationStatus(Request $request, $registrationId)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $registration = EventRegistration::whereHas('event', function ($query) use ($organization) {
            $query->where('organization_id', $organization->organization_id);
        })
            ->with(['volunteer', 'event'])
            ->findOrFail($registrationId);

        $newStatus = $validated['status'];
        $capacityFull = false;

        DB::transaction(function () use ($registration, $newStatus, &$capacityFull) {
            $event = Event::where('event_id', $registration->event_id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $registration->status;
            if ($previousStatus === $newStatus) {
                return;
            }

            if ($previousStatus !== 'approved' && $newStatus === 'approved') {
                if ((int) $event->max_volunteers > 0 && (int) $event->registered_count >= (int) $event->max_volunteers) {
                    $capacityFull = true;
                    return;
                }
                $event->increment('registered_count');
            } elseif ($previousStatus === 'approved' && $newStatus !== 'approved') {
                $event->update(['registered_count' => max(0, (int) $event->registered_count - 1)]);
            }

            $registration->update(['status' => $newStatus]);
            $this->syncVolunteerImpactStats($registration->volunteer);
        });

        if ($capacityFull) {
            return redirect()->back()->with('error', 'Cannot approve application because the event has reached full capacity.');
        }

        return redirect()->back()->with('success', 'Application status updated successfully!');
    }

    /**
     * Log or update verified volunteer hours for an approved application.
     */
    public function logVolunteerHours(Request $request, $registrationId)
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $validated = $request->validate([
            'hours_contributed' => 'required|integer|min:0|max:500',
        ]);

        $registration = EventRegistration::whereHas('event', function ($query) use ($organization) {
            $query->where('organization_id', $organization->organization_id);
        })
            ->with('volunteer')
            ->findOrFail($registrationId);

        if ($registration->status !== 'approved') {
            return redirect()->back()->with('error', 'Only approved registrations can have volunteer hours logged.');
        }

        $registration->update([
            'hours_contributed' => (int) $validated['hours_contributed'],
        ]);

        $this->syncVolunteerImpactStats($registration->volunteer);

        return redirect()->back()->with('success', 'Volunteer hours updated successfully.');
    }

    /**
     * Display analytics page with real metrics and accurate buckets.
     */
    public function analytics()
    {
        $organization = $this->currentOrganization();
        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $stats = $this->getOrganizationStats($organization->organization_id);
        $stats['avgRating'] = (float) $organization->rating > 0
            ? round((float) $organization->rating, 1)
            : null;

        $chartData = $this->getAnalyticsChartData($organization->organization_id);

        $recentEvents = Event::where('organization_id', $organization->organization_id)
            ->with(['primaryImage', 'images'])
            ->withCount(['registrations as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->orderBy('event_date', 'desc')
            ->take(10)
            ->get();

        $this->sharePendingCount($organization->organization_id);

        return view('organization.analytics', compact('organization', 'stats', 'chartData', 'recentEvents'));
    }

    /**
     * Get analytics chart data anchored cleanly to month starts.
     */
    private function getAnalyticsChartData($organizationId): array
    {
        $months = [];
        $monthLabels = [];
        $eventCounts = [];
        $registrationCounts = [];

        $startMonth = Carbon::now()->startOfMonth()->subMonths(5);
        $endMonth = Carbon::now()->startOfMonth();

        for ($i = 0; $i < 6; $i++) {
            $date = $startMonth->copy()->addMonths($i);
            $months[] = $date->format('M');
            $monthLabels[] = $date->format('M Y');

            $eventCounts[] = Event::where('organization_id', $organizationId)
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();

            $registrationCounts[] = EventRegistration::whereHas('event', function ($query) use ($organizationId) {
                $query->where('organization_id', $organizationId);
            })
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }

        $today = now()->toDateString();
        $statusCounts = [
            'upcoming' => Event::where('organization_id', $organizationId)
                ->where('status', '!=', 'cancelled')
                ->whereDate('event_date', '>=', $today)
                ->count(),
            'past' => Event::where('organization_id', $organizationId)
                ->where('status', '!=', 'cancelled')
                ->whereDate('event_date', '<', $today)
                ->count(),
            'cancelled' => Event::where('organization_id', $organizationId)
                ->where('status', 'cancelled')
                ->count(),
        ];

        $period = $startMonth->format('M Y') . ' – ' . $endMonth->format('M Y');

        return [
            'months' => $months,
            'monthLabels' => $monthLabels,
            'eventCounts' => $eventCounts,
            'registrationCounts' => $registrationCounts,
            'statusCounts' => $statusCounts,
            'period' => $period,
        ];
    }

    /**
     * Send a message from the organization.
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,user_id',
            'message' => 'required|string|max:1000',
        ]);

        Message::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $request->receiver_id,
            'message' => $request->message,
            'is_read' => false,
        ]);

        return redirect()->route('organization.messages', ['user_id' => $request->receiver_id])
            ->with('success', 'Message sent successfully!');
    }

    /**
     * Display messages page and contactable volunteers.
     */
    public function messages(Request $request)
    {
        $user = Auth::user();
        $organization = $this->currentOrganization();

        if (!$organization) {
            return redirect()->route('home')->with('error', 'Organization profile not found.');
        }

        $currentUserId = $user->user_id;
        $selectedUserId = $request->get('user_id');

        $conversationUsers = Message::where(function ($query) use ($currentUserId) {
            $query->where('sender_id', $currentUserId)
                ->orWhere('receiver_id', $currentUserId);
        })
            ->with(['sender.organization', 'sender.volunteer', 'receiver.organization', 'receiver.volunteer'])
            ->get()
            ->flatMap(function ($message) use ($currentUserId) {
                return $message->sender_id == $currentUserId
                    ? [$message->receiver]
                    : [$message->sender];
            })
            ->unique('user_id')
            ->filter();

        $conversations = $conversationUsers->map(function ($peerUser) use ($currentUserId) {
            $latestMessage = Message::betweenUsers($currentUserId, $peerUser->user_id)
                ->orderBy('created_at', 'desc')
                ->first();

            $unreadCount = Message::where('sender_id', $peerUser->user_id)
                ->where('receiver_id', $currentUserId)
                ->where('is_read', false)
                ->count();

            return [
                'user' => $peerUser,
                'latest_message' => $latestMessage,
                'unread_count' => $unreadCount,
            ];
        })
            ->sortByDesc(fn ($conversation) => optional($conversation['latest_message'])->created_at ?? now())
            ->values();

        $selectedUser = null;
        $messages = collect();

        if ($selectedUserId) {
            $selectedUser = User::with(['organization', 'volunteer'])->find($selectedUserId);

            if ($selectedUser) {
                $messages = Message::betweenUsers($currentUserId, $selectedUserId)
                    ->orderBy('created_at', 'asc')
                    ->get();

                Message::where('sender_id', $selectedUserId)
                    ->where('receiver_id', $currentUserId)
                    ->where('is_read', false)
                    ->update([
                        'is_read' => true,
                        'read_at' => now(),
                    ]);
            }
        }

        $volunteerUserIds = Volunteer::whereHas('registrations.event', function ($q) use ($organization) {
            $q->where('organization_id', $organization->organization_id);
        })->pluck('user_id')->unique()->filter();

        $contactableVolunteers = User::whereIn('user_id', $volunteerUserIds)
            ->with('volunteer')
            ->get()
            ->sortBy(fn ($u) => optional($u->volunteer)->first_name ?? $u->email)
            ->values();

        $this->sharePendingCount($organization->organization_id);

        return view('organization.messages', compact(
            'organization',
            'conversations',
            'selectedUser',
            'messages',
            'contactableVolunteers'
        ));
    }
}
