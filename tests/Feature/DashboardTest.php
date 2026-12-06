<?php

namespace Tests\Feature;

use App\Actions\Properties\ChangePropertyStatus;
use App\Enums\FollowUpStatus;
use App\Enums\LeadStatus;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Company $group;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-15 12:00', 'Asia/Kolkata'));
        $this->group = Company::factory()->create(['current_period_ends_at' => now()->addMonth()]);
        $this->owner = User::factory()->inCompany($this->group, UserRole::Owner)->create(['name' => 'Dhruv Shah']);
        $this->agent = User::factory()->inCompany($this->group)->create();
    }

    private function lead(array $attributes = []): Lead
    {
        return Lead::factory()->forCompany($this->group)->create(['assigned_to' => $this->owner->id, ...$attributes]);
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_the_month_is_compared_with_the_month_before(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-10 12:00', 'Asia/Kolkata'));
        $this->lead();
        $this->lead();
        $this->travelBack();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 12:00', 'Asia/Kolkata'));

        $this->lead();
        $this->lead();
        $this->lead(['status' => LeadStatus::Converted, 'converted_at' => now()]);

        $this->actingAs($this->owner)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('greeting', 'Good afternoon, Dhruv')
                ->where('period.value', 'month')
                ->where('period.description', '1 Dec to 15 Dec 2026')
                ->where('kpis.0.key', 'leads')
                ->where('kpis.0.value', 3)
                ->where('kpis.0.previous', 2)
                ->where('kpis.1.key', 'converted')
                ->where('kpis.1.value', 1)
                ->has('trend', 12)
                ->where('trend.11.leads', 3)
                ->where('pipeline.0.count', 4)
                ->has('team', 2));

        $this->actingAs($this->owner)->get(route('dashboard', ['range' => 'last_month']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('period.value', 'last_month')
                ->where('kpis.0.value', 2)
                ->where('kpis.0.previous', 0));
    }

    public function test_units_marked_sold_in_the_period_count_as_sales(): void
    {
        $sold = Property::factory()->create(['company_id' => $this->group->id, 'price' => 1_20_00_000 * 100]);
        $booked = Property::factory()->create(['company_id' => $this->group->id, 'price' => 90_00_000 * 100]);
        Property::factory()->create(['company_id' => $this->group->id]);

        app(ChangePropertyStatus::class)->handle($sold, PropertyStatus::Sold, $this->owner);
        app(ChangePropertyStatus::class)->handle($booked, PropertyStatus::Booked, $this->owner);

        $this->actingAs($this->owner)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.2.key', 'units')
                ->where('kpis.2.value', 1)
                ->where('kpis.2.hint', '1 booked, ₹2.10 Cr in value')
                ->where('inventory.total', 3)
                ->where('inventory.totals.sold', 1)
                ->where('inventory.totals.booked', 1)
                ->where('inventory.totals.available', 1)
                ->where('activity.0.kind', 'property'));
    }

    public function test_agents_see_their_own_figures_and_no_team_table(): void
    {
        $this->lead();
        $this->lead(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.0.value', 1)
                ->where('team', null));
    }

    public function test_your_day_lists_your_overdue_and_todays_follow_ups(): void
    {
        $lead = $this->lead();

        foreach ([now()->subDays(2), now()->addHour(), now()->addDays(3)] as $due) {
            $f = new FollowUp(['type' => 'call', 'due_at' => $due, 'status' => FollowUpStatus::Pending]);
            $f->forceFill(['company_id' => $this->group->id, 'lead_id' => $lead->id, 'assigned_to' => $this->owner->id, 'created_by' => $this->owner->id])->save();
        }

        $this->actingAs($this->owner)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('today.followUps.overdue', 1)
                ->where('today.followUps.today', 1)
                ->has('today.followUps.items', 2)
                ->where('kpis.3.hint', '1 overdue now'));
    }
}
