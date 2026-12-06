<?php

namespace Tests\Feature\FollowUps;

use App\Actions\FollowUps\FollowUpService;
use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\FollowUpStatus;
use App\Enums\InquiryStatus;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\DailyDigest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FollowUpManagementTest extends TestCase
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

    /** A local time in the group's time zone, as the date-time field sends it. */
    private function local(string $modify): string
    {
        return now('Asia/Kolkata')->modify($modify)->format('Y-m-d\TH:i');
    }

    private function followUp(array $overrides = []): FollowUp
    {
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        // Later today in India, so the test does not depend on the hour it runs.
        $followUp = new FollowUp(['type' => 'call', 'due_at' => now('Asia/Kolkata')->endOfDay()->subMinute()->utc(), 'status' => FollowUpStatus::Pending]);
        $followUp->forceFill([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'assigned_to' => $this->agent->id,
            'created_by' => $this->owner->id,
            ...$overrides,
        ])->save();

        return $followUp;
    }

    public function test_a_follow_up_is_scheduled_for_a_customer_and_shows_on_their_timeline(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['name' => 'Meera Joshi', 'assigned_to' => $this->agent->id]);

        $this->actingAs($this->owner)->post(route('followups.store'), [
            'subject_type' => 'customer',
            'subject_id' => $customer->id,
            'type' => 'whatsapp',
            'due_at' => $this->local('+2 days 11:00'),
            'notes' => 'Send the Palm Grove brochure',
        ])->assertSessionHasNoErrors();

        $followUp = FollowUp::query()->firstOrFail();
        $this->assertSame($customer->id, $followUp->customer_id);
        $this->assertSame($this->agent->id, $followUp->assigned_to, 'It goes to the person who looks after the customer.');
        $this->assertSame(FollowUpStatus::Pending, $followUp->status);
        $this->assertTrue($customer->activities()->where('type', CustomerActivityType::FollowUpScheduled)->exists());

        $this->actingAs($this->owner)->get(route('followups.index', ['tab' => 'upcoming']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('follow-ups/index')
                ->has('followUps.data', 1)
                ->where('followUps.data.0.subject.name', 'Meera Joshi')
                ->where('followUps.data.0.subject.kind', 'customer')
                ->where('counts.upcoming', 1));

        $this->actingAs($this->owner)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page->has('followUps.items', 1)->where('followUps.enabled', true));
    }

    public function test_overdue_follow_ups_open_first(): void
    {
        $this->followUp(['due_at' => now()->subDays(3)]);
        $this->followUp(['due_at' => now()->addDays(3)]);

        $this->actingAs($this->owner)->get(route('followups.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.tab', 'overdue')
                ->where('counts.overdue', 1)
                ->where('counts.upcoming', 1)
                ->has('followUps.data', 1)
                ->where('followUps.data.0.overdue', true));
    }

    public function test_agents_see_and_change_only_their_own_follow_ups(): void
    {
        $mine = $this->followUp();
        $other = User::factory()->inCompany($this->company)->create();
        $theirs = $this->followUp(['assigned_to' => $other->id, 'created_by' => $other->id]);

        $this->actingAs($this->agent)->get(route('followups.index', ['tab' => 'today']))
            ->assertInertia(fn (Assert $page) => $page->has('followUps.data', 1)->where('followUps.data.0.id', $mine->id));

        $this->actingAs($this->agent)->post(route('followups.complete', $theirs), [])->assertForbidden();
        $this->actingAs($this->agent)->delete(route('followups.destroy', $theirs))->assertForbidden();

        // Nor can they plan one for a lead that is not theirs.
        $notMine = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $other->id]);
        $this->actingAs($this->agent)->post(route('followups.store'), [
            'subject_type' => 'lead',
            'subject_id' => $notMine->id,
            'type' => 'call',
            'due_at' => $this->local('+1 day 10:00'),
        ])->assertSessionHasErrors('subject_id');
    }

    public function test_another_groups_follow_up_is_out_of_reach(): void
    {
        $otherGroup = Company::factory()->create();
        $lead = Lead::factory()->forCompany($otherGroup)->create();
        $foreign = new FollowUp(['type' => 'call', 'due_at' => now(), 'status' => FollowUpStatus::Pending]);
        $foreign->forceFill(['company_id' => $otherGroup->id, 'lead_id' => $lead->id])->save();

        $this->actingAs($this->owner)->post(route('followups.complete', $foreign), [])->assertNotFound();
        $this->actingAs($this->owner)->post(route('followups.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'type' => 'call',
            'due_at' => $this->local('+1 day 10:00'),
        ])->assertSessionHasErrors('subject_id');
    }

    public function test_marking_done_records_the_outcome_and_can_plan_the_next_one(): void
    {
        $followUp = $this->followUp(['due_at' => now()->subHour()]);
        $lead = $followUp->lead;
        FollowUpService::syncLeadNext($lead);
        $this->assertNotNull($lead->fresh()->next_follow_up_at);

        $this->actingAs($this->agent)->post(route('followups.complete', $followUp), [
            'outcome' => 'call_back',
            'result' => 'Driving, call after 6 pm',
            'next_due_at' => $this->local('+1 day 18:30'),
            'next_type' => 'call',
        ])->assertSessionHasNoErrors();

        $followUp->refresh();
        $this->assertSame(FollowUpStatus::Done, $followUp->status);
        $this->assertSame('call_back', $followUp->outcome->value);
        $this->assertSame($this->agent->id, $followUp->completed_by);

        $next = FollowUp::query()->where('status', FollowUpStatus::Pending)->firstOrFail();
        $this->assertSame($lead->id, $next->lead_id);
        $this->assertSame($this->agent->id, $next->assigned_to);

        $lead->refresh();
        $this->assertNotNull($lead->last_contacted_at);
        $this->assertSame($next->due_at->toDateTimeString(), $lead->next_follow_up_at->toDateTimeString(), 'The lead shows its next follow-up.');
        $this->assertTrue($lead->activities()->where('type', ActivityType::FollowUpDone)->where('body', 'Driving, call after 6 pm')->exists());

        // A done follow-up cannot be done again.
        $this->actingAs($this->agent)->post(route('followups.complete', $followUp), [])->assertSessionHasErrors('outcome');
    }

    public function test_rescheduling_and_cancelling_keep_the_lead_in_step(): void
    {
        $followUp = $this->followUp();

        $this->actingAs($this->owner)->patch(route('followups.update', $followUp), [
            'type' => 'meeting',
            'due_at' => $this->local('+5 days 15:00'),
            'notes' => 'Meet at the site office',
        ])->assertSessionHasNoErrors();

        $followUp->refresh();
        $this->assertSame('meeting', $followUp->type->value);
        $this->assertSame($followUp->due_at->toDateTimeString(), $followUp->lead->fresh()->next_follow_up_at->toDateTimeString());

        $this->actingAs($this->owner)->delete(route('followups.destroy', $followUp))->assertSessionHasNoErrors();
        $this->assertSame(FollowUpStatus::Cancelled, $followUp->fresh()->status);
        $this->assertNull($followUp->lead->fresh()->next_follow_up_at);
    }

    public function test_the_lead_form_and_lead_page_create_follow_ups(): void
    {
        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Kiran Desai',
            'mobile' => '98200 11223',
            'source' => 'walk_in',
            'next_follow_up_at' => $this->local('+1 day 10:00'),
        ])->assertSessionHasNoErrors();

        $lead = Lead::query()->where('name', 'Kiran Desai')->firstOrFail();
        $this->assertSame(1, FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending)->count());

        // "Done" on the lead page completes it and plans the next.
        $this->actingAs($this->owner)->patch(route('leads.followup', $lead), [
            'action' => 'done',
            'note' => 'Wants a 3 BHK',
            'next_follow_up_at' => $this->local('+3 days 11:00'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Done)->count());
        $this->assertSame(1, FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending)->count());

        // A lost lead has nothing left to follow up.
        $this->actingAs($this->owner)->patch(route('leads.status', $lead), ['status' => LeadStatus::Lost->value, 'lost_reason' => 'Bought elsewhere'])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending)->count());
        $this->assertNull($lead->fresh()->next_follow_up_at);
    }

    public function test_following_up_a_new_inquiry_counts_as_the_first_reply(): void
    {
        $inquiry = Inquiry::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->post(route('followups.store'), [
            'subject_type' => 'inquiry',
            'subject_id' => $inquiry->id,
            'type' => 'call',
            'due_at' => $this->local('+1 hour'),
        ])->assertSessionHasNoErrors();

        $followUp = FollowUp::query()->where('inquiry_id', $inquiry->id)->firstOrFail();
        $this->actingAs($this->agent)->post(route('followups.complete', $followUp), ['outcome' => 'interested'])->assertSessionHasNoErrors();

        $this->assertSame(InquiryStatus::InProgress, $inquiry->fresh()->status);
        $this->assertNotNull($inquiry->fresh()->responded_at);
    }

    public function test_the_lookup_finds_leads_and_customers_this_person_can_see(): void
    {
        Lead::factory()->forCompany($this->company)->create(['name' => 'Rohan Lead', 'assigned_to' => $this->agent->id]);
        Customer::factory()->forCompany($this->company)->create(['name' => 'Rohan Customer', 'assigned_to' => $this->agent->id]);
        Lead::factory()->forCompany($this->company)->create(['name' => 'Rohan Hidden', 'assigned_to' => $this->owner->id]);
        Lead::factory()->forCompany(Company::factory()->create())->create(['name' => 'Rohan Elsewhere']);

        $this->actingAs($this->agent)->getJson(route('followups.lookup', ['q' => 'Rohan']))
            ->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonFragment(['name' => 'Rohan Lead', 'kind' => 'lead'])
            ->assertJsonFragment(['name' => 'Rohan Customer', 'kind' => 'customer'])
            ->assertJsonMissing(['name' => 'Rohan Hidden']);
    }

    public function test_the_menu_badge_counts_my_follow_ups_due_today(): void
    {
        $this->followUp(['due_at' => now()->subDay()]);
        $this->followUp(['due_at' => now()->addDays(4)]);

        $this->actingAs($this->agent)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('followUpsDue', 1));
    }

    public function test_the_morning_email_goes_to_people_with_follow_ups_due(): void
    {
        Notification::fake();
        $this->followUp(['due_at' => now()->subDay()]);
        $this->followUp();

        $this->artisan('irifly:daily-digest')->assertSuccessful();

        Notification::assertSentTo($this->agent, DailyDigest::class, fn (DailyDigest $n) => $n->followUps->count() === 2 && $n->tasks->isEmpty());
        Notification::assertNotSentTo($this->owner, DailyDigest::class);
    }

    public function test_follow_ups_are_closed_when_the_plan_does_not_include_them(): void
    {
        $this->company->forceFill(['module_overrides' => ['follow_ups' => false]])->save();
        $this->owner->refresh();

        $this->actingAs($this->owner)->get(route('followups.index'))
            ->assertInertia(fn (Assert $page) => $page->component('module-locked'));
    }
}

