<?php

namespace Tests\Feature\Bookings;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookingFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_booking_form_is_filled_in_from_the_sale(): void
    {
        $company = Company::factory()->onPlan('business')->create();
        $owner = User::factory()->inCompany($company, UserRole::Owner)->create();
        $customer = Customer::factory()->forCompany($company)->create(['name' => 'Meera Iyer', 'address' => '12 Hill Road', 'city' => 'Pune']);
        $unit = Property::factory()->forCompany($company)->create(['name' => 'Tower A 1203', 'bedrooms' => 3]);

        $booking = new Booking([
            'property_id' => $unit->id,
            'customer_id' => $customer->id,
            'status' => BookingStatus::Booked,
            'booked_on' => '2026-12-10',
            'agreement_value' => 90_00_000_00,
            'discount' => 2_00_000_00,
            'discount_reason' => 'Festive offer',
            'other_charges' => 3_00_000_00,
            'net_value' => 91_00_000_00,
            'token_amount' => 1_00_000_00,
            'assigned_to' => $owner->id,
        ]);
        $booking->company_id = $company->id;
        $booking->reference = 'BKG-0001';
        $booking->save();

        $this->actingAs($owner)->get(route('bookings.form', $booking))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('bookings/print')
                ->where('booking.reference', 'BKG-0001')
                ->where('booking.netValue', 91_00_000_00)
                ->where('booking.discountReason', 'Festive offer')
                ->where('booking.token.amount', 1_00_000_00)
                ->where('buyer.name', 'Meera Iyer')
                ->where('buyer.address', '12 Hill Road, Pune')
                ->where('unit.name', 'Tower A 1203')
                ->where('unit.bedrooms', 3));

        $stranger = User::factory()->inCompany(Company::factory()->onPlan('business')->create(), UserRole::Owner)->create();
        $this->actingAs($stranger)->get(route('bookings.form', $booking))->assertNotFound();
    }
}
