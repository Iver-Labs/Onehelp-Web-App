<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventImage;
use App\Models\EventRegistration;
use App\Models\Message;
use App\Models\Organization;
use App\Models\User;
use App\Models\Volunteer;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationPortalTest extends TestCase
{
    use RefreshDatabase;

    private function createOrg(string $email = 'org@example.com', string $orgName = 'Helping Org'): array
    {
        $user = User::create([
            'email' => $email,
            'password_hash' => Hash::make('password123'),
            'user_type' => 'organization',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'user_id' => $user->user_id,
            'org_name' => $orgName,
            'org_type' => 'NGO',
            'contact_person' => 'Alex Host',
            'address' => '100 Main St',
            'is_verified' => true,
        ]);

        return [$user, $org];
    }

    private function createVolunteer(string $email = 'vol@example.com'): array
    {
        $user = User::create([
            'email' => $email,
            'password_hash' => Hash::make('password123'),
            'user_type' => 'volunteer',
            'is_active' => true,
        ]);

        $vol = Volunteer::create([
            'user_id' => $user->user_id,
            'first_name' => 'Jamie',
            'last_name' => 'Helper',
            'total_hours' => 0,
            'events_completed' => 0,
        ]);

        return [$user, $vol];
    }

    private function createEvent(Organization $org, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'organization_id' => $org->organization_id,
            'event_name' => 'River Cleanup',
            'description' => 'Clean the riverbank.',
            'category' => 'Environment',
            'event_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'location' => 'North Bank',
            'max_volunteers' => 10,
            'registered_count' => 0,
            'status' => 'open',
        ], $overrides));
    }

    public function test_organization_routes_require_organization_role(): void
    {
        [$volUser] = $this->createVolunteer();
        $adminUser = User::create([
            'email' => 'admin@example.com',
            'password_hash' => Hash::make('password123'),
            'user_type' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($volUser)->get(route('organization.dashboard'))->assertForbidden();
        $this->actingAs($adminUser)->get(route('organization.events'))->assertForbidden();
        $this->actingAs($volUser)->get(route('organization.applications'))->assertForbidden();
    }

    public function test_dashboard_and_profile_update_work_end_to_end(): void
    {
        Storage::fake('public');
        [$orgUser, $org] = $this->createOrg();
        $this->createEvent($org, ['event_name' => 'Food Pantry Drive']);

        $this->actingAs($orgUser)
            ->get(route('organization.dashboard'))
            ->assertOk()
            ->assertSee('Food Pantry Drive')
            ->assertSee('My Events')
            ->assertSee('View public site')
            ->assertDontSee('Founded Not set');

        $logo = UploadedFile::fake()->image('logo.png', 200, 200);
        $this->actingAs($orgUser)
            ->put(route('organization.profile.update'), [
                'org_name' => 'Updated Helping Org',
                'org_type' => 'Foundation',
                'founded_year' => 2019,
                'phone' => '555-9000',
                'contact_person' => 'Maria Host',
                'address' => '200 Civic Ave',
                'description' => 'Updated community bio.',
                'logo_image' => $logo,
            ])
            ->assertRedirect(route('organization.profile'));

        $org->refresh();
        $this->assertSame('Updated Helping Org', $org->org_name);
        $this->assertSame(2019, (int) $org->founded_year);
        $this->assertNotNull($org->logo_image);
        Storage::disk('public')->assertExists($org->logo_image);
    }

    public function test_my_events_lifecycle_and_cross_org_isolation(): void
    {
        [$orgUserA, $orgA] = $this->createOrg('orga@example.com', 'Org Alpha');
        [$orgUserB, $orgB] = $this->createOrg('orgb@example.com', 'Org Beta');

        $upcoming = $this->createEvent($orgA, ['event_name' => 'Alpha Upcoming']);
        $past = $this->createEvent($orgA, [
            'event_name' => 'Alpha Past',
            'event_date' => Carbon::yesterday()->toDateString(),
        ]);
        $otherEvent = $this->createEvent($orgB, ['event_name' => 'Beta Private']);

        $this->actingAs($orgUserA)
            ->get(route('organization.events', ['tab' => 'upcoming']))
            ->assertOk()
            ->assertSee('Alpha Upcoming')
            ->assertDontSee('Alpha Past')
            ->assertDontSee('Beta Private');

        $this->actingAs($orgUserA)
            ->get(route('organization.events', ['tab' => 'past']))
            ->assertOk()
            ->assertSee('Alpha Past')
            ->assertDontSee('Alpha Upcoming');

        $this->actingAs($orgUserA)
            ->put(route('organization.events.update', $upcoming->event_id), [
                'event_name' => 'Alpha Upcoming Edited',
                'description' => 'Updated desc',
                'category' => 'Community',
                'event_date' => Carbon::tomorrow()->toDateString(),
                'start_time' => '10:00',
                'end_time' => '14:00',
                'location' => 'Main Hall',
                'max_volunteers' => 25,
                'status' => 'open',
            ])
            ->assertRedirect(route('organization.events'));

        $this->assertSame('Alpha Upcoming Edited', $upcoming->fresh()->event_name);

        $this->actingAs($orgUserA)
            ->post(route('organization.events.status', $upcoming->event_id), ['status' => 'closed'])
            ->assertRedirect();
        $this->assertSame('closed', $upcoming->fresh()->status);

        // Cross-org IDOR guard
        $this->actingAs($orgUserA)
            ->get(route('organization.events.edit', $otherEvent->event_id))
            ->assertNotFound();
    }

    public function test_manage_applications_returns_ok_syncs_capacity_and_logs_hours(): void
    {
        [$orgUserA, $orgA] = $this->createOrg('orga@example.com', 'Org Alpha');
        [$orgUserB, $orgB] = $this->createOrg('orgb@example.com', 'Org Beta');
        [$volUser, $volunteer] = $this->createVolunteer();

        $eventA = $this->createEvent($orgA, ['max_volunteers' => 1, 'registered_count' => 0]);
        $eventB = $this->createEvent($orgB, ['max_volunteers' => 5, 'registered_count' => 0]);

        $regA = EventRegistration::create([
            'event_id' => $eventA->event_id,
            'volunteer_id' => $volunteer->volunteer_id,
            'status' => 'pending',
            'registered_at' => now(),
        ]);

        $regB = EventRegistration::create([
            'event_id' => $eventB->event_id,
            'volunteer_id' => $volunteer->volunteer_id,
            'status' => 'pending',
            'registered_at' => now(),
        ]);

        // Ensure SQLite-compatible query renders 200 OK (regression check for MySQL FIELD() crash)
        $this->actingAs($orgUserA)
            ->get(route('organization.applications'))
            ->assertOk()
            ->assertSee('Jamie Helper')
            ->assertSee('River Cleanup');

        // Cross-org application update must fail
        $this->actingAs($orgUserA)
            ->put(route('organization.applications.update', $regB->registration_id), ['status' => 'approved'])
            ->assertNotFound();

        // Approve increases registered_count
        $this->actingAs($orgUserA)
            ->put(route('organization.applications.update', $regA->registration_id), ['status' => 'approved'])
            ->assertRedirect();
        $this->assertSame('approved', $regA->fresh()->status);
        $this->assertSame(1, $eventA->fresh()->registered_count);

        // Second applicant blocked when event is at capacity
        [$volUser2, $vol2] = $this->createVolunteer('vol2@example.com');
        $regA2 = EventRegistration::create([
            'event_id' => $eventA->event_id,
            'volunteer_id' => $vol2->volunteer_id,
            'status' => 'pending',
            'registered_at' => now(),
        ]);
        $this->actingAs($orgUserA)
            ->put(route('organization.applications.update', $regA2->registration_id), ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('pending', $regA2->fresh()->status);

        // Log volunteer hours recalculates volunteer totals
        $this->actingAs($orgUserA)
            ->put(route('organization.applications.hours', $regA->registration_id), ['hours_contributed' => 6])
            ->assertRedirect();
        $this->assertSame(6, (int) $regA->fresh()->hours_contributed);
        $this->assertSame(6, (int) $volunteer->fresh()->total_hours);

        // Reject after approve decrements registered_count back to 0
        $this->actingAs($orgUserA)
            ->put(route('organization.applications.update', $regA->registration_id), ['status' => 'rejected'])
            ->assertRedirect();
        $this->assertSame(0, $eventA->fresh()->registered_count);
    }

    public function test_messages_shows_contactable_volunteers_and_analytics_uses_real_rating(): void
    {
        [$orgUser, $org] = $this->createOrg();
        [$volUser, $volunteer] = $this->createVolunteer();
        $event = $this->createEvent($org);

        EventRegistration::create([
            'event_id' => $event->event_id,
            'volunteer_id' => $volunteer->volunteer_id,
            'status' => 'approved',
            'hours_contributed' => 5,
            'registered_at' => now(),
        ]);

        // Messages allows starting chat with applicant volunteer
        $this->actingAs($orgUser)
            ->get(route('organization.messages'))
            ->assertOk()
            ->assertSee('Jamie Helper');

        $this->actingAs($orgUser)
            ->post(route('organization.messages.send'), [
                'receiver_id' => $volUser->user_id,
                'message' => 'Thanks for joining!',
            ])
            ->assertRedirect(route('organization.messages', ['user_id' => $volUser->user_id]));

        // Analytics renders real numbers (1 volunteer, 5 hours) and no hardcoded 4.5 rating when unrated
        $this->actingAs($orgUser)
            ->get(route('organization.analytics'))
            ->assertOk()
            ->assertSee('Volunteers Mobilized')
            ->assertSee('No ratings yet')
            ->assertDontSee('4.5')
            ->assertSee('orgAnalyticsData');
    }
}
