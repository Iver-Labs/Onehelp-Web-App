<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Message;
use App\Models\Organization;
use App\Models\OrganizationVerification;
use App\Models\Volunteer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Configure API rate limiter
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->user_id ?: $request->ip());
        });

        // Define role gates
        Gate::define('admin', function ($user) {
            return $user->user_type === 'admin';
        });
        Gate::define('volunteer', function ($user) {
            return $user->user_type === 'volunteer';
        });
        Gate::define('organization', function ($user) {
            return $user->user_type === 'organization';
        });

        // Counts shown as badges in the admin sidebar, on every admin page
        View::composer('layouts.admin-app', function ($view) {
            $view->with('adminNavCounts', [
                'verifications' => OrganizationVerification::where('status', 'pending')->count(),
            ]);
        });

        // Real-time counts shown in the volunteer workspace navigation
        View::composer('layouts.volunteer-app', function ($view) {
            $user = Auth::user();
            if (!$user || $user->user_type !== 'volunteer') {
                $view->with('volunteerNavCounts', ['unreadMessages' => 0, 'pendingApplications' => 0]);
                return;
            }

            $volunteer = Volunteer::where('user_id', $user->user_id)->first();
            $unreadMessages = Message::where('receiver_id', $user->user_id)->where('is_read', false)->count();
            $pendingApplications = $volunteer
                ? EventRegistration::where('volunteer_id', $volunteer->volunteer_id)->where('status', 'pending')->count()
                : 0;

            $view->with('volunteerNavCounts', [
                'unreadMessages' => $unreadMessages,
                'pendingApplications' => $pendingApplications,
            ]);
        });

        // Real-time counts & profile context shown in the organization workspace navigation
        View::composer('layouts.organization-app', function ($view) {
            $user = Auth::user();
            if (!$user || $user->user_type !== 'organization') {
                $view->with('orgShellOrganization', null);
                $view->with('orgNavCounts', [
                    'pendingApplications' => 0,
                    'unreadMessages' => 0,
                    'openEvents' => 0,
                ]);
                return;
            }

            $org = Organization::where('user_id', $user->user_id)->first();
            $unreadMessages = Message::where('receiver_id', $user->user_id)->where('is_read', false)->count();
            $pendingApplications = $org
                ? EventRegistration::whereHas('event', fn ($q) => $q->where('organization_id', $org->organization_id))
                    ->where('status', 'pending')
                    ->count()
                : 0;
            $openEvents = $org
                ? Event::where('organization_id', $org->organization_id)
                    ->where('status', '!=', 'cancelled')
                    ->whereDate('event_date', '>=', now()->toDateString())
                    ->count()
                : 0;

            $view->with('orgShellOrganization', $org);
            $view->with('orgNavCounts', [
                'pendingApplications' => $pendingApplications,
                'unreadMessages' => $unreadMessages,
                'openEvents' => $openEvents,
            ]);
        });
    }
}
