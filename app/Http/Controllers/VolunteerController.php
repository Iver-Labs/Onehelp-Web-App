<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Volunteer;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Models\Message;
use App\Models\User;

class VolunteerController extends Controller
{
    /**
     * Display the volunteer dashboard
     */
    public function dashboard()
    {
        $user = Auth::user();
        $volunteer = Volunteer::where('user_id', $user->user_id)->first();

        if (!$volunteer) {
            return redirect()->route('home')->with('error', 'Volunteer profile not found.');
        }

        $today = Carbon::today();

        $applications = EventRegistration::where('volunteer_id', $volunteer->volunteer_id)
            ->with(['event.organization', 'event.images', 'event.primaryImage'])
            ->orderByDesc('registered_at')
            ->get()
            ->filter(fn ($reg) => $reg->event !== null)
            ->values();

        $upcomingRegistrations = $applications
            ->filter(fn ($r) => $r->status === 'approved' && Carbon::parse($r->event->event_date)->startOfDay()->gte($today))
            ->sortBy(fn ($r) => $r->event->event_date)
            ->values();

        $pendingRegistrations = $applications
            ->filter(fn ($r) => $r->status === 'pending' && Carbon::parse($r->event->event_date)->startOfDay()->gte($today))
            ->sortBy(fn ($r) => $r->event->event_date)
            ->values();

        $completedRegistrations = $applications
            ->filter(fn ($r) => $r->status === 'approved' && Carbon::parse($r->event->event_date)->startOfDay()->lt($today));

        $approvedHours = (int) $applications->where('status', 'approved')->sum('hours_contributed');
        $stats = [
            'upcoming' => $upcomingRegistrations->count(),
            'pending' => $pendingRegistrations->count(),
            'completed' => $completedRegistrations->count(),
            'hours' => $approvedHours > 0 ? $approvedHours : (int) ($volunteer->total_hours ?? 0),
        ];

        $appliedEventIds = $applications
            ->whereIn('status', ['pending', 'approved'])
            ->pluck('event_id')
            ->all();

        $recommendedEvents = Event::with(['organization', 'images', 'primaryImage', 'skills'])
            ->where('status', 'open')
            ->whereDate('event_date', '>=', $today->toDateString())
            ->whereNotIn('event_id', $appliedEventIds)
            ->whereColumn('registered_count', '<', 'max_volunteers')
            ->orderBy('event_date')
            ->take(3)
            ->get();

        $profileChecklist = $volunteer->profileCompletion();

        return view('volunteer.dashboard', compact(
            'volunteer',
            'stats',
            'upcomingRegistrations',
            'pendingRegistrations',
            'applications',
            'recommendedEvents',
            'profileChecklist',
            'today'
        ));
    }

    /**
     * Withdraw a pending or upcoming registration.
     */
    public function cancelRegistration(Request $request, $id)
    {
        $volunteer = Volunteer::where('user_id', Auth::id())->firstOrFail();
        $registration = EventRegistration::with('event')
            ->where('registration_id', $id)
            ->where('volunteer_id', $volunteer->volunteer_id)
            ->firstOrFail();

        if (in_array($registration->status, ['cancelled', 'rejected'], true)) {
            return redirect()->back()->with('error', 'This application cannot be withdrawn.');
        }

        if ($registration->event && Carbon::parse($registration->event->event_date)->startOfDay()->lt(Carbon::today())) {
            return redirect()->back()->with('error', 'Past events cannot be withdrawn.');
        }

        DB::transaction(function () use ($registration) {
            if ($registration->status === 'approved' && $registration->event && $registration->event->registered_count > 0) {
                $registration->event->decrement('registered_count');
            }
            $registration->status = 'cancelled';
            $registration->save();
        });

        $eventName = $registration->event->event_name ?? 'this event';
        return redirect()->back()->with('success', "Your application for {$eventName} has been withdrawn.");
    }

