<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Volunteer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class EventPageController extends Controller
{
    // Show all events (for /events)
    public function index(Request $request)
    {
        $upcoming = fn () => Event::where('status', 'open')
            ->where('event_date', '>=', now()->toDateString());

        $query = $upcoming()->with(['organization', 'images']);

        // Search (grouped so it doesn't bypass the other filters)
        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('event_name', 'like', $term)
                  ->orWhere('description', 'like', $term)
                  ->orWhere('location', 'like', $term);
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('location')) {
            $query->where('location', $request->location);
        }

        // Events on or after the chosen date
        if ($request->filled('date')) {
            try {
                $query->where('event_date', '>=', Carbon::parse($request->date)->toDateString());
            } catch (\Throwable $e) {
                // Ignore an unparseable date instead of failing the page
            }
        }

        $events = $query->orderBy('event_date')->orderBy('start_time')
            ->paginate(12)
            ->withQueryString();

        // Filter options come from the events that can actually be shown
        $categories = $upcoming()->whereNotNull('category')->where('category', '!=', '')
            ->distinct()->orderBy('category')->pluck('category');
        $locations = $upcoming()->whereNotNull('location')->where('location', '!=', '')
            ->distinct()->orderBy('location')->pluck('location');

        $myRegistrations = $this->volunteerRegistrationStatuses();

        return view('pages.events', compact('events', 'categories', 'locations', 'myRegistrations'));
    }

    // Show one event (for /events/{id})
    public function show($id)
    {
        $event = Event::with(['organization', 'images', 'registrations', 'skills'])->findOrFail($id);
        
        // Check if current user has already registered
        $isRegistered = false;
        $wasCancelled = false;
        $userRegistration = null;
        $myRegistrations = [];
        
        if (Auth::check() && Auth::user()->user_type === 'volunteer') {
            $volunteer = Volunteer::where('user_id', Auth::id())->first();
            if ($volunteer) {
                $myRegistrations = EventRegistration::where('volunteer_id', $volunteer->volunteer_id)
                    ->where('status', '!=', 'cancelled')
                    ->pluck('status', 'event_id')
                    ->all();
                $userRegistration = EventRegistration::where('event_id', $event->event_id)
                    ->where('volunteer_id', $volunteer->volunteer_id)
                    ->first();
                $wasCancelled = $userRegistration !== null && $userRegistration->status === 'cancelled';
                $isRegistered = $userRegistration !== null && !$wasCancelled;
            }
        }
        
        // Other upcoming open events: same organizer or category first, then soonest
        $similarEvents = Event::with(['organization', 'images'])
            ->where('event_id', '!=', $event->event_id)
            ->where('status', 'open')
            ->where('event_date', '>=', now()->toDateString())
            ->orderByRaw(
                'CASE WHEN organization_id = ? OR (category IS NOT NULL AND category = ?) THEN 0 ELSE 1 END',
                [$event->organization_id, $event->category]
            )
            ->orderBy('event_date')
            ->take(3)
            ->get();

        return view('pages.event-detail', compact('event', 'isRegistered', 'wasCancelled', 'userRegistration', 'similarEvents', 'myRegistrations'));
    }

    /**
     * Active (non-cancelled) registration statuses keyed by event_id for the logged-in volunteer.
     */
    private function volunteerRegistrationStatuses(): array
    {
        if (!Auth::check() || !Auth::user()->isVolunteer()) {
            return [];
        }

        $volunteerId = Volunteer::where('user_id', Auth::id())->value('volunteer_id');
        if (!$volunteerId) {
            return [];
        }

        return EventRegistration::where('volunteer_id', $volunteerId)
            ->where('status', '!=', 'cancelled')
            ->pluck('status', 'event_id')
            ->all();
    }

    // Download the event as an iCalendar (.ics) file (for /events/{id}/calendar.ics)
    public function calendar($id)
    {
        $event = Event::with('organization')->findOrFail($id);

        $day = Carbon::parse($event->event_date)->startOfDay();
        $start = $event->start_time ? $day->copy()->setTimeFromTimeString($event->start_time) : $day->copy()->setTime(9, 0);
        $end = $event->end_time ? $day->copy()->setTimeFromTimeString($event->end_time) : $start->copy()->addHours(2);

        $escape = fn ($text) => str_replace(
            ["\\", ';', ',', "\r\n", "\n"],
            ["\\\\", '\\;', '\\,', '\\n', '\\n'],
            (string) $text
        );

        $description = trim(($event->long_description ?: $event->description) . "\n\n" . route('events.show', $event->event_id));
        $organizer = $event->organization->org_name ?? null;

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//OneHelp//Volunteer Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:event-' . $event->event_id . '@' . request()->getHost(),
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:' . $start->format('Ymd\THis'),
            'DTEND:' . $end->format('Ymd\THis'),
            'SUMMARY:' . $escape($event->event_name),
            'DESCRIPTION:' . $escape(($organizer ? "Hosted by {$organizer}\n\n" : '') . $description),
            'LOCATION:' . $escape($event->location),
            'URL:' . route('events.show', $event->event_id),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        // Fold lines longer than 75 octets (RFC 5545 section 3.1)
        $folded = array_map(function ($line) {
            $out = '';
            while (strlen($line) > 75) {
                $cut = 75;
                while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                    $cut--; // don't split a multibyte UTF-8 character
                }
                $out .= substr($line, 0, $cut) . "\r\n ";
                $line = substr($line, $cut);
            }
            return $out . $line;
        }, $lines);

        $filename = \Illuminate\Support\Str::slug($event->event_name) ?: 'event';

        return response(implode("\r\n", $folded) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.ics"',
        ]);
    }

    // Register for an event
    public function register(Request $request, $id)
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Please login to register for events.');
        }

        if (Auth::user()->user_type !== 'volunteer') {
            return redirect()->back()->with('error', 'Only volunteers can register for events.');
        }

        $event = Event::findOrFail($id);
        $volunteer = Volunteer::where('user_id', Auth::id())->first();

        if (!$volunteer) {
            return redirect()->back()->with('error', 'Volunteer profile not found.');
        }

        if (Carbon::parse($event->event_date)->startOfDay()->lt(Carbon::today())) {
            return redirect()->back()->with('error', 'This event has already ended.');
        }

        // Check if event is full
        if ($event->max_volunteers > 0 && $event->registered_count >= $event->max_volunteers) {
            return redirect()->back()->with('error', 'This event is full.');
        }

        // Check if event is still open
        if ($event->status !== 'open') {
            return redirect()->back()->with('error', 'This event is no longer accepting registrations.');
        }

        // Check if already registered (allow re-applying if previously withdrawn)
        $existingRegistration = EventRegistration::where('event_id', $event->event_id)
            ->where('volunteer_id', $volunteer->volunteer_id)
            ->first();

        if ($existingRegistration) {
            if ($existingRegistration->status === 'cancelled') {
                $existingRegistration->update([
                    'status' => 'pending',
                    'registered_at' => now(),
                ]);
                return redirect()->back()->with('success', 'Your application has been submitted! You can track its status from your dashboard.');
            }
            return redirect()->back()->with('error', 'You have already registered for this event.');
        }

        // Create registration
        EventRegistration::create([
            'event_id' => $event->event_id,
            'volunteer_id' => $volunteer->volunteer_id,
            'status' => 'pending',
            'registered_at' => now()
        ]);

        return redirect()->back()->with('success', 'Your application has been submitted! You can track its status from your dashboard.');
    }
}

