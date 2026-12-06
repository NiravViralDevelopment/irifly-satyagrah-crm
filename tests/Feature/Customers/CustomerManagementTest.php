<?php

namespace Tests\Feature\Customers;

use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\CustomerType;
use App\Enums\LeadStatus;
use App\Enums\PropertyCategory;
use App\Enums\RequirementIntent;
use App\Enums\RequirementStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerRequirement;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    private function validCustomer(array $overrides = []): array
    {
        return [
            'type' => 'buyer',
            'name' => 'Rohan Mehta',
            'mobile' => '+91 98200 41123',
            'alternate_mobile' => '',
            'email' => 'Rohan@Example.com',
            'preferred_contact' => 'whatsapp',
            'address' => '12 Hill Road, Bandra West',
            'city' => 'Mumbai',
            'pincode' => '400 050',
            'occupation' => 'Doctor',
            'organisation' => '',
            'date_of_birth' => '1985-08-25',
            'source' => 'referral',
            'assigned_to' => (string) $this->agent->id,
            'notes' => 'Prefers weekend visits.',
            ...$overrides,
        ];
    }

    private function customer(array $attributes = []): Customer
    {
        return Customer::factory()->forCompany($this->company)->create($attributes);
    }

    public function test_guests_cannot_see_customers(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
    }

    public function test_the_list_shows_only_the_companys_own_customers(): void
    {
        $this->customer(['name' => 'Ours', 'type' => CustomerType::Buyer]);
        $this->customer(['name' => 'Also ours', 'type' => CustomerType::Seller]);
        Customer::factory()->forCompany(Company::factory()->create())->create(['name' => 'Theirs']);

        $this->actingAs($this->owner)->get(route('customers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('customers/index')
                ->has('customers.data', 2)
                ->where('counts.buyer', 1)
                ->where('counts.seller', 1));
    }

    public function test_another_companys_customer_is_not_found(): void
    {
        $theirs = Customer::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)->get(route('customers.show', $theirs))->assertNotFound();
        $this->actingAs($this->owner)->patch(route('customers.update', $theirs), $this->validCustomer())->assertNotFound();
    }

    public function test_agents_see_only_their_own_customers(): void
    {
        $mine = $this->customer(['assigned_to' => $this->agent->id]);
        $other = $this->customer(['assigned_to' => $this->owner->id]);

        $this->actingAs($this->agent)->get(route('customers.index'))
            ->assertInertia(fn (Assert $page) => $page->has('customers.data', 1)->where('customers.data.0.id', $mine->id));

        $this->actingAs($this->agent)->get(route('customers.show', $other))->assertForbidden();
        $this->actingAs($this->agent)->get(route('customers.show', $mine))->assertOk();
    }

    public function test_adding_a_customer_normalises_input_and_logs_it(): void
    {
        $this->actingAs($this->owner)->post(route('customers.store'), $this->validCustomer())
            ->assertSessionHasNoErrors();

        $customer = Customer::firstOrFail();
        $this->assertSame('+919820041123', $customer->mobile);
        $this->assertSame('rohan@example.com', $customer->email);
        $this->assertSame('400050', $customer->pincode);
        $this->assertSame('1985-08-25', $customer->date_of_birth->format('Y-m-d'));
        $this->assertSame($this->agent->id, $customer->assigned_to);
        $this->assertSame(CustomerActivityType::Created, $customer->activities()->first()->type);
    }

    public function test_adding_a_customer_also_adds_a_converted_lead(): void
    {
        $this->actingAs($this->owner)->post(route('customers.store'), $this->validCustomer([
            'add_requirement' => '1',
            'requirement' => ['intent' => 'buy', 'property_category' => 'residential', 'budget_to' => '1,50,00,000', 'locations' => 'Powai, Andheri'],
        ]))->assertSessionHasNoErrors();

        $customer = Customer::firstOrFail();
        $lead = Lead::firstOrFail();
        $this->assertSame($customer->id, $lead->customer_id);
        $this->assertSame(LeadStatus::Converted, $lead->status);
        $this->assertSame('+919820041123', $lead->mobile);
        $this->assertSame($this->agent->id, $lead->assigned_to);
        $this->assertSame('Powai', $lead->preferred_location);
        $this->assertSame(1_50_00_000 * 100, $lead->budget_to);
    }

    public function test_adding_a_customer_links_an_existing_lead_instead_of_adding_another(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919820041123', 'status' => LeadStatus::Interested]);

        $this->actingAs($this->owner)->post(route('customers.store'), $this->validCustomer())->assertSessionHasNoErrors();

        $this->assertSame(1, Lead::count());
        $this->assertSame(Customer::firstOrFail()->id, $lead->fresh()->customer_id);
        $this->assertSame(LeadStatus::Interested, $lead->fresh()->status);
    }

    public function test_adding_a_customer_with_a_first_requirement(): void
    {
        $this->actingAs($this->owner)->post(route('customers.store'), $this->validCustomer([
            'add_requirement' => '1',
            'requirement' => [
                'intent' => 'buy',
                'property_category' => 'residential',
                'property_type' => 'flat',
                'bedrooms' => '3',
                'budget_from' => '1,20,00,000',
                'budget_to' => '1,50,00,000',
                'locations' => 'Andheri West, Powai',
                'timeline' => 'within_3_months',
                'loan_required' => '1',
            ],
        ]))->assertSessionHasNoErrors();

        $requirement = CustomerRequirement::firstOrFail();
        $this->assertSame(RequirementIntent::Buy, $requirement->intent);
        $this->assertSame(1_20_00_000 * 100, $requirement->budget_from);
        $this->assertSame(3, $requirement->bedrooms);
        $this->assertTrue($requirement->loan_required);
        $this->assertSame(RequirementStatus::Active, $requirement->status);
    }

    public function test_customer_validation(): void
    {
        $this->customer(['mobile' => '+919820041123', 'name' => 'Existing Person']);

        $this->actingAs($this->owner)
            ->post(route('customers.store'), $this->validCustomer([
                'type' => 'alien',
                'alternate_mobile' => '98200 41123',
                'pincode' => '0123',
                'date_of_birth' => '2099-01-01',
            ]))
            ->assertSessionHasErrors(['type', 'mobile', 'alternate_mobile', 'pincode', 'date_of_birth']);

        $this->assertSame(1, Customer::count());
    }

    public function test_the_same_mobile_is_allowed_in_another_company(): void
    {
        Customer::factory()->forCompany(Company::factory()->create())->create(['mobile' => '+919820041123']);

        $this->actingAs($this->owner)->post(route('customers.store'), $this->validCustomer())->assertSessionHasNoErrors();
    }

    public function test_agents_cannot_assign_customers_and_their_new_customers_are_theirs(): void
    {
        $this->actingAs($this->agent)
            ->post(route('customers.store'), $this->validCustomer(['assigned_to' => (string) $this->owner->id]))
            ->assertSessionHasNoErrors();

        $customer = Customer::firstOrFail();
        $this->assertSame($this->agent->id, $customer->assigned_to);

        $this->actingAs($this->agent)->patch(route('customers.assign', $customer), ['assigned_to' => $this->owner->id])->assertForbidden();
        $this->actingAs($this->agent)->delete(route('customers.destroy', $customer))->assertForbidden();
    }

    public function test_editing_logs_the_changed_fields(): void
    {
        // City set explicitly: the factory picks one at random, and it could already be Pune.
        $customer = $this->customer(['mobile' => '+919820041123', 'type' => CustomerType::Buyer, 'city' => 'Mumbai', 'assigned_to' => $this->agent->id]);

        $this->actingAs($this->owner)
            ->patch(route('customers.update', $customer), $this->validCustomer(['type' => 'investor', 'city' => 'Pune']))
            ->assertSessionHasNoErrors();

        $this->assertSame(CustomerType::Investor, $customer->fresh()->type);
        $logged = $customer->activities()->where('type', CustomerActivityType::Updated)->first();
        $this->assertContains('type', $logged->meta['fields']);
        $this->assertContains('city', $logged->meta['fields']);
    }

    public function test_requirements_are_added_edited_closed_and_removed(): void
    {
        $customer = $this->customer(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->post(route('customers.requirements.store', $customer), [
            'intent' => 'sell',
            'property_type' => 'flat',
            'bedrooms' => '2',
            'budget_from' => '95,00,000',
            'locations' => 'Baner',
        ])->assertSessionHasNoErrors();

        $requirement = $customer->requirements()->firstOrFail();
        $this->assertSame(95_00_000 * 100, $requirement->budget_from);

        $this->actingAs($this->agent)->patch(route('customers.requirements.update', [$customer, $requirement]), [
            'intent' => 'sell',
            'budget_from' => '90,00,000',
            'budget_to' => '80,00,000',
        ])->assertSessionHasErrors('budget_to');

        $this->actingAs($this->agent)->patch(route('customers.requirements.update', [$customer, $requirement]), [
            'intent' => 'sell',
            'property_type' => 'flat',
            'bedrooms' => '2',
            'budget_from' => '95,00,000',
            'locations' => 'Baner',
            'status' => 'fulfilled',
        ])->assertSessionHasNoErrors();

        $this->assertSame(RequirementStatus::Fulfilled, $requirement->fresh()->status);
        $this->assertTrue($customer->activities()->where('type', CustomerActivityType::RequirementClosed)->exists());

        $this->actingAs($this->agent)->delete(route('customers.requirements.destroy', [$customer, $requirement]))->assertRedirect();
        $this->assertSame(0, $customer->requirements()->count());
    }

    public function test_a_requirement_cannot_be_changed_through_another_customer(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $requirement = $other->requirements()->forceCreate([
            'company_id' => $this->company->id,
            'intent' => RequirementIntent::Buy,
            'status' => RequirementStatus::Active,
        ]);

        $this->actingAs($this->owner)
            ->patch(route('customers.requirements.update', [$customer, $requirement]), ['intent' => 'sell'])
            ->assertNotFound();
    }

    public function test_notes_and_calls_are_logged(): void
    {
        $customer = $this->customer();

        $this->actingAs($this->owner)->post(route('customers.activities.store', $customer), ['type' => 'call', 'body' => 'Discussed Baner options.'])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($customer->fresh()->last_contacted_at);
        $this->assertSame('Discussed Baner options.', $customer->activities()->first()->body);
    }

    public function test_converting_a_lead_creates_a_customer_with_a_requirement(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create([
            'status' => LeadStatus::Negotiation,
            'mobile' => '+919820041123',
            'property_category' => PropertyCategory::Residential,
            'budget_from' => 1_20_00_000_00,
            'budget_to' => 1_50_00_000_00,
            'preferred_location' => 'Powai',
            'interested_property' => '3 BHK, Lakeview',
            'assigned_to' => $this->agent->id,
        ]);

        $this->actingAs($this->agent)->post(route('leads.convert', $lead))->assertRedirect();

        $customer = Customer::firstOrFail();
        $this->assertSame($lead->name, $customer->name);
        $this->assertSame(CustomerType::Buyer, $customer->type);
        $this->assertSame($this->agent->id, $customer->assigned_to);
        $this->assertSame($customer->id, $lead->fresh()->customer_id);
        $this->assertSame(LeadStatus::Converted, $lead->fresh()->status);

        $requirement = $customer->requirements()->firstOrFail();
        $this->assertSame('Powai', $requirement->locations);
        $this->assertSame(1_50_00_000_00, $requirement->budget_to);
        $this->assertTrue($lead->activities()->where('type', ActivityType::CustomerLinked)->exists());

        // Converting again does not create a second customer.
        $this->actingAs($this->agent)->post(route('leads.convert', $lead))->assertRedirect();
        $this->assertSame(1, Customer::count());
    }

    public function test_converting_a_lead_links_an_existing_customer_with_the_same_mobile(): void
    {
        $existing = $this->customer(['mobile' => '+919820041123', 'assigned_to' => $this->owner->id]);
        $lead = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919820041123']);

        $this->actingAs($this->owner)->post(route('leads.convert', $lead))->assertRedirect(route('customers.show', $existing));

        $this->assertSame(1, Customer::count());
        $this->assertSame($existing->id, $lead->fresh()->customer_id);
        $this->assertTrue($existing->activities()->where('type', CustomerActivityType::LeadLinked)->exists());
    }

    public function test_moving_a_lead_to_converted_creates_its_customer(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create([
            'status' => LeadStatus::SiteVisit,
            'assigned_to' => $this->agent->id,
            'property_category' => PropertyCategory::Rental,
        ]);

        $this->actingAs($this->agent)->patch(route('leads.status', $lead), ['status' => 'converted'])
            ->assertSessionHasNoErrors();

        $customer = Customer::where('mobile', $lead->mobile)->firstOrFail();
        $this->assertSame(CustomerType::Tenant, $customer->type);
        $this->assertSame(RequirementIntent::Rent, $customer->requirements()->first()->intent);
        $this->assertSame($customer->id, $lead->fresh()->customer_id);

        // Moving it away and back does not make a second profile.
        $this->actingAs($this->agent)->patch(route('leads.status', $lead), ['status' => 'negotiation']);
        $this->actingAs($this->agent)->patch(route('leads.status', $lead), ['status' => 'converted']);
        $this->assertSame(1, Customer::count());
    }

    public function test_bulk_converting_leads_creates_customers_and_reuses_matching_mobiles(): void
    {
        $existing = $this->customer(['mobile' => '+919820041123']);
        $matching = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919820041123']);
        $fresh = Lead::factory()->forCompany($this->company)->create();

        $this->actingAs($this->owner)->post(route('leads.bulk'), [
            'ids' => [$matching->id, $fresh->id],
            'action' => 'status',
            'status' => 'converted',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Customer::count());
        $this->assertSame($existing->id, $matching->fresh()->customer_id);
        $this->assertNotNull($fresh->fresh()->customer_id);
    }

    public function test_a_lead_added_as_converted_becomes_a_customer(): void
    {
        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Sunita Reddy',
            'mobile' => '9866677788',
            'source' => 'referral',
            'status' => 'converted',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Customer::where('mobile', '+919866677788')->exists());
    }

    public function test_agents_cannot_convert_leads_they_cannot_see(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->owner->id]);

        $this->actingAs($this->agent)->post(route('leads.convert', $lead))->assertForbidden();
        $this->assertSame(0, Customer::count());
    }

    public function test_bulk_actions_stay_inside_the_company(): void
    {
        $ours = $this->customer(['type' => CustomerType::Buyer]);
        $theirs = Customer::factory()->forCompany(Company::factory()->create())->create(['type' => CustomerType::Buyer]);

        $this->actingAs($this->owner)->post(route('customers.bulk'), [
            'ids' => [$ours->id, $theirs->id],
            'action' => 'type',
            'type' => 'investor',
        ])->assertSessionHasNoErrors();

        $this->assertSame(CustomerType::Investor, $ours->fresh()->type);
        $this->assertSame(CustomerType::Buyer, Customer::withoutGlobalScopes()->find($theirs->id)->type);

        $this->actingAs($this->agent)->post(route('customers.bulk'), ['ids' => [$ours->id], 'action' => 'delete'])->assertForbidden();
    }

    public function test_filters_by_type_city_and_requirement(): void
    {
        $withNeed = $this->customer(['type' => CustomerType::Investor, 'city' => 'Pune']);
        $withNeed->requirements()->forceCreate(['company_id' => $this->company->id, 'intent' => RequirementIntent::Buy, 'status' => RequirementStatus::Active]);
        $this->customer(['type' => CustomerType::Investor, 'city' => 'Mumbai']);
        $this->customer(['type' => CustomerType::Seller, 'city' => 'Pune']);

        $this->actingAs($this->owner)->get(route('customers.index', ['type' => 'investor', 'city' => 'Pune']))
            ->assertInertia(fn (Assert $page) => $page->has('customers.data', 1)->where('customers.data.0.id', $withNeed->id));

        $this->actingAs($this->owner)->get(route('customers.index', ['requirement' => 'active']))
            ->assertInertia(fn (Assert $page) => $page->has('customers.data', 1)->where('customers.data.0.activeRequirements', 1));
    }

    public function test_export_and_import(): void
    {
        $this->customer(['name' => 'Exported Person', 'mobile' => '+919811111111']);

        $csv = $this->actingAs($this->owner)->get(route('customers.csv.download'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Exported Person', $csv);

        $file = UploadedFile::fake()->createWithContent('customers.csv', implode("\n", [
            'type,name,mobile,city,intent,property_type,bedrooms,budget_from,budget_to,locations',
            'Investor,Harish Menon,9833344455,Bengaluru,Buy,Office space,,15000000,25000000,Whitefield',
            'Seller,Meena Shah,9930022871,Pune,Sell,Flat / apartment,2 BHK,9500000,,Baner',
            'Buyer,Duplicate Person,9811111111,Pune,,,,,,',
            'Buyer,,9822222222,Pune,,,,,,',
        ]));

        $this->actingAs($this->owner)->post(route('customers.csv.upload'), ['file' => $file])->assertRedirect(route('customers.index'));

        $this->assertSame(3, Customer::count());
        $meena = Customer::where('mobile', '+919930022871')->firstOrFail();
        $this->assertSame(CustomerType::Seller, $meena->type);
        $this->assertSame(2, $meena->requirements()->first()->bedrooms);
        $this->assertSame(RequirementIntent::Sell, $meena->requirements()->first()->intent);
    }

    public function test_the_lead_page_shows_its_customer(): void
    {
        $customer = $this->customer();
        $lead = Lead::factory()->forCompany($this->company)->create();
        $lead->forceFill(['customer_id' => $customer->id])->save();

        $this->actingAs($this->owner)->get(route('leads.show', $lead))
            ->assertInertia(fn (Assert $page) => $page
                ->where('lead.customer.id', $customer->id)
                ->where('can.convert', true));
    }
}
