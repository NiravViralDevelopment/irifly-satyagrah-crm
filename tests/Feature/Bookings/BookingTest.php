<?php

namespace Tests\Feature\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private Property $unit;

    private Customer $buyer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->unit = Property::factory()->forCompany($this->company)->create();
        $this->buyer = Customer::factory()->forCompany($this->company)->create(['name' => 'Rahul Shah']);
    }

    /**
     * @param  array<string, mixed>  $over
     * @return array<string, mixed>
     */
    private function payload(array $over = []): array
    {
        return [
            'property_id' => $this->unit->id,
            'customer_id' => $this->buyer->id,
            'status' => BookingStatus::Booked->value,
            'booked_on' => now()->toDateString(),
            'agreement_value' => '50,00,000',
            'discount' => '1,00,000',
            'other_charges' => '50,000',
            'token_amount' => '2,00,000',
            'token_paid_on' => now()->toDateString(),
            'token_mode' => 'upi',
            ...$over,
        ];
    }

    public function test_recording_a_sale_prices_it_and_books_the_unit(): void
    {
        $this->actingAs($this->owner)
            ->post(route('bookings.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->firstOrFail();

        $this->assertSame(50_00_000_00, $booking->agreement_value);
        $this->assertSame(1_00_000_00, $booking->discount);
        // 50,00,000 less 1,00,000 plus 50,000
        $this->assertSame(49_50_000_00, $booking->net_value);
        $this->assertStringStartsWith('BKG-', $booking->reference);

        $unit = $this->unit->fresh();
        $this->assertSame(PropertyStatus::Booked, $unit->status);
        $this->assertSame($this->buyer->id, $unit->deal_customer_id);
    }

    public function test_registering_a_sale_marks_the_unit_sold(): void
    {
        $this->actingAs($this->owner)->post(route('bookings.store'), $this->payload());
        $booking = Booking::query()->firstOrFail();

        $this->patch(route('bookings.update', $booking), $this->payload([
            'status' => BookingStatus::Registered->value,
            'registered_on' => now()->toDateString(),
        ]))->assertSessionHasNoErrors();

        $this->assertSame(PropertyStatus::Sold, $this->unit->fresh()->status);
    }

    public function test_a_unit_cannot_be_sold_twice(): void
    {
        $this->actingAs($this->owner)->post(route('bookings.store'), $this->payload());

        $other = Customer::factory()->forCompany($this->company)->create();

        $this->post(route('bookings.store'), $this->payload(['customer_id' => $other->id]))
            ->assertSessionHasErrors('property_id');

        $this->assertSame(1, Booking::query()->count());
    }

    public function test_cancelling_frees_the_unit_and_records_the_refund(): void
    {
        $this->actingAs($this->owner)->post(route('bookings.store'), $this->payload());
        $booking = Booking::query()->firstOrFail();

        $this->post(route('bookings.cancel', $booking), [
            'cancellation_reason' => 'Loan refused.',
            'refund_amount' => '1,50,000',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertSame(1_50_000_00, $booking->refund_amount);
        $this->assertNotNull($booking->refunded_on);

        $unit = $this->unit->fresh();
        $this->assertSame(PropertyStatus::Available, $unit->status);
        $this->assertNull($unit->deal_customer_id);

        // The unit is free, so it can be sold to someone else.
        $this->post(route('bookings.store'), $this->payload([
            'customer_id' => Customer::factory()->forCompany($this->company)->create()->id,
        ]))->assertSessionHasNoErrors();
    }

    public function test_a_discount_cannot_exceed_the_agreement_value(): void
    {
        $this->actingAs($this->owner)
            ->post(route('bookings.store'), $this->payload(['discount' => '60,00,000']))
            ->assertSessionHasErrors('discount');
    }

    public function test_the_list_shows_live_value_and_token_collected(): void
    {
        $this->actingAs($this->owner)->post(route('bookings.store'), $this->payload());

        $this->get(route('bookings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/index')
                ->where('summary.liveCount', 1)
                ->where('summary.liveValue', 49_50_000_00)
                ->where('summary.tokenCollected', 2_00_000_00));
    }

    public function test_a_starter_group_is_offered_an_upgrade_instead(): void
    {
        $small = Company::factory()->onPlan('starter')->create();
        $user = User::factory()->inCompany($small, UserRole::Owner)->create();

        $this->actingAs($user)->get(route('bookings.index'))
            ->assertInertia(fn (Assert $page) => $page->component('module-locked')->where('module.value', 'deals'));
    }

    public function test_an_agent_sees_only_their_own_sales(): void
    {
        $agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();

        $this->actingAs($this->owner)->post(route('bookings.store'), $this->payload());

        $this->actingAs($agent)->get(route('bookings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('bookings.meta.total', 0));
    }
}
