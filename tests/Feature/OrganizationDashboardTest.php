<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Message;
use App\Models\Organization;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrganizationDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createOrganization(array $overrides = []): array
    {
        $user = User::create([
            'email' => 'org' . uniqid() . '@example.com',
            'password_hash' => Hash::make('password123'),
            'user_type' => 'organization',
            'is_active' => true,
        ]);

        $org = Organization::create(array_merge([
            'user_id' => $user->user_id,
            'org_name' => 'Helper Org',
            'org_type' => 'NGO',
            'contact_person' => 'Alex Org',
            'is_verified' => true,
        ], $overrides));

        return [$user, $org];
    }

    public function test_new_organization_sees_honest_empty_states(): void
    {
        [$user] = $this->createOrganization();

        $response = $this->actingAs($user)->get(route('organization.dashboard'));

        $response->assertOk();
        $response->assertSee('No ratings yet', false);
        $response->assertSee('Post your first event', false);
        $response->assertSee('Your impact starts here', false);
        $response->assertDontSee('0.0/5.0', false);
        $response->assertDontSee('lives this year', false);
        $response->assertDontSee('⭐', false);

        if ($dir = getenv('ORG_DASH_DUMP')) {
            file_put_contents($dir . '/empty.html', $response->getContent());
        }
    }

    public function test_every_organization_page_renders_with_shared_shell(): void
    {
        [$user] = $this->createOrganization();

        // organization.applications is left out: its query orders by MySQL's FIELD(),
        // which the SQLite test database does not support.
        foreach ([
            'organization.dashboard',
            'organization.messages',
            'organization.analytics',
            'organization.events.create',
        ] as $route) {
            $this->actingAs($user)->get(route($route))
                ->assertOk()
                ->assertSee('id="orgDrawerToggle"', false)
                ->assertSee('aria-current="page"', false);
        }
    }

    public function test_messages_badge_reflects_real_unread_count(): void
    {
        [$user] = $this->createOrganization();

        // No unread messages: no badge at all (it used to be hardcoded to "1").
        $this->actingAs($user)->get(route('organization.dashboard'))
            ->assertOk()
            ->assertDontSee('unread</span>', false);

        $sender = User::create([
            'email' => 'sender' . uniqid() . '@example.com',
            'password_hash' => Hash::make('password123'),
            'user_type' => 'volunteer',
            'is_active' => true,
        ]);

        foreach ([1, 2, 3] as $i) {
            Message::create([
                'sender_id' => $sender->user_id,
                'receiver_id' => $user->user_id,
                'message' => 'Hi there',
                'is_read' => false,
            ]);
        }

        $this->actingAs($user)->get(route('organization.dashboard'))
            ->assertOk()
            ->assertSee('3<span class="visually-hidden"> unread</span>', false);
    }

    public function test_active_organization_sees_rating_and_mobile_navigation(): void
    {
        [$user, $org] = $this->createOrganization(['rating' => 4.5, 'description' => 'We clean parks.']);

        Event::create([
            'organization_id' => $org->organization_id,
            'event_name' => 'Park Cleanup',
            'description' => 'Clean up the community park.',
            'category' => 'Environment',
            'event_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'location' => 'City Park',
            'max_volunteers' => 10,
            'registered_count' => 0,
            'status' => 'open',
        ]);

        $response = $this->actingAs($user)->get(route('organization.dashboard'));

        $response->assertOk();
        $response->assertSee('4.5/5.0', false);
        $response->assertSee('We clean parks.', false);
        $response->assertDontSee('Post your first event', false);
        $response->assertSee('aria-controls="orgSidebar"', false);
        $response->assertSee('aria-current="page"', false);

        if ($dir = getenv('ORG_DASH_DUMP')) {
            file_put_contents($dir . '/active.html', $response->getContent());
        }
    }
}
