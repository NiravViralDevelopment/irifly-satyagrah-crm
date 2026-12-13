<?php

namespace Tests\Feature\Reports;

use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\Lead;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarketingReportTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
    }

    public function test_lead_quality_is_counted_by_source_for_the_period(): void
    {
        $hot = Lead::factory()->forCompany($this->company)->create(['source' => LeadSource::Facebook, 'rating' => LeadRating::Hot]);
        Lead::factory()->forCompany($this->company)->create(['source' => LeadSource::Facebook, 'rating' => LeadRating::Cold]);
        Lead::factory()->forCompany($this->company)->create(['source' => LeadSource::Facebook]);
        Lead::factory()->forCompany($this->company)->create(['source' => LeadSource::Referral, 'rating' => LeadRating::Warm]);
        Lead::factory()->forCompany($this->company)->create(['source' => LeadSource::Referral, 'created_at' => now()->subYears(2)]);

        $visit = new SiteVisit(['scheduled_at' => now()->subHour(), 'status' => SiteVisitStatus::Done]);
        $visit->forceFill(['company_id' => $this->company->id, 'lead_id' => $hot->id, 'assigned_to' => $this->owner->id])->save();

        $this->actingAs($this->owner)->get(route('reports.index', ['report' => 'marketing', 'range' => 'this_month']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report', 'marketing')
                ->where('data.summary.leads', 4)
                ->where('data.summary.rated', 3)
                ->where('data.summary.hotShare', 25)
                ->where('data.summary.visitRate', 25)
                ->has('data.sources', 2)
                ->where('data.sources.0.value', 'facebook')
                ->where('data.sources.0.leads', 3)
                ->where('data.sources.0.hot', 1)
                ->where('data.sources.0.cold', 1)
                ->where('data.sources.0.unrated', 1)
                ->where('data.sources.0.visited', 1)
                ->where('data.sources.0.hotShare', 33));
    }

    public function test_campaigns_that_ran_in_the_period_are_listed_with_their_return(): void
    {
        $running = Campaign::factory()->forCompany($this->company)->create(['spend' => 50_000_00, 'starts_on' => now()->subMonths(3)->toDateString()]);
        Campaign::factory()->forCompany($this->company)->create(['starts_on' => now()->subYears(2)->toDateString(), 'ends_on' => now()->subYear()->toDateString()]);
        Lead::factory()->forCompany($this->company)->create(['campaign_id' => $running->id]);

        $this->actingAs($this->owner)->get(route('reports.index', ['report' => 'marketing']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('data.campaigns', 1)
                ->where('data.campaigns.0.id', $running->id)
                ->where('data.campaigns.0.leads', 1)
                ->where('data.campaigns.0.costPerLead', 50_000_00)
                ->where('data.campaigns.0.roi', -100)
                ->where('data.summary.spend', 50_000_00));

        $csv = $this->actingAs($this->owner)->get(route('reports.download', 'campaigns'))->assertOk()->streamedContent();
        $this->assertStringContainsString($running->name, $csv);
        $this->assertStringContainsString('Cost per lead (Rs)', $csv);

        $this->actingAs($this->owner)->get(route('reports.download', 'lead-quality'))->assertOk();
    }

    public function test_sales_agents_do_not_get_the_marketing_report(): void
    {
        $agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();

        $this->actingAs($agent)->get(route('reports.index', ['report' => 'marketing']))
            ->assertInertia(fn (Assert $page) => $page->where('report', 'leads'));
        $this->actingAs($agent)->get(route('reports.download', 'campaigns'))->assertNotFound();
    }
}
