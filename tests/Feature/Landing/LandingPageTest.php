<?php

namespace Tests\Feature\Landing;

use App\Enums\Module;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\DemoRequest;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\DemoRequested;
use App\Support\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_shows_the_live_plans_and_contact_details(): void
    {
        Platform::set(['support_phone' => '98765 43210', 'support_email' => 'hello@irifly.in']);
        Plan::query()->where('code', 'enterprise')->update(['is_public' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->has('plans', 2)
                ->where('plans.0.code', 'starter')
                ->where('plans.0.monthlyPrice', 199900)
                ->where('plans.0.userLimit', 5)
                ->where('contact.phone', '98765 43210')
                ->where('contact.email', 'hello@irifly.in')
                ->where('heroPhoto', null)
                ->has('teamSizes', 4));
    }

    public function test_every_module_has_a_name_on_the_pricing_table(): void
    {
        // A module put on a plan without a short name here used to break the
        // whole public page with an undefined array key.
        Plan::query()->where('code', 'enterprise')->update([
            'is_public' => true,
            'modules' => array_column(Module::cases(), 'value'),
        ]);

        $named = [];
        // The fluent assertion hands a Collection to the closure, not an array.
        $collect = function (mixed $names) use (&$named): bool {
            $named = [...$named, ...Collection::wrap($names)->all()];

            return true;
        };

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->where('plans.2.code', 'enterprise')
                ->where('plans.2.modules', fn (mixed $names): bool => Collection::wrap($names)->contains('Construction') && $collect($names))
                ->where('plans.2.upcoming', $collect));

        $this->assertCount(count(Module::cases()), $named);

        foreach ($named as $name) {
            $this->assertNotSame('', trim((string) $name));
        }
    }

    public function test_a_demo_request_is_saved_and_emailed_to_the_super_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['is_super_admin' => true, 'company_id' => null]);
        $off = User::factory()->create(['is_super_admin' => true, 'company_id' => null, 'is_active' => false]);

        $this->from(route('home'))->post(route('demo.store'), [
            'name' => 'Kiran Desai',
            'mobile' => '+91 98250 12345',
            'business' => 'Desai Developers',
            'city' => 'Surat',
            'team_size' => '6-15',
            'message' => 'Two towers, 140 flats',
        ])->assertRedirect(route('home'))->assertSessionHasNoErrors();

        $demo = DemoRequest::query()->sole();
        $this->assertSame('+919825012345', $demo->mobile);
        $this->assertSame('Desai Developers', $demo->business);
        $this->assertNull($demo->contacted_at);

        Notification::assertSentTo($admin, DemoRequested::class);
        Notification::assertNotSentTo($off, DemoRequested::class);
    }

    public function test_a_demo_request_needs_a_name_and_an_indian_mobile(): void
    {
        $this->post(route('demo.store'), ['name' => '', 'mobile' => '12345'])
            ->assertSessionHasErrors(['name', 'mobile']);
        $this->post(route('demo.store'), ['name' => 'Kiran', 'mobile' => '9825012345', 'team_size' => '500'])
            ->assertSessionHasErrors('team_size');

        $this->assertSame(0, DemoRequest::query()->count());
    }

    public function test_bots_that_fill_the_hidden_field_are_ignored(): void
    {
        $this->post(route('demo.store'), ['name' => 'Bot', 'mobile' => '9825012345', 'website' => 'http://spam.example'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, DemoRequest::query()->count());
    }

    public function test_super_admins_see_and_close_demo_requests(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true, 'company_id' => null]);
        $demo = DemoRequest::query()->create(['name' => 'Kiran Desai', 'mobile' => '+919825012345']);

        $this->actingAs($admin)->get(route('admin.demos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/demos')
                ->has('demos.data', 1)
                ->where('counts.new', 1)
                ->where('admin.newDemos', 1));

        $this->actingAs($admin)->patch(route('admin.demos.update', $demo), ['contacted' => true])->assertSessionHasNoErrors();
        $this->assertNotNull($demo->fresh()->contacted_at);
        $this->assertSame($admin->id, $demo->fresh()->contacted_by);

        $this->actingAs($admin)->get(route('admin.demos.index', ['tab' => 'contacted']))
            ->assertInertia(fn (Assert $page) => $page->has('demos.data', 1)->where('counts.new', 0));
    }

    public function test_group_users_cannot_see_demo_requests(): void
    {
        $owner = User::factory()->inCompany(Company::factory()->create(), UserRole::Owner)->create();

        $this->actingAs($owner)->get(route('admin.demos.index'))->assertNotFound();
    }
}
