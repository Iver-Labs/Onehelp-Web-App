<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Organization;
use App\Models\User;
use App\Models\Volunteer;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VolunteerFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createVolunteerUser(string $email = 'vol@example.com'): array
    {
        $user = User::create([
            'email' => $email,
            'password_hash' => Hash::make('password123'),
            'user_type' => 'volunteer',
            'is_active' => true,
        ]);

        $volunteer = Volunteer::create([
            'user_id' => $user->user_id,
            'first_name' => 'Test',
            'last_name' => 'Volunteer',
            'total_hours' => 0,
            'events_completed' => 0,
        ]);

        return [$user, $volunteer];
    }

    private function createUpcomingEvent(int $maxVolunteers = 10, int $registered = 0): Event
    {
        $orgUser = User::create([
            'email' => 'org' . uniqid() . '@example.com',
            'password_hash' => Hash::make('password123'),
            'user_type' => 'organization',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'user_id' => $orgUser->user_id,
            'org_name' => 'Helper Org',
            'org_type' => 'NGO',
            'contact_person' => 'Alex Org',
            'is_verified' => true,
        ]);

        return Event::create([
            'organization_id' => $org->organization_id,
            'event_name' => 'Park Cleanup',
            'description' => 'Clean up the community park.',
            'category' => 'Environment',
            'event_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'location' => 'City Park',
            'max_volunteers' => $maxVolunteers,
            'registered_count' => $registered,
            'status' => 'open',
        ]);
    }

    public function test_volunteer_login_redirects_to_volunteer_dashboard(): void
    {
        [$user] = $this->createVolunteerUser();

        $response = $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('volunteer.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_login_with_event_redirect_returns_to_event_detail(): void
    {
        [$user] = $this->createVolunteerUser();
        $event = $this->createUpcomingEvent();
        $target = route('events.show', $event->event_id, false);

        $this->get(route('login', ['redirect' => $target]))->assertOk();

        $response = $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(url($target));
    }

    public function test_volunteer_registration_redirects_to_volunteer_dashboard(): void
    {
        $response = $this->post(route('register.volunteer'), [
            'first_name' => 'New',
            'last_name' => 'Helper',
            'email' => 'new.helper@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('volunteer.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_volunteer_can_apply_withdraw_and_reapply(): void
    {
        [$user, $volunteer] = $this->createVolunteerUser();
        $event = $this->createUpcomingEvent();

        $this->actingAs($user);

        // Apply
        $this->post(route('events.register', $event->event_id))
            ->assertRedirect();

        $reg = EventRegistration::where('event_id', $event->event_id)
            ->where('volunteer_id', $volunteer->volunteer_id)
            ->first();

        $this->assertNotNull($reg);
        $this->assertSame('pending', $reg->status);

        // Withdraw
        $this->post(route('volunteer.registrations.cancel', $reg->registration_id))
            ->assertRedirect();

        $this->assertSame('cancelled', $reg->fresh()->status);

        // Re-apply
        $this->post(route('events.register', $event->event_id))
            ->assertRedirect();

        $this->assertSame('pending', $reg->fresh()->status);
    }

    public function test_withdrawing_approved_registration_decrements_event_registered_count(): void
    {
        [$user, $volunteer] = $this->createVolunteerUser();
        $event = $this->createUpcomingEvent(10, 1);

        $reg = EventRegistration::create([
            'event_id' => $event->event_id,
            'volunteer_id' => $volunteer->volunteer_id,
            'status' => 'approved',
            'registered_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('volunteer.registrations.cancel', $reg->registration_id))
            ->assertRedirect();

        $this->assertSame('cancelled', $reg->fresh()->status);
        $this->assertSame(0, $event->fresh()->registered_count);
    }

    public function test_non_volunteer_cannot_access_volunteer_dashboard(): void
    {
        $orgUser = User::create([
            'email' => 'orgonly@example.com',
            'password_hash' => Hash::make('password123'),
            'user_type' => 'organization',
            'is_active' => true,
        ]);

        $this->actingAs($orgUser)
            ->get(route('volunteer.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_does_not_render_fake_placeholder_metrics(): void
    {
        [$user] = $this->createVolunteerUser();

        $response = $this->actingAs($user)->get(route('volunteer.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Volunteers Mobilized');
        $response->assertDontSee('Tree Planting');
        $response->assertDontSee('Lea Santos');
    }

    public function test_volunteer_login_ignores_stale_admin_or_home_intended_url(): void
    {
        [$user] = $this->createVolunteerUser();

        $this->withSession(['url.intended' => url('/admin/events')])
            ->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'password123',
            ])
            ->assertRedirect(route('volunteer.dashboard'));

        $this->post(route('logout'));

        $this->withSession(['url.intended' => url('/')])
            ->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'password123',
            ])
            ->assertRedirect(route('volunteer.dashboard'));
    }

    public function test_authenticated_volunteer_visiting_login_redirects_to_dashboard(): void
    {
        [$user] = $this->createVolunteerUser();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('volunteer.dashboard'));
    }

    public function test_public_navbar_and_hero_show_role_aware_dashboard_bridge(): void
    {
        // Guest sees Login / Sign Up and guest CTAs without inline onclick
        $guestResponse = $this->get(route('home'));
        $guestResponse->assertOk();
        $guestResponse->assertSee('Login');
        $guestResponse->assertSee('Sign Up');
        $guestResponse->assertSee('Join OneHelp');
        $guestResponse->assertDontSee('My Dashboard');
        $guestResponse->assertDontSee('onclick="window.location.href=', false);

        // Volunteer sees 1-click My Dashboard in navbar & hero
        [$volUser] = $this->createVolunteerUser();
        $volResponse = $this->actingAs($volUser)->get(route('home'));
        $volResponse->assertOk();
        $volResponse->assertSee('My Dashboard');
        $volResponse->assertSee('Go to My Dashboard');
        $volResponse->assertSee(route('volunteer.dashboard'));

        // Organization sees Organizer Portal in navbar & hero
        $orgUser = User::create([
            'email' => 'orgnav@example.com',
            'password_hash' => Hash::make('password123'),
            'user_type' => 'organization',
            'is_active' => true,
        ]);
        Organization::create([
            'user_id' => $orgUser->user_id,
            'org_name' => 'Bridge Charity',
            'org_type' => 'NGO',
            'contact_person' => 'Pat Organiser',
            'is_verified' => true,
        ]);
        $orgResponse = $this->actingAs($orgUser)->get(route('home'));
        $orgResponse->assertOk();
        $orgResponse->assertSee('Organizer Portal');
        $orgResponse->assertSee('Open Organizer Portal');
        $orgResponse->assertSee(route('organization.dashboard'));

        // Admin sees Admin Panel in navbar & hero
        $adminUser = User::create([
            'email' => 'adminnav@example.com',
            'password_hash' => Hash::make('password123'),
            'user_type' => 'admin',
            'is_active' => true,
        ]);
        $adminResponse = $this->actingAs($adminUser)->get(route('home'));
        $adminResponse->assertOk();
        $adminResponse->assertSee('Admin Panel');
        $adminResponse->assertSee('Open Admin Panel');
        $adminResponse->assertSee(route('admin.dashboard'));
    }

    public function test_public_events_and_home_cards_reflect_volunteer_registration_status(): void
    {
        [$volUser, $volunteer] = $this->createVolunteerUser();
        $event = $this->createUpcomingEvent();

        $reg = EventRegistration::create([
            'event_id' => $event->event_id,
            'volunteer_id' => $volunteer->volunteer_id,
            'status' => 'pending',
            'registered_at' => now(),
        ]);

        $this->actingAs($volUser)
            ->get(route('events'))
            ->assertOk()
            ->assertSee('Pending review')
            ->assertSee('View Registration');

        $this->actingAs($volUser)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Pending review')
            ->assertSee('View Registration');

        $reg->update(['status' => 'approved']);

        $this->actingAs($volUser)
            ->get(route('events'))
            ->assertOk()
            ->assertSee('Registered')
            ->assertSee('View Registration');
    }
}
