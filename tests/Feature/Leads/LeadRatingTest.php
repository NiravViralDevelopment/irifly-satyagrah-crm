<?php

namespace Tests\Feature\Leads;

use App\Actions\Leads\RateLead;
use App\Enums\ActivityType;
use App\Enums\FollowUpStatus;
use App\Enums\LeadRating;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeadRatingTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    private function lead(array $attributes = []): Lead
    {
        return Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id, 'status' => LeadStatus::Interested, ...$attributes]);
    }

    private function visit(Lead|Customer $subject): SiteVisit
    {
        $visit = new SiteVisit(['scheduled_at' => now()->subHour(), 'status' => SiteVisitStatus::Scheduled]);
        $visit->forceFill([
            'company_id' => $this->company->id,
            'lead_id' => $subject instanceof Lead ? $subject->id : null,
            'customer_id' => $subject instanceof Customer ? $subject->id : null,
            'assigned_to' => $this->agent->id,
            'created_by' => $this->owner->id,
        ])->save();

        return $visit;
    }

    public function test_a_lead_is_rated_by_hand_and_the_change_is_on_the_timeline(): void
    {
        $lead = $this->lead();

        $this->actingAs($this->agent)->patch(route('leads.rating', $lead), ['rating' => 'hot'])->assertSessionHasNoErrors();

        $lead->refresh();
        $this->assertSame(LeadRating::Hot, $lead->rating);
        $this->assertSame('manual', $lead->rating_source);
        $this->assertTrue($lead->activities()->where('type', ActivityType::RatingChanged)->exists());

        $this->actingAs($this->agent)->patch(route('leads.rating', $lead), ['rating' => null]);
        $this->assertNull($lead->refresh()->rating);
    }

    public function test_agents_cannot_rate_other_peoples_leads(): void
    {
        $other = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $lead = $this->lead(['assigned_to' => $other->id]);

        $this->actingAs($this->agent)->patch(route('leads.rating', $lead), ['rating' => 'hot'])->assertForbidden();
    }

    public function test_the_list_filters_by_rating(): void
    {
        $this->lead(['rating' => LeadRating::Hot]);
        $this->lead(['rating' => LeadRating::Cold]);
        $this->lead();

        $this->actingAs($this->owner)->get(route('leads.index', ['rating' => 'hot']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 1)->where('leads.data.0.rating.value', 'hot'));
        $this->actingAs($this->owner)->get(route('leads.index', ['rating' => 'none']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 1)->where('leads.data.0.rating', null));
    }

    public function test_a_visit_rates_the_lead_and_plans_the_next_call(): void
    {
        $lead = $this->lead();
        $visit = $this->visit($lead);

        $this->actingAs($this->agent)->post(route('sitevisits.complete', $visit), ['interest' => 'hot', 'feedback' => 'Loved it'])
            ->assertSessionHasNoErrors();

        $lead->refresh();
        $this->assertSame(LeadRating::Hot, $lead->rating);
        $this->assertSame('visit', $lead->rating_source);

        $visit->refresh();
        $followUp = FollowUp::query()->findOrFail($visit->follow_up_id);
        $this->assertSame($lead->id, $followUp->lead_id);
        $this->assertSame($this->agent->id, $followUp->assigned_to);
        $this->assertSame(FollowUpStatus::Pending, $followUp->status);
        $this->assertSame(now('Asia/Kolkata')->addDay()->toDateString().' 11:00', $followUp->due_at->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $this->assertNotNull($visit->feedback_token);
    }

    public function test_no_call_is_planned_when_one_already_is_or_they_said_no(): void
    {
        $lead = $this->lead();
        $this->actingAs($this->agent)->patch(route('leads.followup', $lead), ['action' => 'schedule', 'next_follow_up_at' => now('Asia/Kolkata')->addDays(2)->format('Y-m-d\TH:i')]);
        $planned = FollowUp::query()->where('lead_id', $lead->id)->count();
        $this->assertSame(1, $planned);

        $this->actingAs($this->agent)->post(route('sitevisits.complete', $this->visit($lead)), ['interest' => 'warm']);
        $this->assertSame($planned, FollowUp::query()->where('lead_id', $lead->id)->count(), 'The planned call stays the only one.');

        $other = $this->lead();
        $this->actingAs($this->agent)->post(route('sitevisits.complete', $this->visit($other)), ['interest' => 'not_interested']);
        $this->assertSame(0, FollowUp::query()->where('lead_id', $other->id)->count());
        $this->assertSame(LeadRating::Cold, $other->refresh()->rating);

        $third = $this->lead();
        $this->actingAs($this->agent)->post(route('sitevisits.complete', $this->visit($third)), ['interest' => 'warm', 'plan_follow_up' => '0']);
        $this->assertSame(0, FollowUp::query()->where('lead_id', $third->id)->count());
    }

    public function test_the_visitor_rates_the_visit_from_the_link_once(): void
    {
        $lead = $this->lead(['name' => 'Aditya Joshi']);
        $visit = $this->visit($lead);
        $this->actingAs($this->agent)->post(route('sitevisits.complete', $visit), ['interest' => 'warm']);
        $token = (string) $visit->refresh()->feedback_token;

        $this->actingAs($this->agent)->get(route('leads.show', $lead))
            ->assertInertia(fn (Assert $page) => $page->where('siteVisits.items.0.feedbackUrl', route('visit-feedback.show', $token)));

        auth()->logout();
        $this->get(route('visit-feedback.show', $token))
            ->assertInertia(fn (Assert $page) => $page->component('public/visit-feedback')->where('visit.name', 'Aditya Joshi')->where('answered', false));

        $this->post(route('visit-feedback.store', $token), ['rating' => 2, 'comments' => 'Too far from the station'])->assertRedirect();
        $this->post(route('visit-feedback.store', $token), ['rating' => 5]);

        $visit->refresh();
        $this->assertSame(2, $visit->customer_rating);
        $this->assertSame('Too far from the station', $visit->customer_feedback);
        $this->assertTrue($lead->activities()->where('type', ActivityType::VisitFeedback)->exists());
        $this->assertSame(LeadRating::Cold, $lead->refresh()->rating, 'Low marks cool the lead.');
        $this->assertSame('feedback', $lead->rating_source);

        $this->get(route('visit-feedback.show', $token))->assertInertia(fn (Assert $page) => $page->where('answered', true));
    }

    public function test_feedback_links_expire_and_unknown_ones_are_not_found(): void
    {
        $visit = $this->visit($this->lead());
        $this->actingAs($this->agent)->post(route('sitevisits.complete', $visit), ['interest' => 'warm']);
        $token = (string) $visit->refresh()->feedback_token;
        auth()->logout();

        $this->get(route('visit-feedback.show', str_repeat('a', 40)))->assertNotFound();

        $this->travel(31)->days();
        $this->get(route('visit-feedback.show', $token))->assertNotFound();
    }

    public function test_a_hot_lead_left_alone_for_three_weeks_is_suggested_warm(): void
    {
        $lead = $this->lead();
        app(RateLead::class)->handle($lead, LeadRating::Hot, $this->agent);
        $this->assertNull(RateLead::suggestion($lead->refresh()));

        $this->travel(22)->days();
        $this->assertSame(LeadRating::Warm, RateLead::suggestion($lead->refresh()));

        $this->actingAs($this->agent)->get(route('leads.show', $lead))
            ->assertInertia(fn (Assert $page) => $page->where('lead.ratingSuggestion.value', 'warm'));
    }

    public function test_a_customer_visit_plans_a_call_too(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $visit = $this->visit($customer);

        $this->actingAs($this->agent)->post(route('sitevisits.complete', $visit), ['interest' => 'cold'])->assertSessionHasNoErrors();

        $followUp = FollowUp::query()->findOrFail($visit->refresh()->follow_up_id);
        $this->assertSame($customer->id, $followUp->customer_id);
        $this->assertSame(now('Asia/Kolkata')->addDays(7)->toDateString(), $followUp->due_at->setTimezone('Asia/Kolkata')->toDateString());
    }
}
