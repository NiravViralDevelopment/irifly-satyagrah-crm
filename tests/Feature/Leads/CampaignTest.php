<?php

namespace Tests\Feature\Leads;

use App\Actions\Leads\ImportLeads;
use App\Enums\ActivityType;
use App\Enums\BookingStatus;
use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create(['slug' => 'skyline-realty']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    public function test_managers_add_campaigns_and_a_code_is_made_from_the_name(): void
    {
        $this->actingAs($this->owner)->post(route('campaigns.store'), [
            'name' => 'Diwali offer - Facebook',
            'source' => 'facebook',
            'spend' => '1,50,000',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $campaign = Campaign::query()->sole();
        $this->assertSame('diwali-offer-facebook', $campaign->code);
        $this->assertSame(1_50_000_00, $campaign->spend);
        $this->assertSame(LeadSource::Facebook, $campaign->source);

        // The same name again gets its own code.
        $this->actingAs($this->owner)->post(route('campaigns.store'), ['name' => 'Diwali offer - Facebook', 'source' => 'facebook']);
        $this->assertSame('diwali-offer-facebook-2', Campaign::query()->latest('id')->first()?->code);

        $this->actingAs($this->owner)->post(route('campaigns.store'), ['name' => 'Other', 'source' => 'facebook', 'code' => 'diwali-offer-facebook'])
            ->assertSessionHasErrors('code');
    }

    public function test_sales_agents_cannot_see_or_change_campaigns(): void
    {
        $campaign = Campaign::factory()->forCompany($this->company)->create();

        $this->actingAs($this->agent)->get(route('campaigns.index'))->assertForbidden();
        $this->actingAs($this->agent)->post(route('campaigns.store'), ['name' => 'X', 'source' => 'website'])->assertForbidden();
        $this->actingAs($this->agent)->delete(route('campaigns.destroy', $campaign))->assertForbidden();

        $other = Campaign::factory()->forCompany(Company::factory()->onPlan('business')->create())->create();
        $this->actingAs($this->owner)->put(route('campaigns.update', $other), ['name' => 'Mine now', 'source' => 'website'])->assertNotFound();
    }

    public function test_a_lead_can_be_tagged_with_a_campaign_of_the_group_only(): void
    {
        $campaign = Campaign::factory()->forCompany($this->company)->create();
        $foreign = Campaign::factory()->forCompany(Company::factory()->onPlan('business')->create())->create();

        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Ravi', 'mobile' => '9811111111', 'source' => 'facebook', 'campaign_id' => $foreign->id,
        ])->assertSessionHasErrors('campaign_id');

        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Ravi', 'mobile' => '9811111111', 'source' => 'facebook', 'campaign_id' => $campaign->id,
        ])->assertSessionHasNoErrors();

        $lead = Lead::query()->sole();
        $this->assertSame($campaign->id, $lead->campaign_id);

        $this->actingAs($this->owner)->get(route('leads.index', ['campaign' => (string) $campaign->id]))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 1)->where('leads.data.0.campaign.name', $campaign->name)
                ->has('options.campaigns', 1));
        $this->actingAs($this->owner)->get(route('leads.index', ['campaign' => 'none']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 0));
    }

    public function test_the_page_counts_what_each_campaign_brought_in(): void
    {
        $campaign = Campaign::factory()->forCompany($this->company)->create(['spend' => 1_00_000_00]);
        $quiet = Campaign::factory()->forCompany($this->company)->create(['spend' => 0]);

        $hot = Lead::factory()->forCompany($this->company)->create(['campaign_id' => $campaign->id, 'rating' => LeadRating::Hot]);
        $won = Lead::factory()->forCompany($this->company)->status(LeadStatus::Converted)->create(['campaign_id' => $campaign->id]);
        Lead::factory()->forCompany($this->company)->create(['campaign_id' => $campaign->id]);
        Lead::factory()->forCompany($this->company)->create();

        $customer = Customer::factory()->forCompany($this->company)->create();
        $won->forceFill(['customer_id' => $customer->id])->save();

        $this->visit($hot, SiteVisitStatus::Done);
        $this->visit($hot, SiteVisitStatus::Cancelled);
        $this->visit($customer, SiteVisitStatus::Done);
        // Booked as a customer, after the lead was converted: still the campaign's sale.
        $this->booking($customer, 40_00_000);
        $this->booking($customer, 10_00_000, BookingStatus::Cancelled);

        $this->actingAs($this->owner)->get(route('campaigns.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('campaigns/index')
                ->has('campaigns', 2)
                ->where('campaigns.1.id', $campaign->id)
                ->where('campaigns.1.leads', 3)
                ->where('campaigns.1.hot', 1)
                ->where('campaigns.1.visits', 2)
                ->where('campaigns.1.converted', 1)
                ->where('campaigns.1.bookings', 1)
                ->where('campaigns.1.bookedValue', 40_00_000_00)
                ->where('campaigns.1.costPerLead', intdiv(1_00_000_00, 3))
                ->where('campaigns.1.costPerBooking', 1_00_000_00)
                ->where('campaigns.1.roi', 3900)
                ->where('campaigns.1.link', route('enquiry.show', 'skyline-realty').'?c='.$campaign->code)
                ->where('campaigns.0.id', $quiet->id)
                ->where('campaigns.0.roi', null)
                ->where('totals.leads', 3));
    }

    public function test_a_campaign_with_leads_is_switched_off_not_removed(): void
    {
        $campaign = Campaign::factory()->forCompany($this->company)->create();
        Lead::factory()->forCompany($this->company)->create(['campaign_id' => $campaign->id]);
        $empty = Campaign::factory()->forCompany($this->company)->create();

        $this->actingAs($this->owner)->delete(route('campaigns.destroy', $campaign));
        $this->assertModelExists($campaign);

        $this->actingAs($this->owner)->delete(route('campaigns.destroy', $empty));
        $this->assertModelMissing($empty);
    }

    public function test_a_web_enquiry_becomes_a_tagged_lead_for_the_rotation(): void
    {
        $campaign = Campaign::factory()->forCompany($this->company)->create(['code' => 'diwali-fb', 'source' => LeadSource::Facebook]);
        $this->actingAs($this->owner)->put(route('lead-assignment.update'), ['enabled' => true, 'user_ids' => [$this->agent->id]]);
        auth()->logout();

        $this->get(route('enquiry.show', ['company' => 'skyline-realty', 'c' => 'diwali-fb', 'utm_source' => 'fb', 'utm_medium' => 'cpc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/enquiry')
                ->where('campaign.name', $campaign->name)
                ->where('utm.utm_medium', 'cpc')
                ->where('sent', false));

        $this->post(route('enquiry.store', 'skyline-realty'), [
            'name' => 'Meera Iyer',
            'mobile' => '98200 41123',
            'message' => '3 BHK near the station',
            'c' => 'diwali-fb',
            'utm_source' => 'fb',
            'utm_medium' => 'cpc',
        ])->assertSessionHasNoErrors()->assertSessionHas('enquiry_sent', true);

        $lead = Lead::query()->withoutGlobalScopes()->sole();
        $this->assertSame('+919820041123', $lead->mobile);
        $this->assertSame($campaign->id, $lead->campaign_id);
        $this->assertSame(LeadSource::Facebook, $lead->source);
        $this->assertSame(['utm_source' => 'fb', 'utm_medium' => 'cpc'], $lead->utm);
        $this->assertSame($this->agent->id, $lead->assigned_to);
        $this->assertNull($lead->created_by);
        $first = $lead->activities()->where('type', ActivityType::WebEnquiry)->sole();
        $this->assertSame('3 BHK near the station', $first->body);

        // The same number again is noted on the lead, not added twice.
        $this->post(route('enquiry.store', 'skyline-realty'), ['name' => 'Meera', 'mobile' => '9820041123', 'email' => 'meera@example.in']);
        $this->assertSame(1, Lead::query()->withoutGlobalScopes()->count());
        $this->assertSame(2, $lead->activities()->where('type', ActivityType::WebEnquiry)->count());
        $this->assertSame('meera@example.in', $lead->refresh()->email);
    }

    public function test_utm_tags_alone_set_the_source_and_can_name_the_campaign(): void
    {
        $campaign = Campaign::factory()->forCompany($this->company)->create(['code' => 'launch']);

        $this->post(route('enquiry.store', 'skyline-realty'), ['name' => 'A', 'mobile' => '9811111111', 'utm_source' => '99acres']);
        $this->post(route('enquiry.store', 'skyline-realty'), ['name' => 'B', 'mobile' => '9822222222', 'utm_campaign' => 'LAUNCH']);

        $leads = Lead::query()->withoutGlobalScopes()->orderBy('id')->get();
        $this->assertSame(LeadSource::PropertyPortal, $leads[0]->source);
        $this->assertNull($leads[0]->campaign_id);
        $this->assertSame($campaign->id, $leads[1]->campaign_id);
        $this->assertNull($leads[0]->assigned_to, 'No rotation: left for a manager.');
    }

    public function test_bots_switched_off_campaigns_and_closed_groups_are_turned_away(): void
    {
        Campaign::factory()->forCompany($this->company)->create(['code' => 'old', 'is_active' => false]);

        $this->post(route('enquiry.store', 'skyline-realty'), ['name' => 'Bot', 'mobile' => '9811111111', 'website' => 'http://spam.example'])
            ->assertSessionHas('enquiry_sent', true);
        $this->assertSame(0, Lead::query()->withoutGlobalScopes()->count());

        $this->post(route('enquiry.store', 'skyline-realty'), ['name' => 'A', 'mobile' => '12345'])->assertSessionHasErrors('mobile');

        $this->post(route('enquiry.store', 'skyline-realty'), ['name' => 'A', 'mobile' => '9811111111', 'c' => 'old']);
        $this->assertNull(Lead::query()->withoutGlobalScopes()->sole()->campaign_id);

        $this->get(route('enquiry.show', 'no-such-group'))->assertNotFound();
        $this->company->forceFill(['status' => 'suspended'])->save();
        $this->get(route('enquiry.show', 'skyline-realty'))->assertNotFound();
    }

    public function test_imports_match_campaigns_by_name_or_code(): void
    {
        $campaign = Campaign::factory()->forCompany($this->company)->create(['name' => 'Weekend open house', 'code' => 'open-house', 'source' => LeadSource::WalkIn]);
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "name,mobile,source,campaign\nA,9811111111,,weekend open house\nB,9822222222,Website,open-house\nC,9833333333,,Nope\n");

        $result = app(ImportLeads::class)->handle($path, $this->owner);

        $this->assertSame(3, $result['imported']);
        $leads = Lead::query()->orderBy('id')->get();
        $this->assertSame($campaign->id, $leads[0]->campaign_id);
        $this->assertSame(LeadSource::WalkIn, $leads[0]->source);
        $this->assertSame(LeadSource::Website, $leads[1]->source);
        $this->assertSame($campaign->id, $leads[1]->campaign_id);
        $this->assertNull($leads[2]->campaign_id);
        $this->assertStringContainsString('no campaign called Nope', implode(' ', $result['errors']));
    }

    private function visit(Lead|Customer $subject, SiteVisitStatus $status): void
    {
        $visit = new SiteVisit(['scheduled_at' => now()->subHour(), 'status' => $status]);
        $visit->forceFill([
            'company_id' => $this->company->id,
            'lead_id' => $subject instanceof Lead ? $subject->id : null,
            'customer_id' => $subject instanceof Customer ? $subject->id : null,
            'assigned_to' => $this->agent->id,
            'created_by' => $this->owner->id,
        ])->save();
    }

    private function booking(Customer $customer, int $rupees, BookingStatus $status = BookingStatus::Booked): void
    {
        $booking = new Booking([
            'property_id' => Property::factory()->forCompany($this->company)->create()->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'booked_on' => now()->toDateString(),
            'agreement_value' => $rupees * 100,
            'discount' => 0,
            'other_charges' => 0,
            'net_value' => $rupees * 100,
            'assigned_to' => $this->agent->id,
            'created_by' => $this->owner->id,
        ]);
        $booking->company_id = $this->company->id;
        $booking->reference = 'BKG-'.str_pad((string) (Booking::withoutGlobalScopes()->count() + 1), 4, '0', STR_PAD_LEFT);
        $booking->save();
    }
}