    /**
     * Display events page
     */
    public function events(Request $request)
    {
        // Only events volunteers can still join
        $query = Event::with(['organization', 'skills', 'images', 'primaryImage'])
            ->where('status', 'open')
            ->where('event_date', '>=', now()->toDateString());

        // Search (grouped so it doesn't bypass the other filters)
        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('event_name', 'like', $term)
                  ->orWhere('description', 'like', $term)
                  ->orWhere('location', 'like', $term);
            });
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Filter by location
        if ($request->filled('location')) {
            $query->where('location', $request->location);
        }

        // Filter by skill
        if ($request->filled('skill')) {
            $query->whereHas('skills', function ($q) use ($request) {
                $q->where('skills.skill_id', $request->skill);
            });
        }

        // Sorting (soonest first by default)
        $query->orderBy('event_date', $request->sort === 'date_desc' ? 'desc' : 'asc');

        $events = $query->paginate(12)->withQueryString();

        $openEvents = Event::where('status', 'open')
            ->where('event_date', '>=', now()->toDateString());
        $locations = (clone $openEvents)->whereNotNull('location')->distinct()->orderBy('location')->pluck('location');
        $categories = (clone $openEvents)->whereNotNull('category')->where('category', '!=', '')
            ->distinct()->orderBy('category')->pluck('category');
        $skills = \App\Models\Skill::orderBy('skill_name')->get();

        $volunteer = Volunteer::where('user_id', Auth::id())->first();
        $myRegistrations = $volunteer
            ? EventRegistration::where('volunteer_id', $volunteer->volunteer_id)
                ->whereIn('status', ['pending', 'approved'])
                ->pluck('status', 'event_id')
            : collect();

        return view('volunteer.events', compact('events', 'locations', 'categories', 'skills', 'myRegistrations'));
    }

    public function profile()
    {
        $user = Auth::user();
        $volunteer = Volunteer::where('user_id', $user->user_id)->first();
        
        if (!$volunteer) {
            return redirect()->route('home')->with('error', 'Volunteer profile not found.');
        }

        $profileChecklist = $volunteer->profileCompletion();
        $skillsText = $volunteer->getRawOriginal('skills') ?? '';

        return view('volunteer.profile', compact('volunteer', 'profileChecklist', 'skillsText'));
    }
    
    /**
     * Update volunteer personal information
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $volunteer = Volunteer::where('user_id', $user->user_id)->first();
        
        if (!$volunteer) {
            return redirect()->back()->with('error', 'Volunteer profile not found.');
        }
        
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'age' => 'nullable|integer|min:1|max:120',
            'date_of_birth' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);
        
        // Handle profile image upload
        if ($request->hasFile('profile_image')) {
            // Delete old image if exists
            if ($volunteer->profile_image && \Storage::disk('public')->exists($volunteer->profile_image)) {
                \Storage::disk('public')->delete($volunteer->profile_image);
            }
            
            // Store new image
            $path = $request->file('profile_image')->store('profiles', 'public');
            $validated['profile_image'] = $path;
        }
        
        $volunteer->update($validated);
        
        return redirect()->route('volunteer.profile')->with('success', 'Personal information updated successfully!');
    }
    
    /**
     * Update volunteer information (skills, interests, etc.)
     */
    public function updateInfo(Request $request)
    {
        $user = Auth::user();
        $volunteer = Volunteer::where('user_id', $user->user_id)->first();
        
        if (!$volunteer) {
            return redirect()->back()->with('error', 'Volunteer profile not found.');
        }
        
        $validated = $request->validate([
            'skills' => 'nullable|string|max:500',
            'interests' => 'nullable|string|max:500',
            'location' => 'nullable|string|max:255',
            'availability' => 'nullable|string|max:255'
        ]);
        
        $volunteer->update($validated);
        
        return redirect()->route('volunteer.profile')->with('success', 'Volunteer information updated successfully!');
    }
    
    /**
     * Display the account settings page
     */
    public function account()
    {
        $user = Auth::user();
        $volunteer = Volunteer::where('user_id', $user->user_id)->first();
        
        // Get stats for the account page
        $stats = $this->getVolunteerStats($volunteer->volunteer_id ?? 0);
        
        return view('volunteer.account', compact('user', 'stats'));
    }
    
    /**
     * Update user password
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);
        
        $user = Auth::user();
        
        // Check if current password is correct
        if (!\Hash::check($request->current_password, $user->password_hash)) {
            return redirect()->back()->with('error', 'Current password is incorrect.');
        }
        
        // Update password
        $user->password_hash = \Hash::make($request->new_password);
        $user->save();
        
        return redirect()->route('volunteer.account')->with('success', 'Password updated successfully!');
    }
    
    /**
     * Deactivate user account
     */
    public function deactivateAccount(Request $request)
    {
        $request->validate([
            'password' => 'required'
        ]);
        
        $user = Auth::user();
        
        // Verify password
        if (!\Hash::check($request->password, $user->password_hash)) {
            return redirect()->back()->with('error', 'Password is incorrect.');
        }
        
        // Soft delete and deactivate
        $user->is_active = false;
        $user->save();
        $user->delete(); // Soft delete if using SoftDeletes trait
        
        // Logout the user
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect()->route('home')->with('success', 'Your account has been deactivated.');
    }
    
    /**
     * Get volunteer stats
     */
    private function getVolunteerStats($volunteerId)
    {
        $approvedRegistrations = EventRegistration::where('volunteer_id', $volunteerId)
            ->where('status', 'approved')
            ->with('event')
            ->get();
        
        return [
            'totalEvents' => $approvedRegistrations->count(),
            'completedEvents' => $approvedRegistrations->filter(function ($reg) {
                return Carbon::parse($reg->event->event_date)->isPast();
            })->count()
        ];
    }
    
    /**
 * Display the messages page
 */
