<?php

namespace Tests\Feature\Team;

use App\Enums\LeadStatus;
use App\Models\Plan;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create(['plan_id' => Plan::where('code', 'starter')->value('id')]);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
    }

    private function newMember(array $overrides = []): array
    {
        return [
            'name' => 'Priya Nair',
            'email' => 'Priya@Skyline.test',
            'phone' => '+91 98765 43210',
            'role' => 'agent',
            'password' => 'Str0ng-pass-2026',
            'password_confirmation' => 'Str0ng-pass-2026',
            ...$overrides,
        ];
    }

    public function test_the_list_shows_only_people_in_the_same_company(): void
    {
        $agent = User::factory()->inCompany($this->company)->create();
        User::factory()->inCompany(Company::factory()->create())->create(['name' => 'Someone Else']);

        $this->actingAs($this->owner)->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/index')
                ->has('users', 2)
                ->where('seats.used', 2)
                ->where('seats.limit', 5)
                ->where('can.create', true));

        $this->assertNotNull($agent);
    }

    public function test_agents_cannot_open_the_users_page(): void
    {
        $agent = User::factory()->inCompany($this->company)->create();

        $this->actingAs($agent)->get(route('users.index'))->assertForbidden();
    }

    public function test_managers_can_see_the_team_but_not_change_it(): void
    {
        $manager = User::factory()->inCompany($this->company, UserRole::Manager)->create();

        $this->actingAs($manager)->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('can.create', false));

        $this->actingAs($manager)->post(route('users.store'), $this->newMember())->assertForbidden();
    }

    public function test_the_owner_adds_an_agent_who_can_sign_in(): void
    {
        $this->actingAs($this->owner)->post(route('users.store'), $this->newMember())
            ->assertSessionHasNoErrors();

        $member = User::where('email', 'priya@skyline.test')->firstOrFail();
        $this->assertSame($this->company->id, $member->company_id);
        $this->assertSame(UserRole::Agent, $member->role);
        $this->assertSame('+919876543210', $member->phone);
        $this->assertTrue($member->is_active);
        $this->assertNotNull($member->email_verified_at);

        auth()->logout();
        $this->post(route('login.store'), ['email' => 'priya@skyline.test', 'password' => 'Str0ng-pass-2026']);
        $this->assertAuthenticatedAs($member);
    }

    public function test_adding_someone_is_validated(): void
    {
        User::factory()->create(['email' => 'taken@skyline.test']);

        $this->actingAs($this->owner)
            ->post(route('users.store'), $this->newMember([
                'email' => 'taken@skyline.test',
                'phone' => '12345',
                'role' => 'owner',
                'password_confirmation' => 'different',
            ]))
            ->assertSessionHasErrors(['email', 'phone', 'role', 'password']);
    }

    public function test_admins_cannot_make_admins_or_touch_the_owner(): void
    {
        $admin = User::factory()->inCompany($this->company, UserRole::Admin)->create();
        $otherAdmin = User::factory()->inCompany($this->company, UserRole::Admin)->create();

        $this->actingAs($admin)->post(route('users.store'), $this->newMember(['role' => 'admin']))
            ->assertSessionHasErrors('role');

        $this->actingAs($admin)->patch(route('users.active', $this->owner), ['active' => false])->assertForbidden();
        $this->actingAs($admin)->patch(route('users.active', $otherAdmin), ['active' => false])->assertForbidden();
        $this->actingAs($admin)->put(route('users.password', $this->owner), [
            'password' => 'Str0ng-pass-2026', 'password_confirmation' => 'Str0ng-pass-2026',
        ])->assertForbidden();
    }

    public function test_nobody_changes_their_own_role_or_turns_themselves_off(): void
    {
        $this->actingAs($this->owner)
            ->patch(route('users.update', $this->owner), ['name' => 'Me', 'role' => 'agent'])
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->patch(route('users.active', $this->owner), ['active' => false])
            ->assertForbidden();
    }

    public function test_people_in_other_companies_cannot_be_changed(): void
    {
        $stranger = User::factory()->inCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)
            ->patch(route('users.update', $stranger), ['name' => 'Hijacked', 'role' => 'agent'])
            ->assertForbidden();
        $this->actingAs($this->owner)
            ->patch(route('users.active', $stranger), ['active' => false])
            ->assertForbidden();

        $this->assertNotSame('Hijacked', $stranger->fresh()->name);
        $this->assertTrue($stranger->fresh()->is_active);
    }

    public function test_the_owner_changes_a_role_and_sets_a_new_password(): void
    {
        $agent = User::factory()->inCompany($this->company)->create();

        $this->actingAs($this->owner)
            ->patch(route('users.update', $agent), ['name' => 'Arjun K', 'phone' => '9876501234', 'role' => 'manager'])
            ->assertSessionHasNoErrors();

        $this->assertSame(UserRole::Manager, $agent->fresh()->role);
        $this->assertSame('Arjun K', $agent->fresh()->name);

        $this->actingAs($this->owner)
            ->put(route('users.password', $agent), ['password' => 'N3w-pass-2026', 'password_confirmation' => 'N3w-pass-2026'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('N3w-pass-2026', $agent->fresh()->password));
    }

    public function test_the_plan_limits_active_users(): void
    {
        User::factory()->count(4)->inCompany($this->company)->create(); // owner + 4 = 5 of 5

        $this->actingAs($this->owner)->post(route('users.store'), $this->newMember())
            ->assertSessionHasErrors('form');
        $this->assertDatabaseMissing('users', ['email' => 'priya@skyline.test']);

        // Turning someone off frees a seat; turning them back on needs one.
        $agent = User::where('company_id', $this->company->id)->where('role', 'agent')->first();
        $this->actingAs($this->owner)->patch(route('users.active', $agent), ['active' => false]);
        $this->actingAs($this->owner)->post(route('users.store'), $this->newMember())->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->patch(route('users.active', $agent), ['active' => true])
            ->assertSessionHasErrors('active');
        $this->assertFalse($agent->fresh()->is_active);
    }

    public function test_turning_someone_off_hands_their_open_leads_to_a_teammate(): void
    {
        $leaving = User::factory()->inCompany($this->company)->create();
        $taking = User::factory()->inCompany($this->company)->create();
        $open = Lead::factory()->forCompany($this->company)->count(2)->create(['assigned_to' => $leaving->id, 'status' => LeadStatus::Interested]);
        $closed = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $leaving->id, 'status' => LeadStatus::Converted]);

        $this->actingAs($this->owner)
            ->patch(route('users.active', $leaving), ['active' => false, 'hand_over_to' => $taking->id])
            ->assertSessionHasNoErrors();

        $this->assertFalse($leaving->fresh()->is_active);
        foreach ($open as $lead) {
            $this->assertSame($taking->id, $lead->fresh()->assigned_to);
        }
        $this->assertSame($leaving->id, $closed->fresh()->assigned_to);
    }

    public function test_leads_cannot_be_handed_to_someone_in_another_company(): void
    {
        $leaving = User::factory()->inCompany($this->company)->create();
        $stranger = User::factory()->inCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)
            ->patch(route('users.active', $leaving), ['active' => false, 'hand_over_to' => $stranger->id])
            ->assertSessionHasErrors('hand_over_to');

        $this->assertTrue($leaving->fresh()->is_active);
    }

    public function test_a_turned_off_account_cannot_sign_in_and_is_signed_out(): void
    {
        $agent = User::factory()->inCompany($this->company)->create(['is_active' => false]);

        $this->post(route('login.store'), ['email' => $agent->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($agent)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
