<?php

namespace Tests\Feature\Properties;

use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PropertyDealCustomerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private Property $property;

    private Customer $buyer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->property = Property::factory()->forCompany($this->company)->create();
        $this->buyer = Customer::factory()->forCompany($this->company)->create(['name' => 'Rahul Shah']);
    }

    public function test_sold_needs_a_customer(): void
    {
        $this->actingAs($this->owner)
            ->patch(route('properties.status', $this->property), ['status' => 'sold'])
            ->assertSessionHasErrors('customer_id');

        $this->assertSame(PropertyStatus::Available, $this->property->fresh()->status);
    }

    public function test_sold_records_the_customer_on_both_sides(): void
    {
        $this->actingAs($this->owner)
            ->patch(route('properties.status', $this->property), ['status' => 'sold', 'customer_id' => $this->buyer->id])
            ->assertSessionHasNoErrors();

        $property = $this->property->fresh();
        $this->assertSame(PropertyStatus::Sold, $property->status);
        $this->assertSame($this->buyer->id, $property->deal_customer_id);
        $this->assertNotNull($property->deal_at);

        $this->get(route('properties.show', $property))
            ->assertInertia(fn (Assert $page) => $page->where('property.dealCustomer.name', 'Rahul Shah')->where('property.dealCustomer.label', 'Sold to'));

        $this->get(route('customers.show', $this->buyer))
            ->assertInertia(fn (Assert $page) => $page->has('deals', 1)->where('deals.0.id', $this->property->id));
    }

    public function test_going_back_to_available_clears_the_customer(): void
    {
        $this->actingAs($this->owner)
            ->patch(route('properties.status', $this->property), ['status' => 'booked', 'customer_id' => $this->buyer->id]);
        $this->patch(route('properties.status', $this->property), ['status' => 'available']);

        $property = $this->property->fresh();
        $this->assertNull($property->deal_customer_id);
        $this->assertNull($property->deal_at);
    }

    public function test_a_customer_of_another_group_is_refused(): void
    {
        $other = Customer::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)
            ->patch(route('properties.status', $this->property), ['status' => 'rented', 'customer_id' => $other->id])
            ->assertSessionHasErrors('customer_id');
    }

    public function test_bulk_cannot_mark_listings_sold(): void
    {
        $this->actingAs($this->owner)
            ->post(route('properties.bulk'), ['ids' => [$this->property->id], 'action' => 'status', 'status' => 'sold'])
            ->assertSessionHasErrors('status');
    }
}