public function messages(Request $request)
{
    $currentUserId = auth()->id();
    $selectedUserId = $request->get('user_id');
    
    // Get all unique conversations for this volunteer
    $conversationUsers = Message::where(function($query) use ($currentUserId) {
            $query->where('sender_id', $currentUserId)
                  ->orWhere('receiver_id', $currentUserId);
        })
        ->with(['sender.organization', 'sender.volunteer', 'receiver.organization', 'receiver.volunteer'])
        ->get()
        ->flatMap(function($message) use ($currentUserId) {
            // Get the other user (not current user)
            return $message->sender_id == $currentUserId 
                ? [$message->receiver] 
                : [$message->sender];
        })
        ->unique('user_id')
        ->filter(); // Remove any null values
    
    // Build conversations array with latest message and unread count
    $conversations = $conversationUsers->map(function($user) use ($currentUserId) {
        // Get latest message between current user and this user
        $latestMessage = Message::betweenUsers($currentUserId, $user->user_id)
            ->orderBy('created_at', 'desc')
            ->first();
        
        // Count unread messages from this user
        $unreadCount = Message::where('sender_id', $user->user_id)
            ->where('receiver_id', $currentUserId)
            ->where('is_read', false)
            ->count();
        
        return [
            'user' => $user,
            'latest_message' => $latestMessage,
            'unread_count' => $unreadCount
        ];
    })
    ->sortByDesc(function($conversation) {
        return $conversation['latest_message']->created_at ?? now();
    })
    ->values();
    
    // Get selected user and messages if user_id is provided
    $selectedUser = null;
    $messages = collect();
    
    if ($selectedUserId) {
        $selectedUser = User::with(['organization', 'volunteer'])->find($selectedUserId);
        
        if ($selectedUser) {
            // Get all messages between current user and selected user
            $messages = Message::betweenUsers($currentUserId, $selectedUserId)
                ->orderBy('created_at', 'asc')
                ->get();
            
            // Mark messages from selected user as read
            Message::where('sender_id', $selectedUserId)
                ->where('receiver_id', $currentUserId)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now()
                ]);
        }
    }
    
    return view('volunteer.messages', compact('conversations', 'selectedUser', 'messages'));
}

/**
 * Send a message
 */
public function sendMessage(Request $request)
{
    $request->validate([
        'receiver_id' => 'required|exists:users,user_id',
        'message' => 'required|string|max:1000'
    ]);
    
    Message::create([
        'sender_id' => auth()->id(),
        'receiver_id' => $request->receiver_id,
        'message' => $request->message,
        'is_read' => false
    ]);
    
    return redirect()->route('volunteer.messages', ['user_id' => $request->receiver_id])
        ->with('success', 'Message sent successfully!');
}
}