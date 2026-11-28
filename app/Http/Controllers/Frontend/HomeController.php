<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Volunteer;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        // Fetch 4 latest events with organization and images relationships
        $events = Event::with(['organization', 'images'])
            ->where('status', 'open')
            ->where('event_date', '>=', now())
            ->latest()
            ->take(4)
            ->get();

        $myRegistrations = [];
        if (Auth::check() && Auth::user()->isVolunteer()) {
            $volunteerId = Volunteer::where('user_id', Auth::id())->value('volunteer_id');
            if ($volunteerId) {
                $myRegistrations = EventRegistration::where('volunteer_id', $volunteerId)
                    ->where('status', '!=', 'cancelled')
                    ->pluck('status', 'event_id')
                    ->all();
            }
        }

        return view('pages.home', compact('events', 'myRegistrations'));
    }
}
