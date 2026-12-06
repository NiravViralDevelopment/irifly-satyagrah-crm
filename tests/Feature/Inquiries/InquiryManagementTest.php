<?php

namespace Tests\Feature\Inquiries;

use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\InquiryStatus;
use App\Enums\LeadSource;
use App\Enums\ListingType;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InquiryManagementTest extends TestCase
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

    private function validInquiry(array $overrides = []): array
    {
        return [
            'name' => 'Akash Bhargava',
            'mobile' => '+91 97110 02233',
            'email' => 'Akash@Example.com',
            'channel' => 'property_portal',
            'received_at' => now('Asia/Kolkata')->subHour()->format('Y-m-d\TH:i'),
            'message' => 'Is the 3 BHK still available?',
            'intent' => 'buy',
            'property_type' => 'flat',
            'bedrooms' => '3',
            'budget_from' => '1,20,00,000',
            'budget_to' => '1,50,00,000',
            'locations' => 'Andheri West, Powai',
            ...$overrides,
        ];
    }

    private function inquiry(array $attributes = []): Inquiry
    {
        return Inquiry::factory()->forCompany($this->company)->create($attributes);
    }

    public function test_guests_cannot_see_inquiries(): void
    {
        $this->get(route('inquiries.index'))->assertRedirect(route('login'));
    }

    public function test_an_inquiry_from_someone_new_creates_a_lead(): void
    {
        $listing = Property::factory()->forCompany($this->company)->create(['name' => '3 BHK, Skyline Heights', 'locality' => 'Andheri West']);

        $this->actingAs($this->owner)
            ->post(route('inquiries.store'), $this->validInquiry(['property_id' => (string) $listing->id, 'assigned_to' => (string) $this->agent->id]))
            ->assertSessionHasNoErrors();

        $inquiry = Inquiry::firstOrFail();
        $this->assertSame('INQ-0001', $inquiry->reference);
        $this->assertSame('+919711002233', $inquiry->mobile);
        $this->assertSame('akash@example.com', $inquiry->email);
        $this->assertSame(InquiryStatus::New, $inquiry->status);
        $this->assertSame(1_50_00_000 * 100, $inquiry->budget_to);
        $this->assertSame($this->agent->id, $inquiry->assigned_to);

        $lead = Lead::firstOrFail();
        $this->assertSame($lead->id, $inquiry->lead_id);
        $this->assertSame(LeadSource::PropertyPortal, $lead->source);
        $this->assertSame($listing->id, $lead->property_id);
        $this->assertSame('Andheri West', $lead->preferred_location);
        $this->assertSame($this->agent->id, $lead->assigned_to);
        $this->assertTrue($lead->activities()->where('type', ActivityType::InquiryReceived)->exists());
    }

    public function test_an_inquiry_from_a_known_customer_is_linked_and_creates_no_lead(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['mobile' => '+919711002233', 'assigned_to' => $this->agent->id]);

        $this->actingAs($this->owner)->post(route('inquiries.store'), $this->validInquiry())->assertSessionHasNoErrors();

        $inquiry = Inquiry::firstOrFail();
        $this->assertSame($customer->id, $inquiry->customer_id);
        $this->assertNull($inquiry->lead_id);
        $this->assertSame($this->agent->id, $inquiry->assigned_to, 'The customer\'s manager looks after it.');
        $this->assertSame(0, Lead::count());
        $this->assertTrue($customer->activities()->where('type', CustomerActivityType::InquiryReceived)->exists());
    }

    public function test_an_inquiry_from_an_existing_lead_is_linked(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919711002233']);

        $this->actingAs($this->owner)->post(route('inquiries.store'), $this->validInquiry())->assertSessionHasNoErrors();

        $this->assertSame($lead->id, Inquiry::firstOrFail()->lead_id);
        $this->assertSame(1, Lead::count());
    }

    public function test_inquiry_validation(): void
    {
        $theirs = Property::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)->post(route('inquiries.store'), $this->validInquiry([
            'name' => '',
            'mobile' => '12345',
            'channel' => 'pigeon',
            'received_at' => now('Asia/Kolkata')->addDay()->format('Y-m-d\TH:i'),
            'property_id' => (string) $theirs->id,
            'budget_to' => '10,00,000',
        ]))->assertSessionHasErrors(['name', 'mobile', 'channel', 'received_at', 'property_id', 'budget_to']);

        $this->assertSame(0, Inquiry::count());
    }

    public function test_the_mobile_cannot_change_after_recording(): void
    {
        $inquiry = $this->inquiry(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->patch(route('inquiries.update', $inquiry), [
            'name' => 'Changed', 'mobile' => '9822233344', 'channel' => 'website',
        ])->assertSessionHasErrors('mobile');

        $this->actingAs($this->agent)->patch(route('inquiries.update', $inquiry), [
            'name' => 'Changed', 'channel' => 'website',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Changed', $inquiry->fresh()->name);
    }

    public function test_agents_see_only_their_inquiries_and_their_new_ones_are_theirs(): void
    {
        $mine = $this->inquiry(['assigned_to' => $this->agent->id]);
        $other = $this->inquiry(['assigned_to' => $this->owner->id]);
        Inquiry::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->agent)->get(route('inquiries.index'))
            ->assertInertia(fn (Assert $page) => $page->component('inquiries/index')->has('inquiries.data', 1)->where('inquiries.data.0.id', $mine->id));
        $this->actingAs($this->agent)->get(route('inquiries.show', $other))->assertForbidden();

        $this->actingAs($this->agent)->post(route('inquiries.store'), $this->validInquiry(['assigned_to' => (string) $this->owner->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame($this->agent->id, Inquiry::where('mobile', '+919711002233')->firstOrFail()->assigned_to);
    }

    public function test_another_companys_inquiry_is_not_found(): void
    {
        $theirs = Inquiry::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)->get(route('inquiries.show', $theirs))->assertNotFound();
    }

    public function test_replying_records_the_first_reply_time(): void
    {
        $inquiry = $this->inquiry(['assigned_to' => $this->agent->id, 'received_at' => now()->subMinutes(40)]);

        $this->actingAs($this->agent)->post(route('inquiries.activities.store', $inquiry), ['type' => 'call', 'body' => 'Shared the brochure.'])
            ->assertSessionHasNoErrors();

        $inquiry->refresh();
        $this->assertSame(InquiryStatus::InProgress, $inquiry->status);
        $this->assertNotNull($inquiry->responded_at);
        $first = $inquiry->responded_at;

        $this->actingAs($this->agent)->patch(route('inquiries.status', $inquiry), ['status' => 'resolved', 'note' => 'Visit booked']);
        $inquiry->refresh();
        $this->assertSame(InquiryStatus::Resolved, $inquiry->status);
        $this->assertNotNull($inquiry->closed_at);
        $this->assertTrue($first->equalTo($inquiry->responded_at), 'The first reply time does not move.');

        $this->actingAs($this->agent)->patch(route('inquiries.status', $inquiry), ['status' => 'in_progress']);
        $this->assertNull($inquiry->fresh()->closed_at);
    }

    public function test_marking_new_as_invalid_is_not_a_reply(): void
    {
        $inquiry = $this->inquiry();

        $this->actingAs($this->owner)->patch(route('inquiries.status', $inquiry), ['status' => 'invalid']);

        $this->assertNull($inquiry->fresh()->responded_at);
    }

    public function test_the_list_shows_waiting_count_and_average_reply(): void
    {
        $base = now()->startOfMinute();
        $this->inquiry(['status' => InquiryStatus::New]);
        // Replies after 60 and 30 minutes: 45 minutes on average.
        $this->inquiry(['status' => InquiryStatus::InProgress, 'received_at' => $base->copy()->subHours(3), 'responded_at' => $base->copy()->subHours(2)]);
        $this->inquiry(['status' => InquiryStatus::Resolved, 'received_at' => $base->copy()->subHours(5), 'responded_at' => $base->copy()->subHours(4)->subMinutes(30)]);

        $this->actingAs($this->owner)->get(route('inquiries.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.waiting', 1)
                ->where('summary.averageReplySeconds', 2700)
                ->where('counts.new', 1));

        $this->actingAs($this->owner)->get(route('inquiries.index', ['status' => 'open']))
            ->assertInertia(fn (Assert $page) => $page->has('inquiries.data', 2));
    }

    public function test_saving_an_inquiry_as_a_customer_requirement(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['mobile' => '+919711002233']);
        $this->actingAs($this->owner)->post(route('inquiries.store'), $this->validInquiry())->assertSessionHasNoErrors();
        $inquiry = Inquiry::firstOrFail();

        $this->actingAs($this->owner)->post(route('inquiries.requirement', $inquiry))->assertSessionHasNoErrors();

        $requirement = $customer->requirements()->firstOrFail();
        $this->assertSame(RequirementIntent::Buy, $requirement->intent);
        $this->assertSame(3, $requirement->bedrooms);
        $this->assertSame('Andheri West, Powai', $requirement->locations);
    }

    public function test_the_inquiry_page_suggests_listings(): void
    {
        Property::factory()->forCompany($this->company)->create([
            'listing_type' => ListingType::Sell, 'property_type' => PropertyType::Flat, 'bedrooms' => 3,
            'price' => 1_40_00_000_00, 'locality' => 'Powai',
        ]);
        Property::factory()->forCompany($this->company)->create([
            'listing_type' => ListingType::Sell, 'property_type' => PropertyType::Flat, 'bedrooms' => 2,
            'price' => 90_00_000_00, 'locality' => 'Powai',
        ]);

        $this->actingAs($this->owner)->post(route('inquiries.store'), $this->validInquiry())->assertSessionHasNoErrors();

        $this->get(route('inquiries.show', Inquiry::firstOrFail()))
            ->assertInertia(fn (Assert $page) => $page->component('inquiries/show')->has('matches', 1));
    }

    public function test_lead_customer_and_listing_pages_show_their_inquiries(): void
    {
        $listing = Property::factory()->forCompany($this->company)->create();
        $this->actingAs($this->owner)->post(route('inquiries.store'), $this->validInquiry(['property_id' => (string) $listing->id]));
        $lead = Lead::firstOrFail();

        $this->get(route('leads.show', $lead))->assertInertia(fn (Assert $page) => $page->has('inquiries', 1));
        $this->get(route('properties.show', $listing))->assertInertia(fn (Assert $page) => $page->has('inquiries', 1));
    }

    public function test_bulk_actions_stay_inside_the_company(): void
    {
        $ours = $this->inquiry();
        $theirs = Inquiry::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)->post(route('inquiries.bulk'), [
            'ids' => [$ours->id, $theirs->id], 'action' => 'status', 'status' => 'resolved',
        ])->assertSessionHasNoErrors();

        $this->assertSame(InquiryStatus::Resolved, $ours->fresh()->status);
        $this->assertSame(InquiryStatus::New, Inquiry::withoutGlobalScopes()->find($theirs->id)->status);
        $this->actingAs($this->agent)->post(route('inquiries.bulk'), ['ids' => [$ours->id], 'action' => 'delete'])->assertForbidden();
    }

    public function test_export_and_import(): void
    {
        $this->inquiry(['name' => 'Exported Person']);
        Property::factory()->forCompany($this->company)->create(['reference' => 'P-0002']);
        $customer = Customer::factory()->forCompany($this->company)->create(['mobile' => '+919722113344']);

        $csv = $this->actingAs($this->owner)->get(route('inquiries.csv.download'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Exported Person', $csv);

        $file = UploadedFile::fake()->createWithContent('inquiries.csv', implode("\n", [
            'name,mobile,channel,received_at,message,listing_reference,intent,bedrooms,budget_to,locations',
            'Akash Bhargava,9711002233,99acres,05/12/2026 10:15,Still available?,P-0002,Buy,3 BHK,15000000,Andheri West',
            'Nupur Saxena,9722113344,Website,05/12/2026 11:00,2 BHK on rent,,Rent,2,65000,Powai',
            'Akash Bhargava,9711002233,99acres,05/12/2026 10:15,Still available?,P-0002,Buy,3 BHK,15000000,Andheri West',
            'No Mobile,,Website,,,,,,,',
        ]));

        $this->actingAs($this->owner)->post(route('inquiries.csv.upload'), ['file' => $file])->assertRedirect(route('inquiries.index'));

        $this->assertSame(3, Inquiry::count());
        $akash = Inquiry::where('mobile', '+919711002233')->firstOrFail();
        $this->assertSame(LeadSource::PropertyPortal, $akash->channel, 'Unknown channels count as property portal.');
        $this->assertSame(3, $akash->bedrooms);
        $this->assertNotNull($akash->property_id);
        $this->assertNotNull($akash->lead_id);
        $this->assertSame($customer->id, Inquiry::where('mobile', '+919722113344')->firstOrFail()->customer_id);
    }
}
