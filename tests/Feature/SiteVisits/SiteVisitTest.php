<?php

namespace Tests\Feature\SiteVisits;

use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteVisitTest extends TestCase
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

    private function local(string $modify): string
    {
        return now('Asia/Kolkata')->modify($modify)->format('Y-m-d\TH:i');
    }

    private function lead(array $attributes = []): Lead
    {
        return Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id, 'status' => LeadStatus::Interested, ...$attributes]);
    }

    private function visit(Lead $lead, array $overrides = []): SiteVisit
    {
        $visit = new SiteVisit(['scheduled_at' => now()->addDay(), 'status' => SiteVisitStatus::Scheduled]);
        $visit->forceFill([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'assigned_to' => $this->agent->id,
            'created_by' => $this->owner->id,
            ...$overrides,
        ])->save();

        return $visit;
    }

    public function test_a_visit_is_scheduled_for_a_lead_with_a_unit_and_shows_on_their_timeline(): void
    {
        $lead = $this->lead(['name' => 'Rohan Mehta']);
        $unit = Property::factory()->forCompany($this->company)->create(['name' => 'Flat 1204, Palm Grove']);

        $this->actingAs($this->owner)->post(route('sitevisits.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'scheduled_at' => $this->local('+2 days 11:00'),
            'property_id' => $unit->id,
            'visitors' => 3,
            'pickup' => '1',
            'notes' => 'Show the sample flat',
        ])->assertSessionHasNoErrors();

        $visit = SiteVisit::query()->firstOrFail();
        $this->assertSame($lead->id, $visit->lead_id);
        $this->assertSame($unit->id, $visit->property_id);
        $this->assertSame($this->agent->id, $visit->assigned_to, 'It goes to the person who looks after the lead.');
        $this->assertSame(3, $visit->visitors);
        $this->assertTrue($visit->pickup);
        $this->assertSame('11:00', $visit->scheduled_at->setTimezone('Asia/Kolkata')->format('H:i'), 'The time is read in India and kept in UTC.');

        $activity = $lead->activities()->latest('id')->firstOrFail();
        $this->assertSame(ActivityType::SiteVisitScheduled, $activity->type);
        $this->assertSame('Flat 1204, Palm Grove', $activity->meta['where']);
    }

    public function test_recording_a_visit_moves_the_lead_to_the_site_visit_stage(): void
    {
        $lead = $this->lead();
        $visit = $this->visit($lead);

        $this->actingAs($this->agent)->post(route('sitevisits.complete', $visit), [
            'interest' => 'hot',
            'feedback' => 'Wants to book this week',
        ])->assertSessionHasNoErrors();

        $visit->refresh();
        $this->assertSame(SiteVisitStatus::Done, $visit->status);
        $this->assertSame('hot', $visit->interest?->value);
        $this->assertSame(LeadStatus::SiteVisit, $lead->refresh()->status);
        $this->assertTrue($lead->activities()->where('type', ActivityType::SiteVisitDone->value)->exists());
    }

    public function test_a_lead_already_negotiating_keeps_its_stage(): void
    {
        $lead = $this->lead(['status' => LeadStatus::Negotiation]);
        $visit = $this->visit($lead);

        $this->actingAs($this->owner)->post(route('sitevisits.complete', $visit), ['interest' => 'warm'])->assertSessionHasNoErrors();

        $this->assertSame(LeadStatus::Negotiation, $lead->refresh()->status);
    }

    public function test_recording_needs_an_interest_and_happens_once(): void
    {
        $visit = $this->visit($this->lead());

        $this->actingAs($this->owner)->post(route('sitevisits.complete', $visit), [])->assertSessionHasErrors('interest');

        $this->actingAs($this->owner)->post(route('sitevisits.complete', $visit), ['interest' => 'cold'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post(route('sitevisits.complete', $visit), ['interest' => 'hot'])->assertSessionHasErrors('interest');
        $this->assertSame('cold', $visit->refresh()->interest?->value);
    }

    public function test_a_no_show_is_logged_and_a_cancellation_is_not(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $noShow = $this->visit($this->lead(), ['lead_id' => null, 'customer_id' => $customer->id]);
        $cancelled = $this->visit($this->lead());

        $this->actingAs($this->owner)->post(route('sitevisits.close', $noShow), ['status' => 'no_show', 'reason' => 'Phone off'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post(route('sitevisits.close', $cancelled), ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post(route('sitevisits.close', $cancelled), ['status' => 'done'])->assertSessionHasErrors('status');

        $this->assertSame(SiteVisitStatus::NoShow, $noShow->refresh()->status);
        $this->assertSame(SiteVisitStatus::Cancelled, $cancelled->refresh()->status);
        $this->assertTrue($customer->activities()->where('type', CustomerActivityType::SiteVisitDone->value)->exists());
    }

    public function test_agents_see_only_their_own_visits(): void
    {
        $other = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $mine = $this->visit($this->lead());
        $theirs = $this->visit($this->lead(['assigned_to' => $other->id]), ['assigned_to' => $other->id]);

        $this->actingAs($this->agent)->get(route('sitevisits.index', ['tab' => 'upcoming']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('site-visits/index')
                ->has('visits.data', 1)
                ->where('visits.data.0.id', $mine->id));

        $this->actingAs($this->agent)->post(route('sitevisits.complete', $theirs), ['interest' => 'hot'])->assertForbidden();
    }

    public function test_visits_of_another_group_cannot_be_reached(): void
    {
        $elsewhere = Company::factory()->onPlan('business')->create();
        $stranger = User::factory()->inCompany($elsewhere, UserRole::Owner)->create();
        $visit = $this->visit($this->lead());

        $this->actingAs($stranger)->post(route('sitevisits.complete', $visit), ['interest' => 'hot'])->assertNotFound();
        $this->actingAs($stranger)->post(route('sitevisits.store'), [
            'subject_type' => 'lead',
            'subject_id' => $visit->lead_id,
            'scheduled_at' => $this->local('+1 day 10:00'),
        ])->assertSessionHasErrors('subject_id');
    }

    public function test_the_lead_page_lists_its_visits(): void
    {
        $lead = $this->lead();
        $this->visit($lead);

        $this->actingAs($this->owner)->get(route('leads.show', $lead))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('siteVisits.enabled', true)
                ->has('siteVisits.items', 1)
                ->where('documents.enabled', true));
    }

    public function test_the_starter_plan_shows_the_locked_page(): void
    {
        $starter = Company::factory()->onPlan('starter')->create();
        $owner = User::factory()->inCompany($starter, UserRole::Owner)->create();

        $this->actingAs($owner)->get(route('sitevisits.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('module-locked'));
    }
}
