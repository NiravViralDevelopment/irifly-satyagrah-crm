<?php

namespace Tests\Feature\Ads;

use App\Enums\ActivityType;
use App\Enums\AdPlatform;
use App\Enums\LeadSource;
use App\Enums\UserRole;
use App\Models\AdConnection;
use App\Models\AdLead;
use App\Models\Campaign;
use App\Models\CampaignSpend;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Ad leads: the Google Ads lead form webhook, sample leads and spend for demo
 * groups, daily spend on campaigns, and the settings page.
 */
class AdLeadsTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
    }

    private function google(array $overrides = []): AdConnection
    {
        $c = AdConnection::forCompany($this->company->id, AdPlatform::GoogleAds);
        $c->forceFill(['enabled' => true, 'webhook_key' => str_repeat('k', 40), ...$overrides])->save();

        return $c;
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'lead_id' => 'lead-abc-1',
            'api_version' => '1.0',
            'form_id' => 40000000001,
            'campaign_id' => 21034567890,
            'google_key' => str_repeat('k', 40),
            'is_test' => false,
            'user_column_data' => [
                ['column_name' => 'Full Name', 'string_value' => 'Hiren Patel', 'column_id' => 'FULL_NAME'],
                ['column_name' => 'User Phone', 'string_value' => '+91 98250 12345', 'column_id' => 'PHONE_NUMBER'],
                ['column_name' => 'User Email', 'string_value' => 'Hiren@Example.com', 'column_id' => 'EMAIL'],
                ['column_name' => 'City', 'string_value' => 'Ahmedabad', 'column_id' => 'CITY'],
                ['column_name' => 'Your budget', 'string_value' => '60 to 90 lakh'],
            ],
            ...$overrides,
        ];
    }

    public function test_a_google_ads_lead_becomes_a_lead_on_its_campaign(): void
    {
        $this->google();
        $campaign = Campaign::factory()->forCompany($this->company)->create([
            'name' => 'New homes search', 'source' => LeadSource::GoogleAds, 'ad_platform' => AdPlatform::GoogleAds, 'ad_campaign_id' => '21034567890',
        ]);

        $this->postJson(route('ads.webhooks.google'), $this->payload())->assertOk();

        $lead = Lead::query()->withoutGlobalScopes()->where('company_id', $this->company->id)->sole();
        $this->assertSame('Hiren Patel', $lead->name);
        $this->assertSame('+919825012345', $lead->mobile);
        $this->assertSame('hiren@example.com', $lead->email);
        $this->assertSame('Ahmedabad', $lead->preferred_location);
        $this->assertSame($campaign->id, $lead->campaign_id);
        $this->assertSame(LeadSource::GoogleAds, $lead->source);

        $activity = $lead->activities()->where('type', ActivityType::AdLead->value)->sole();
        $this->assertSame('Your budget: 60 to 90 lakh', $activity->body);
        $this->assertSame('New homes search', $activity->meta['campaign']);

        $entry = AdLead::query()->withoutGlobalScopes()->sole();
        $this->assertSame(AdLead::CREATED, $entry->outcome);
        $this->assertSame($lead->id, $entry->lead_id);
        $this->assertNotNull(AdConnection::forCompany($this->company->id, AdPlatform::GoogleAds)->last_lead_at);
    }

    public function test_a_lead_sent_twice_is_recorded_once(): void
    {
        $this->google();

        $this->postJson(route('ads.webhooks.google'), $this->payload())->assertOk();
        $this->postJson(route('ads.webhooks.google'), $this->payload())->assertOk();

        $this->assertSame(1, Lead::query()->withoutGlobalScopes()->count());
        $this->assertSame(1, AdLead::query()->withoutGlobalScopes()->count());
    }

    public function test_a_number_already_in_the_crm_is_not_added_again(): void
    {
        $this->google();
        $lead = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919825012345', 'name' => 'Hiren P']);

        $this->postJson(route('ads.webhooks.google'), $this->payload())->assertOk();

        $this->assertSame(1, Lead::query()->withoutGlobalScopes()->count());
        $this->assertTrue($lead->activities()->where('type', ActivityType::AdLead->value)->exists());
        $this->assertSame(AdLead::REPEAT, AdLead::query()->withoutGlobalScopes()->sole()->outcome);
    }

    public function test_google_test_data_is_noted_without_making_a_lead(): void
    {
        $this->google();

        $this->postJson(route('ads.webhooks.google'), $this->payload(['is_test' => true]))->assertOk();

        $this->assertSame(0, Lead::query()->withoutGlobalScopes()->count());
        $this->assertNotNull(AdConnection::forCompany($this->company->id, AdPlatform::GoogleAds)->last_test_at);
    }

    public function test_a_wrong_key_or_a_switched_off_connection_is_refused(): void
    {
        $this->postJson(route('ads.webhooks.google'), $this->payload())->assertForbidden();

        $this->google(['enabled' => false]);
        $this->postJson(route('ads.webhooks.google'), $this->payload())->assertForbidden();
        $this->postJson(route('ads.webhooks.google'), $this->payload(['google_key' => str_repeat('x', 40)]))->assertForbidden();

        $this->assertSame(0, Lead::query()->withoutGlobalScopes()->count());
    }

    public function test_a_lead_without_an_indian_mobile_is_skipped(): void
    {
        $this->google();
        $payload = $this->payload();
        $payload['user_column_data'][1]['string_value'] = '+1 650 555 0123';

        $this->postJson(route('ads.webhooks.google'), $payload)->assertOk();

        $this->assertSame(0, Lead::query()->withoutGlobalScopes()->count());
        $this->assertSame(AdLead::SKIPPED, AdLead::query()->withoutGlobalScopes()->sole()->outcome);
    }

    public function test_the_owner_switches_on_google_ads_and_gets_a_key(): void
    {
        $this->actingAs($this->owner)->put(route('ad-leads.update', 'google_ads'), ['enabled' => '1'])->assertSessionHasNoErrors();

        $c = AdConnection::forCompany($this->company->id, AdPlatform::GoogleAds);
        $this->assertTrue($c->enabled);
        $this->assertSame(40, strlen((string) $c->webhook_key));

        $old = $c->webhook_key;
        $this->actingAs($this->owner)->post(route('ad-leads.key'))->assertRedirect();
        $this->assertNotSame($old, $c->fresh()?->webhook_key);

        $this->actingAs($this->owner)->get(route('ad-leads.edit'))
            ->assertInertia(fn (Assert $page) => $page->component('settings/ad-leads')
                ->where('platforms.0.value', 'google_ads')
                ->where('platforms.0.enabled', true)
                ->where('platforms.0.webhookUrl', route('ads.webhooks.google')));
    }

    public function test_a_real_group_cannot_use_demo_leads_or_meta_yet(): void
    {
        $this->actingAs($this->owner)->put(route('ad-leads.update', 'meta'), ['enabled' => '1'])->assertSessionHasErrors('enabled');
        $this->actingAs($this->owner)->put(route('ad-leads.update', 'google_ads'), ['enabled' => '1', 'demo' => '1'])->assertSessionHasErrors('demo');

        $agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $this->actingAs($agent)->get(route('ad-leads.edit'))->assertForbidden();
    }

    public function test_a_demo_group_gets_sample_leads_and_spend(): void
    {
        $this->company->forceFill(['is_demo' => true])->save();
        $campaign = Campaign::factory()->forCompany($this->company)->create([
            'source' => LeadSource::Instagram, 'ad_platform' => AdPlatform::Meta, 'ad_campaign_id' => '1202', 'spend' => 5000_00,
        ]);

        $this->actingAs($this->owner)->put(route('ad-leads.update', 'meta'), ['enabled' => '1', 'demo' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post(route('ad-leads.demo-lead', 'meta'))->assertRedirect();

        $lead = Lead::query()->withoutGlobalScopes()->where('company_id', $this->company->id)->sole();
        $this->assertSame($campaign->id, $lead->campaign_id);
        $this->assertSame(LeadSource::Instagram, $lead->source);
        $this->assertTrue((bool) $lead->activities()->where('type', ActivityType::AdLead->value)->sole()->meta['demo']);

        $this->artisan('irifly:ads-demo', ['--chance' => 100])->assertSuccessful();
        $this->assertSame(2, AdLead::query()->withoutGlobalScopes()->where('is_demo', true)->count());

        $this->artisan('irifly:ads-demo', ['--spend' => true])->assertSuccessful();
        $campaign->refresh();
        $this->assertNotNull($campaign->spend_synced_at);
        // The ₹5,000 typed in before syncing is kept as a manual row.
        $this->assertSame(5000_00, (int) CampaignSpend::query()->withoutGlobalScopes()->where('source', 'manual')->sum('amount'));
        $this->assertSame((int) CampaignSpend::query()->withoutGlobalScopes()->sum('amount'), $campaign->spend);
        $this->assertGreaterThan(5000_00, $campaign->spend);

        // The same night again replaces the day instead of adding to it.
        $this->artisan('irifly:ads-demo', ['--spend' => true])->assertSuccessful();
        $this->assertSame(2, CampaignSpend::query()->withoutGlobalScopes()->count());
    }

    public function test_demo_runs_leave_real_groups_alone(): void
    {
        AdConnection::forCompany($this->company->id, AdPlatform::Meta)->forceFill(['enabled' => true, 'demo' => true])->save();
        Campaign::factory()->forCompany($this->company)->create(['ad_platform' => AdPlatform::Meta, 'ad_campaign_id' => '1']);

        $this->artisan('irifly:ads-demo', ['--chance' => 100])->assertSuccessful();
        $this->artisan('irifly:ads-demo', ['--spend' => true])->assertSuccessful();

        $this->assertSame(0, AdLead::query()->withoutGlobalScopes()->count());
        $this->assertSame(0, CampaignSpend::query()->withoutGlobalScopes()->count());
    }

    public function test_a_campaign_links_to_its_ad_platform_and_synced_spend_is_not_typed_over(): void
    {
        $this->actingAs($this->owner)->post(route('campaigns.store'), [
            'name' => 'Search', 'source' => 'google_ads', 'spend' => '1000', 'ad_platform' => 'google_ads',
        ])->assertSessionHasErrors('ad_campaign_id');

        $this->actingAs($this->owner)->post(route('campaigns.store'), [
            'name' => 'Search', 'source' => 'google_ads', 'spend' => '1000', 'ad_platform' => 'google_ads', 'ad_campaign_id' => '210 345',
        ])->assertSessionHasNoErrors();

        $campaign = Campaign::query()->withoutGlobalScopes()->sole();
        $this->assertSame(AdPlatform::GoogleAds, $campaign->ad_platform);
        $this->assertSame('210345', $campaign->ad_campaign_id);

        $campaign->forceFill(['spend' => 7777_00, 'spend_synced_at' => now()])->save();
        $this->actingAs($this->owner)->put(route('campaigns.update', $campaign), [
            'name' => 'Search', 'source' => 'google_ads', 'spend' => '1', 'ad_platform' => 'google_ads', 'ad_campaign_id' => '210345',
        ])->assertSessionHasNoErrors();
        $this->assertSame(7777_00, $campaign->fresh()?->spend);

        $this->actingAs($this->owner)->get(route('campaigns.index'))
            ->assertInertia(fn (Assert $page) => $page->where('campaigns.0.adPlatform.value', 'google_ads')->where('campaigns.0.spendSynced', true));
    }
}
