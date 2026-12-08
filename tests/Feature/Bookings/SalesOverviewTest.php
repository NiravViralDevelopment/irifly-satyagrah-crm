<?php

namespace Tests\Feature\Bookings;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Property;
use App\Models\SalesTarget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SalesOverviewTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('starter')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create(['name' => 'Asha']);
    }

    private function sale(User $to, int $rupees, BookingStatus $status = BookingStatus::Booked, ?string $on = null): Booking
    {
        $booking = new Booking([
            'property_id' => Property::factory()->forCompany($this->company)->create()->id,
            'customer_id' => Customer::factory()->forCompany($this->company)->create()->id,
            'status' => $status,
            'booked_on' => $on ?? now('Asia/Kolkata')->toDateString(),
            'agreement_value' => $rupees * 100,
            'discount' => 0,
            'other_charges' => 0,
            'net_value' => $rupees * 100,
            'assigned_to' => $to->id,
            'created_by' => $to->id,
            'cancelled_on' => $status === BookingStatus::Cancelled ? now('Asia/Kolkata')->toDateString() : null,
        ]);
        $booking->company_id = $this->company->id;
        $booking->reference = 'BKG-'.str_pad((string) (Booking::withoutGlobalScopes()->count() + 1), 4, '0', STR_PAD_LEFT);
        $booking->save();

        return $booking;
    }

    public function test_the_period_counts_live_sales_and_cancellations_separately(): void
    {
        $this->sale($this->agent, 50_00_000);
        $this->sale($this->agent, 30_00_000);
        $this->sale($this->agent, 20_00_000, BookingStatus::Cancelled);

        $this->actingAs($this->owner)->get(route('sales.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/overview')
                ->where('kpis.0.key', 'sales')
                ->where('kpis.0.value', 2)
                ->where('kpis.1.value', 80_00_000_00)
                ->where('kpis.3.value', 1));
    }

    public function test_team_rows_show_progress_against_target(): void
    {
        $this->sale($this->agent, 40_00_000);

        $target = new SalesTarget([
            'user_id' => $this->agent->id,
            'month' => now('Asia/Kolkata')->startOfMonth()->toDateString(),
            'target_value' => 80_00_000_00,
            'target_units' => 2,
        ]);
        $target->company_id = $this->company->id;
        $target->save();

        $this->actingAs($this->owner)->get(route('sales.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('target.value', 80_00_000_00)
                ->where('target.achievedValue', 40_00_000_00)
                ->where('target.achievedUnits', 1)
                ->has('team', 2));
    }

    public function test_a_manager_sets_targets_for_the_month(): void
    {
        $this->actingAs($this->owner)->put(route('sales.targets.update'), [
            'month' => now('Asia/Kolkata')->format('Y-m'),
            'targets' => [
                ['user_id' => $this->agent->id, 'value' => '25,00,000', 'units' => '3'],
                ['user_id' => $this->owner->id, 'value' => '', 'units' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $target = SalesTarget::query()->sole();
        $this->assertSame($this->agent->id, $target->user_id);
        $this->assertSame(25_00_000_00, $target->target_value);
        $this->assertSame(3, $target->target_units);

        // Clearing both fields removes the target.
        $this->put(route('sales.targets.update'), [
            'month' => now('Asia/Kolkata')->format('Y-m'),
            'targets' => [['user_id' => $this->agent->id, 'value' => '', 'units' => '']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, SalesTarget::query()->count());
    }

    public function test_an_agent_cannot_set_targets_and_sees_only_themselves(): void
    {
        $this->sale($this->owner, 10_00_000);
        $this->sale($this->agent, 5_00_000);

        $this->actingAs($this->agent)->put(route('sales.targets.update'), [
            'month' => now('Asia/Kolkata')->format('Y-m'),
            'targets' => [['user_id' => $this->agent->id, 'value' => '99,00,000', 'units' => '9']],
        ])->assertForbidden();

        $this->get(route('sales.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.0.value', 1)
                ->has('team', 1)
                ->where('team.0.id', $this->agent->id)
                ->where('can.setTargets', false));
    }

    public function test_a_target_for_someone_in_another_group_is_refused(): void
    {
        $stranger = User::factory()->inCompany(Company::factory()->create(), UserRole::Agent)->create();

        $this->actingAs($this->owner)->put(route('sales.targets.update'), [
            'month' => now('Asia/Kolkata')->format('Y-m'),
            'targets' => [['user_id' => $stranger->id, 'value' => '10,00,000', 'units' => '1']],
        ])->assertSessionHasErrors('targets.0.user_id');
    }
}
