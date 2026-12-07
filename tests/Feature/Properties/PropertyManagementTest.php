<?php

namespace Tests\Feature\Properties;

use App\Actions\Properties\PropertyMatcher;
use App\Enums\CustomerType;
use App\Enums\ListingType;
use App\Enums\PropertyActivityType;
use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Enums\RequirementStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerRequirement;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PropertyManagementTest extends TestCase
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

    private function validListing(array $overrides = []): array
    {
        return [
            'name' => '3 BHK, Skyline Heights',
            'listing_type' => 'sell',
            'property_category' => 'residential',
            'property_type' => 'flat',
            'price' => '1,45,00,000',
            'price_negotiable' => '1',
            'area' => '1,250',
            'area_unit' => 'sq_ft',
            'bedrooms' => '3',
            'bathrooms' => '3',
            'furnishing' => 'semi_furnished',
            'parking' => '2',
            'floor' => '12',
            'total_floors' => '22',
            'facing' => 'east',
            'possession' => 'ready',
            'rera_number' => 'p51800012345',
            'project_name' => 'Skyline Heights',
            'locality' => 'Andheri West',
            'city' => 'Mumbai',
            'pincode' => '400 053',
            'description' => 'Corner flat.',
            ...$overrides,
        ];
    }

    private function listing(array $attributes = []): Property
    {
        return Property::factory()->forCompany($this->company)->create($attributes);
    }

    private function requirement(Customer $customer, array $attributes): CustomerRequirement
    {
        return $customer->requirements()->forceCreate([
            'company_id' => $this->company->id,
            'status' => RequirementStatus::Active,
            ...$attributes,
        ]);
    }

    public function test_guests_cannot_see_listings(): void
    {
        $this->get(route('properties.index'))->assertRedirect(route('login'));
    }

    public function test_the_list_shows_only_the_companys_own_listings(): void
    {
        $this->listing(['status' => PropertyStatus::Available]);
        $this->listing(['status' => PropertyStatus::Sold]);
        $theirs = Property::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->agent)->get(route('properties.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('properties/index')
                ->has('properties.data', 2)
                ->where('counts.available', 1)
                ->where('counts.sold', 1));

        $this->actingAs($this->owner)->get(route('properties.show', $theirs))->assertNotFound();
    }

    public function test_adding_a_listing_normalises_input_and_numbers_it(): void
    {
        $this->actingAs($this->owner)->post(route('properties.store'), $this->validListing())->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post(route('properties.store'), $this->validListing(['name' => 'Second']))->assertSessionHasNoErrors();

        $first = Property::where('name', '3 BHK, Skyline Heights')->firstOrFail();
        $this->assertSame('P-0001', $first->reference);
        $this->assertSame('P-0002', Property::where('name', 'Second')->value('reference'));
        $this->assertSame(1_45_00_000 * 100, $first->price);
        $this->assertSame(1250, $first->area_sq_ft);
        $this->assertSame('P51800012345', $first->rera_number);
        $this->assertSame('400053', $first->pincode);
        $this->assertTrue($first->price_negotiable);
        $this->assertSame(PropertyStatus::Available, $first->status);

        // Numbering is per company.
        $other = User::factory()->inCompany(Company::factory()->create(), UserRole::Owner)->create();
        $this->actingAs($other)->post(route('properties.store'), $this->validListing())->assertSessionHasNoErrors();
        $this->assertSame('P-0001', Property::withoutGlobalScopes()->where('company_id', $other->company_id)->value('reference'));
    }

    public function test_area_in_acres_is_converted_for_matching(): void
    {
        $this->actingAs($this->owner)->post(route('properties.store'), $this->validListing([
            'property_type' => 'farmhouse', 'property_category' => 'agricultural_land', 'area' => '0.5', 'area_unit' => 'acre',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(21780, Property::firstOrFail()->area_sq_ft);
    }

    public function test_listing_validation(): void
    {
        $this->actingAs($this->owner)->post(route('properties.store'), $this->validListing([
            'name' => '',
            'listing_type' => 'swap',
            'price' => '',
            'floor' => '12',
            'total_floors' => '5',
            'pincode' => '12',
            'locality' => '',
            'rera_number' => 'P518 <script>',
        ]))->assertSessionHasErrors(['name', 'listing_type', 'price', 'total_floors', 'pincode', 'locality', 'rera_number']);

        $this->assertSame(0, Property::count());
    }

    public function test_agents_see_every_listing_but_change_only_their_own(): void
    {
        $theirs = $this->listing(['assigned_to' => $this->owner->id]);
        $mine = $this->listing(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->get(route('properties.show', $theirs))->assertOk();
        $this->actingAs($this->agent)->patch(route('properties.update', $theirs), $this->validListing())->assertForbidden();
        $this->actingAs($this->agent)->patch(route('properties.update', $mine), $this->validListing())->assertSessionHasNoErrors();
        $this->actingAs($this->agent)->delete(route('properties.destroy', $mine))->assertForbidden();
    }

    public function test_price_changes_and_status_changes_are_logged(): void
    {
        $property = $this->listing(['price' => 1_50_00_000_00, 'assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->patch(route('properties.update', $property), $this->validListing(['price' => '1,40,00,000']))
            ->assertSessionHasNoErrors();
        $this->assertTrue($property->activities()->where('type', PropertyActivityType::PriceChanged)->exists());

        $buyer = Customer::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $this->actingAs($this->agent)->patch(route('properties.status', $property), ['status' => 'booked', 'note' => 'Token received', 'customer_id' => $buyer->id])
            ->assertSessionHasNoErrors();
        $this->assertSame(PropertyStatus::Booked, $property->fresh()->status);
        $this->assertSame('Token received', $property->activities()->where('type', PropertyActivityType::StatusChanged)->value('body'));
    }

    public function test_photos_are_resized_reordered_and_removed(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD is needed to make test images.');
        }

        Storage::fake('public');
        config(['filesystems.property_images' => 'public']);
        $property = $this->listing(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->post(route('properties.images.store', $property), [
            'photos' => [
                UploadedFile::fake()->image('front.jpg', 3000, 2000),
                UploadedFile::fake()->image('kitchen.png', 800, 600),
            ],
        ])->assertSessionHasNoErrors();

        $images = $property->images()->get();
        $this->assertCount(2, $images);
        $this->assertSame(1920, $images[0]->width);
        Storage::disk('public')->assertExists($images[0]->path);
        Storage::disk('public')->assertExists($images[0]->thumb_path);
        $this->assertStringStartsWith("companies/{$this->company->id}/properties/{$property->id}/", $images[0]->path);

        $this->actingAs($this->agent)->patch(route('properties.images.update', [$property, $images[1]]), ['action' => 'cover']);
        $this->assertSame($images[1]->id, $property->images()->first()->id);

        $this->actingAs($this->agent)->delete(route('properties.images.destroy', [$property, $images[0]]));
        Storage::disk('public')->assertMissing($images[0]->path);
        $this->assertSame(1, $property->images()->count());
    }

    public function test_photos_must_be_images_and_belong_to_the_listing(): void
    {
        Storage::fake('public');
        $property = $this->listing(['assigned_to' => $this->agent->id]);
        $other = $this->listing();
        $image = $other->images()->forceCreate([
            'company_id' => $this->company->id, 'disk' => 'public', 'path' => 'x.webp', 'size' => 1, 'position' => 0,
        ]);

        $this->actingAs($this->agent)->post(route('properties.images.store', $property), [
            'photos' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('photos.0');

        $this->actingAs($this->owner)->delete(route('properties.images.destroy', [$property, $image]))->assertNotFound();
    }

    public function test_matching_customers_and_listings_both_ways(): void
    {
        $flat = $this->listing([
            'listing_type' => ListingType::Sell, 'property_type' => PropertyType::Flat, 'property_category' => PropertyCategory::Residential,
            'bedrooms' => 3, 'price' => 1_45_00_000_00, 'locality' => 'Powai', 'city' => 'Mumbai',
        ]);
        $this->listing(['listing_type' => ListingType::Rent, 'property_type' => PropertyType::Flat, 'bedrooms' => 3, 'price' => 60_000_00, 'locality' => 'Powai']);

        $buyer = Customer::factory()->forCompany($this->company)->create(['type' => CustomerType::Buyer, 'assigned_to' => $this->agent->id]);
        $fits = $this->requirement($buyer, [
            'intent' => RequirementIntent::Buy, 'property_type' => PropertyType::Flat, 'bedrooms' => 3,
            'budget_to' => 1_40_00_000_00, 'locations' => 'Andheri West, Powai',
        ]);

        $tooCheap = Customer::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $this->requirement($tooCheap, ['intent' => RequirementIntent::Buy, 'budget_to' => 80_00_000_00]);

        $elsewhere = Customer::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $this->requirement($elsewhere, ['intent' => RequirementIntent::Buy, 'locations' => 'Baner']);

        $hidden = Customer::factory()->forCompany($this->company)->create(['assigned_to' => $this->owner->id]);
        $this->requirement($hidden, ['intent' => RequirementIntent::Buy]);

        $this->actingAs($this->agent);
        $matcher = app(PropertyMatcher::class);

        $customers = $matcher->forProperty($flat, $this->agent);
        $this->assertSame([$buyer->id], $customers->map(fn ($m) => $m['customer']->id)->all());
        $this->assertContains('Slightly above budget', $customers[0]['reasons']);

        $listings = $matcher->forRequirement($fits);
        $this->assertSame([$flat->id], $listings->map(fn ($m) => $m['property']->id)->all());

        $this->get(route('customers.show', $buyer))
            ->assertInertia(fn (Assert $page) => $page->has("matches.{$fits->id}", 1));

        $this->get(route('properties.show', $flat))
            ->assertInertia(fn (Assert $page) => $page->has('matches', 1)->where('matches.0.customer.id', $buyer->id));
    }

    public function test_sold_listings_are_not_offered(): void
    {
        $sold = $this->listing(['status' => PropertyStatus::Sold, 'bedrooms' => 2]);
        $buyer = Customer::factory()->forCompany($this->company)->create();
        $requirement = $this->requirement($buyer, ['intent' => RequirementIntent::Buy, 'bedrooms' => 2]);

        $this->assertCount(0, app(PropertyMatcher::class)->forRequirement($requirement));
        $this->assertCount(0, app(PropertyMatcher::class)->forProperty($sold, $this->owner));
    }

    public function test_leads_can_point_to_a_listing(): void
    {
        $property = $this->listing(['name' => 'Villa, Palm Grove', 'locality' => 'Lonavala', 'property_category' => PropertyCategory::Luxury]);
        $theirs = Property::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Rohan Mehta', 'mobile' => '9820041123', 'source' => 'website', 'property_id' => (string) $theirs->id,
        ])->assertSessionHasErrors('property_id');

        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Rohan Mehta', 'mobile' => '9820041123', 'source' => 'website', 'property_id' => (string) $property->id,
        ])->assertSessionHasNoErrors();

        $lead = Lead::firstOrFail();
        $this->assertSame($property->id, $lead->property_id);
        $this->assertSame('Villa, Palm Grove', $lead->interested_property);
        $this->assertSame('Lonavala', $lead->preferred_location);

        $this->get(route('properties.show', $property))
            ->assertInertia(fn (Assert $page) => $page->has('leads', 1));
    }

    public function test_bulk_actions_stay_inside_the_company(): void
    {
        $ours = $this->listing();
        $theirs = Property::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)->post(route('properties.bulk'), [
            'ids' => [$ours->id, $theirs->id], 'action' => 'status', 'status' => 'withdrawn',
        ])->assertSessionHasNoErrors();

        $this->assertSame(PropertyStatus::Withdrawn, $ours->fresh()->status);
        $this->assertSame(PropertyStatus::Available, Property::withoutGlobalScopes()->find($theirs->id)->status);
        $this->actingAs($this->agent)->post(route('properties.bulk'), ['ids' => [$ours->id], 'action' => 'delete'])->assertForbidden();
    }

    public function test_filters_by_listing_type_bhk_and_price(): void
    {
        $this->listing(['listing_type' => ListingType::Sell, 'bedrooms' => 2, 'price' => 90_00_000_00]);
        $match = $this->listing(['listing_type' => ListingType::Sell, 'bedrooms' => 3, 'price' => 1_40_00_000_00]);
        $this->listing(['listing_type' => ListingType::Rent, 'bedrooms' => 3, 'price' => 60_000_00]);

        $this->actingAs($this->owner)->get(route('properties.index', ['listing' => 'sell', 'bhk' => 3, 'max_price' => '1,50,00,000']))
            ->assertInertia(fn (Assert $page) => $page->has('properties.data', 1)->where('properties.data.0.id', $match->id));
    }

    public function test_export_and_import(): void
    {
        $this->listing(['name' => 'Exported Listing']);
        $seller = Customer::factory()->forCompany($this->company)->create(['mobile' => '+919930022871', 'type' => CustomerType::Seller]);

        $csv = $this->actingAs($this->owner)->get(route('properties.csv.download'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Exported Listing', $csv);

        $file = UploadedFile::fake()->createWithContent('listings.csv', implode("\n", [
            'name,listing_type,property_type,price,area,area_unit,bedrooms,locality,city,owner_mobile',
            'Baner 2 BHK,For sale,Flat / apartment,"95,00,000",920,sq ft,2,Baner,Pune,9930022871',
            'Hinjewadi office,Lease,Office space,180000,2200,sq ft,,Hinjewadi,Pune,',
            'Exported Listing,For sale,Flat / apartment,100,,,,'.Property::where('name', 'Exported Listing')->value('locality').',,',
            'No price,For sale,Villa,,,,,Lonavala,,',
        ]));

        $this->actingAs($this->owner)->post(route('properties.csv.upload'), ['file' => $file])->assertRedirect(route('properties.index'));

        $this->assertSame(3, Property::count());
        $baner = Property::where('name', 'Baner 2 BHK')->firstOrFail();
        $this->assertSame($seller->id, $baner->owner_customer_id);
        $this->assertSame(95_00_000 * 100, $baner->price);
        $this->assertSame(PropertyCategory::Residential, $baner->property_category);
        $this->assertSame(PropertyCategory::Commercial, Property::where('name', 'Hinjewadi office')->firstOrFail()->property_category);
    }
}
