<?php

namespace Tests\Feature\Telephony;

use App\Enums\ActivityType;
use App\Enums\LeadSource;
use App\Enums\UserRole;
use App\Http\Presenters\CallPresenter;
use App\Models\Call;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadAssignmentSetting;
use App\Models\TelephonySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Call tracking numbers (a campaign's own ExoPhone tags its callers) and
 * routing incoming calls to the caller's own salesperson.
 */
class CallTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    private TelephonySetting $settings;

    private Campaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create(['phone' => '+919800000001']);
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create(['phone' => '+919800000002']);

        $this->settings = new TelephonySetting([
            'enabled' => true,
            'account_sid' => 'irifly1',
            'api_key' => 'key-123',
            'api_token' => 'token-456',
            'caller_id' => '+918047182345',
        ]);
        $this->settings->forceFill(['company_id' => $this->company->id])->save();

        $this->campaign = Campaign::factory()->forCompany($this->company)->create([
            'name' => 'Diwali Facebook',
            'source' => LeadSource::Facebook,
            'phone_number' => '+918047190001',
        ]);
    }

    /** @param  array<string, string>  $query */
    private function incoming(array $query): void
    {
        $this->get(route('telephony.webhooks.incoming', ['token' => $this->settings->webhook_token, ...$query]))->assertOk();
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    private function route(array $query): array
    {
        return $this->get(route('telephony.webhooks.route', ['token' => $this->settings->webhook_token, ...$query]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->json();
    }

    public function test_a_call_to_a_campaign_number_tags_the_new_lead_with_the_campaign(): void
    {
        $this->incoming(['CallSid' => 'sid-1', 'CallFrom' => '09876543210', 'CallTo' => '08047190001']);

        $lead = Lead::query()->withoutGlobalScopes()->where('mobile', '+919876543210')->firstOrFail();
        $this->assertSame($this->campaign->id, $lead->campaign_id);
        $this->assertSame(LeadSource::Facebook, $lead->source);
        $this->assertStringContainsString('Diwali Facebook number', (string) $lead->notes);

        $call = Call::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame($this->campaign->id, $call->campaign_id);
        $this->assertSame('+918047190001', $call->line_number);

        // The call ends: the timeline says where it came from.
        $this->incoming(['CallSid' => 'sid-1', 'CallFrom' => '09876543210', 'CallTo' => '08047190001', 'DialCallStatus' => 'completed', 'DialCallDuration' => '30', 'DialWhomNumber' => '09800000002']);

        $activity = $lead->activities()->where('type', ActivityType::Call->value)->firstOrFail();
        $this->assertSame('Incoming call, 30 s, via Diwali Facebook', CallPresenter::timelineTitle($activity->meta ?? []));
    }

    public function test_a_call_to_the_main_number_is_a_plain_phone_call_lead(): void
    {
        $this->incoming(['CallSid' => 'sid-2', 'CallFrom' => '09876543211', 'CallTo' => '08047182345']);

        $lead = Lead::query()->withoutGlobalScopes()->where('mobile', '+919876543211')->firstOrFail();
        $this->assertNull($lead->campaign_id);
        $this->assertSame(LeadSource::PhoneCall, $lead->source);
        $this->assertNull(Call::query()->withoutGlobalScopes()->firstOrFail()->campaign_id);
    }

    public function test_an_existing_lead_gets_the_campaign_only_when_it_has_none(): void
    {
        $plain = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919876500001', 'campaign_id' => null]);
        $other = Campaign::factory()->forCompany($this->company)->create();
        $tagged = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919876500002', 'campaign_id' => $other->id]);

        $this->incoming(['CallSid' => 'sid-3', 'CallFrom' => '09876500001', 'CallTo' => '08047190001']);
        $this->incoming(['CallSid' => 'sid-4', 'CallFrom' => '09876500002', 'CallTo' => '08047190001']);

        $this->assertSame($this->campaign->id, $plain->refresh()->campaign_id);
        $this->assertSame($other->id, $tagged->refresh()->campaign_id, 'The campaign that first brought them stays.');
    }

    public function test_a_switched_off_campaign_number_tags_nothing(): void
    {
        $this->campaign->update(['is_active' => false]);

        $this->incoming(['CallSid' => 'sid-5', 'CallFrom' => '09876543212', 'CallTo' => '08047190001']);

        $this->assertNull(Call::query()->withoutGlobalScopes()->firstOrFail()->campaign_id);
    }

    public function test_routing_rings_the_callers_own_salesperson_first_and_names_the_campaign(): void
    {
        Lead::factory()->forCompany($this->company)->create(['mobile' => '+919876500003', 'assigned_to' => $this->agent->id]);

        $body = $this->route(['CallSid' => 'sid-6', 'CallFrom' => '09876500003', 'CallTo' => '08047190001']);

        $this->assertSame(['+919800000002', '+919800000001'], $body['destination']['numbers']);
        $this->assertTrue($body['record']);
        $this->assertSame(['playback_to' => 'callee', 'type' => 'text', 'value' => 'Call from the Diwali Facebook campaign.'], $body['start_call_playback']);
    }

    public function test_routing_uses_the_call_already_matched_by_the_incoming_webhook(): void
    {
        LeadAssignmentSetting::forCompany($this->company->id)->fill(['enabled' => true, 'user_ids' => [$this->agent->id]])->save();

        // The first Passthru makes the unknown caller a lead, and the rotation hands it to the agent.
        $this->incoming(['CallSid' => 'sid-7', 'CallFrom' => '09876543213', 'CallTo' => '08047182345']);
        $this->assertSame($this->agent->id, Lead::query()->withoutGlobalScopes()->where('mobile', '+919876543213')->value('assigned_to'));

        $body = $this->route(['CallSid' => 'sid-7', 'CallFrom' => '09876543213', 'CallTo' => '08047182345']);

        $this->assertSame('+919800000002', $body['destination']['numbers'][0]);
        $this->assertArrayNotHasKey('start_call_playback', $body, 'A new caller has no name or campaign to announce.');
    }

    public function test_routing_skips_people_without_a_phone_and_rings_at_most_three(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['mobile' => '+919876500004', 'assigned_to' => $this->agent->id, 'name' => 'Meera Shah']);
        $this->agent->forceFill(['phone' => null])->save();
        foreach (range(3, 6) as $n) {
            User::factory()->inCompany($this->company, UserRole::Manager)->create(['phone' => "+91980000000{$n}"]);
        }

        $body = $this->route(['CallSid' => 'sid-8', 'CallFrom' => '09876500004', 'CallTo' => '08047182345']);

        $this->assertCount(3, $body['destination']['numbers']);
        $this->assertNotContains(null, $body['destination']['numbers']);
        $this->assertSame('Call from your customer Meera Shah.', $body['start_call_playback']['value'] ?? null);
        $this->assertNotNull($customer);
    }

    public function test_an_answered_call_counts_as_contact_and_an_unanswered_one_does_not(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919876500009', 'last_contacted_at' => null]);

        $this->incoming(['CallSid' => 'sid-11', 'CallFrom' => '09876500009', 'DialCallStatus' => 'no-answer', 'DialCallDuration' => '0']);
        $this->assertNull($lead->refresh()->last_contacted_at);

        $this->incoming(['CallSid' => 'sid-12', 'CallFrom' => '09876500009', 'DialCallStatus' => 'completed', 'DialCallDuration' => '45', 'EndTime' => '2026-12-13 10:01:00']);
        $this->assertNotNull($lead->refresh()->last_contacted_at);
    }

    public function test_routing_needs_the_right_token(): void
    {
        $this->get(route('telephony.webhooks.route', ['token' => str_repeat('a', 48)]))->assertNotFound();
    }

    public function test_a_campaign_number_is_saved_in_plus_91_form_and_must_be_unique(): void
    {
        $this->actingAs($this->owner)->post(route('campaigns.store'), [
            'name' => '99acres listing',
            'source' => 'property_portal',
            'phone_number' => '080 4719 0002',
        ])->assertSessionHasNoErrors();

        $this->assertSame('+918047190002', Campaign::query()->withoutGlobalScopes()->where('name', '99acres listing')->value('phone_number'));

        $this->actingAs($this->owner)->post(route('campaigns.store'), [
            'name' => 'Hoarding',
            'source' => 'other',
            'phone_number' => '08047190001',
        ])->assertSessionHasErrors(['phone_number' => 'Another campaign already uses this number. Each campaign needs its own.']);

        $this->actingAs($this->owner)->post(route('campaigns.store'), [
            'name' => 'Bad number',
            'source' => 'other',
            'phone_number' => 'call us',
        ])->assertSessionHasErrors('phone_number');
    }

    public function test_the_campaigns_page_counts_calls_to_each_number(): void
    {
        $this->incoming(['CallSid' => 'sid-9', 'CallFrom' => '09876543214', 'CallTo' => '08047190001']);
        $this->incoming(['CallSid' => 'sid-10', 'CallFrom' => '09876543215', 'CallTo' => '08047190001']);

        $this->actingAs($this->owner)->get(route('campaigns.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('telephony', true)
                ->where('campaigns.0.phoneNumber', '+918047190001')
                ->where('campaigns.0.calls', 2)
                ->where('campaigns.0.leads', 2)
                ->where('totals.calls', 2));
    }
}
