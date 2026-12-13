<?php

namespace Tests\Feature\Bookings;

use App\Enums\ReceiptStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\BookingInstallment;
use App\Models\BookingPayment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookingPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('starter')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();

        // ₹50,00,000 with a ₹2,00,000 UPI token.
        $this->actingAs($this->owner)->post(route('bookings.store'), [
            'property_id' => Property::factory()->forCompany($this->company)->create()->id,
            'customer_id' => Customer::factory()->forCompany($this->company)->create()->id,
            'status' => 'booked',
            'booked_on' => now('Asia/Kolkata')->toDateString(),
            'agreement_value' => '50,00,000',
            'token_amount' => '2,00,000',
            'token_paid_on' => now('Asia/Kolkata')->toDateString(),
            'token_mode' => 'upi',
            'token_reference' => 'UTR123',
        ])->assertSessionHasNoErrors();

        $this->booking = Booking::query()->sole();
    }

    public function test_the_token_becomes_the_first_receipt(): void
    {
        $token = BookingPayment::query()->sole();

        $this->assertTrue($token->is_token);
        $this->assertSame('RCT-0001', $token->reference);
        $this->assertSame(2_00_000_00, $token->amount);
        $this->assertSame(ReceiptStatus::Cleared, $token->status);
        $this->assertSame('UTR123', $token->instrument);

        $this->get(route('bookings.show', $this->booking))
            ->assertInertia(fn (Assert $page) => $page
                ->where('ledger.paid', 2_00_000_00)
                ->where('ledger.balance', 48_00_000_00)
                ->has('payments', 1));
    }

    public function test_changing_the_token_on_the_sale_updates_its_receipt_and_clearing_it_removes_it(): void
    {
        $edit = fn (array $over) => $this->patch(route('bookings.update', $this->booking), [
            'property_id' => $this->booking->property_id,
            'customer_id' => $this->booking->customer_id,
            'status' => 'booked',
            'booked_on' => $this->booking->booked_on->toDateString(),
            'agreement_value' => '50,00,000',
            ...$over,
        ]);

        $edit([
            'token_amount' => '3,00,000',
            'token_paid_on' => now('Asia/Kolkata')->toDateString(),
            'token_mode' => 'upi',
        ])->assertSessionHasNoErrors();

        $this->assertSame(3_00_000_00, BookingPayment::query()->sole()->amount);

        $edit(['token_amount' => ''])->assertSessionHasNoErrors();

        $this->assertSame(0, BookingPayment::query()->count());
    }

    public function test_a_cheque_counts_only_once_it_clears(): void
    {
        $this->post(route('bookings.payments.store', $this->booking), [
            'amount' => '10,00,000',
            'paid_on' => now('Asia/Kolkata')->toDateString(),
            'mode' => 'cheque',
            'instrument' => '004512',
            'bank' => 'HDFC Bank',
        ])->assertSessionHasNoErrors();

        $cheque = BookingPayment::query()->where('is_token', false)->sole();
        $this->assertSame(ReceiptStatus::Pending, $cheque->status);
        $this->assertSame('RCT-0002', $cheque->reference);

        $this->get(route('bookings.show', $this->booking))
            ->assertInertia(fn (Assert $page) => $page
                ->where('ledger.paid', 2_00_000_00)
                ->where('ledger.pending', 10_00_000_00));

        $this->patch(route('bookings.payments.status', [$this->booking, $cheque]), ['status' => 'cleared'])
            ->assertSessionHasNoErrors();

        $this->get(route('bookings.show', $this->booking))
            ->assertInertia(fn (Assert $page) => $page
                ->where('ledger.paid', 12_00_000_00)
                ->where('ledger.balance', 38_00_000_00));
    }

    public function test_a_payment_dated_today_in_india_is_accepted_before_530_am(): void
    {
        // 2 am in India is still the previous day in UTC, the app's own clock.
        $this->travelTo(now()->setTimezone('Asia/Kolkata')->addDay()->setTime(2, 0));
        $todayInIndia = now('Asia/Kolkata')->toDateString();
        $this->assertNotSame($todayInIndia, now('UTC')->toDateString());

        $this->post(route('bookings.payments.store', $this->booking), [
            'amount' => '1,00,000',
            'paid_on' => $todayInIndia,
            'mode' => 'upi',
        ])->assertSessionHasNoErrors();

        $this->post(route('bookings.payments.store', $this->booking), [
            'amount' => '1,00,000',
            'paid_on' => now('Asia/Kolkata')->addDay()->toDateString(),
            'mode' => 'upi',
        ])->assertSessionHasErrors('paid_on');
    }

    public function test_a_schedule_shows_what_is_overdue(): void
    {
        $this->put(route('bookings.schedule.update', $this->booking), [
            'installments' => [
                ['label' => 'On booking', 'amount' => '5,00,000', 'due_on' => now('Asia/Kolkata')->subMonth()->toDateString()],
                ['label' => 'On possession', 'amount' => '45,00,000', 'due_on' => now('Asia/Kolkata')->addYear()->toDateString()],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, BookingInstallment::query()->count());

        // ₹2,00,000 paid against ₹5,00,000 due last month: ₹3,00,000 overdue.
        $this->get(route('bookings.show', $this->booking))
            ->assertInertia(fn (Assert $page) => $page
                ->where('ledger.overdue', 3_00_000_00)
                ->where('ledger.installments.0.state', 'overdue')
                ->where('ledger.installments.1.state', 'upcoming'));

        $this->get(route('bookings.index', ['dues' => 'overdue']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.overdueCount', 1)
                ->where('bookings.meta.total', 1)
                ->where('bookings.data.0.overdue', 3_00_000_00));
    }

    public function test_a_schedule_cannot_add_up_to_more_than_the_sale(): void
    {
        $this->put(route('bookings.schedule.update', $this->booking), [
            'installments' => [['label' => 'All of it and more', 'amount' => '60,00,000', 'due_on' => '']],
        ])->assertSessionHasErrors('installments');

        $this->assertSame(0, BookingInstallment::query()->count());
    }

    public function test_only_a_manager_can_remove_a_receipt(): void
    {
        $agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $this->booking->forceFill(['assigned_to' => $agent->id])->save();
        $receipt = BookingPayment::query()->sole();

        $this->actingAs($agent)
            ->delete(route('bookings.payments.destroy', [$this->booking, $receipt]))
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->delete(route('bookings.payments.destroy', [$this->booking, $receipt]))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, BookingPayment::query()->count());
        // It was the token, so the sale no longer has one.
        $this->assertNull($this->booking->fresh()->token_amount);
    }
}
