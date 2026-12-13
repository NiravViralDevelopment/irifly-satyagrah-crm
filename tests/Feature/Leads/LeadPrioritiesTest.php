<?php

namespace Tests\Feature\Leads;

use App\Actions\Leads\LeadPriorities;
use App\Ai\NextStepAdvisor;
use App\Ai\NextStepSuggestion;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\LeadRating;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\SiteVisit;
use App\Models\User;
use App\Notifications\DailyDigest;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

/** Smart reminders: which leads need their salesperson today, and the suggested next step. */
class LeadPrioritiesTest extends TestCase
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

    /** @param  array<string, mixed>  $attributes */
    private function lead(array $attributes): Lead
    {
        return Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id, ...$attributes]);
    }

    private function followUp(Lead $lead, CarbonImmutable $due): void
    {
        (new FollowUp)->forceFill([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'type' => FollowUpType::Call,
            'due_at' => $due,
            'status' => FollowUpStatus::Pending,
            'assigned_to' => $this->agent->id,
            'created_by' => $this->agent->id,
        ])->save();
    }

    /** @return list<array{lead: Lead, score: int, kind: string, reason: string, step: string}> */
    private function priorities(): array
    {
        return LeadPriorities::forUser($this->company->id, $this->agent->id, null, CarbonImmutable::now(), 'Asia/Kolkata', 20);
    }

    public function test_the_most_pressing_leads_come_first_with_a_reason_and_a_step(): void
    {
        $fresh = $this->lead(['status' => LeadStatus::New, 'last_contacted_at' => null, 'created_at' => now()->subHours(2)]);
        $negotiating = $this->lead(['status' => LeadStatus::Negotiation, 'last_contacted_at' => now()->subDays(4)]);
        $hot = $this->lead(['status' => LeadStatus::Interested, 'rating' => LeadRating::Hot, 'last_contacted_at' => now()->subDays(3)]);
        $cooling = $this->lead(['status' => LeadStatus::Contacted, 'rating' => LeadRating::Warm, 'last_contacted_at' => now()->subDays(9)]);
        $this->followUp($cooling, CarbonImmutable::now()->addDays(3));

        $list = $this->priorities();

        $this->assertSame([$fresh->id, $negotiating->id, $hot->id, $cooling->id], array_map(fn (array $p): int => $p['lead']->id, $list));
        $this->assertSame('call', $list[0]['kind']);
        $this->assertStringContainsString('not called yet', $list[0]['reason']);
        $this->assertSame('visit', $list[2]['kind'], 'A hot lead who has not seen the site is invited for a visit.');
        $this->assertSame('Warm lead going cold: no contact for 9 days.', $list[3]['reason']);
    }

    public function test_leads_that_are_fine_or_already_on_todays_follow_up_list_are_left_out(): void
    {
        $this->lead(['status' => LeadStatus::Contacted, 'rating' => LeadRating::Warm, 'last_contacted_at' => now()->subHours(3)]);
        $this->lead(['status' => LeadStatus::New, 'last_contacted_at' => null, 'created_at' => now()->subMinutes(5)]);
        $this->lead(['status' => LeadStatus::Converted, 'last_contacted_at' => now()->subDays(30)]);
        $this->lead(['status' => LeadStatus::Contacted, 'rating' => LeadRating::Cold, 'last_contacted_at' => now()->subDays(30)]);
        $due = $this->lead(['status' => LeadStatus::Negotiation, 'last_contacted_at' => now()->subDays(5)]);
        $this->followUp($due, CarbonImmutable::now()->subHour());
        Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->owner->id, 'status' => LeadStatus::New, 'last_contacted_at' => null, 'created_at' => now()->subDay()]);

        $this->assertSame([], $this->priorities());
    }

    public function test_a_lead_who_saw_the_site_and_heard_nothing_since_is_flagged(): void
    {
        $lead = $this->lead(['status' => LeadStatus::SiteVisit, 'last_contacted_at' => now()->subDays(4)]);
        (new SiteVisit)->forceFill([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'scheduled_at' => now()->subDays(4),
            'status' => SiteVisitStatus::Done,
        ])->save();

        $list = $this->priorities();

        $this->assertSame('price_list', $list[0]['kind']);
        $this->assertSame('Saw the site, no contact for 4 days since.', $list[0]['reason']);
    }

    public function test_the_dashboard_shows_the_signed_in_persons_priorities(): void
    {
        $this->lead(['name' => 'Ravi Patel', 'status' => LeadStatus::New, 'last_contacted_at' => null, 'created_at' => now()->subHours(3)]);

        $this->actingAs($this->agent)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('priorities', 1)
                ->where('priorities.0.name', 'Ravi Patel')
                ->where('priorities.0.kind', 'call'));

        $this->actingAs($this->owner)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->has('priorities', 0));
    }

    public function test_the_morning_email_lists_the_leads_that_need_someone_even_with_nothing_else_due(): void
    {
        Notification::fake();
        $this->lead(['name' => 'Ravi Patel', 'status' => LeadStatus::New, 'last_contacted_at' => null, 'created_at' => now()->subHours(3)]);

        $this->artisan('irifly:daily-digest')->assertSuccessful();

        Notification::assertSentTo($this->agent, DailyDigest::class, function (DailyDigest $n): bool {
            $mail = $n->toMail($this->agent);

            return count($n->priorities) === 1
                && $mail->subject === '1 lead needs you today'
                && collect($mail->introLines)->contains(fn (string $line): bool => str_starts_with($line, 'Ravi Patel: New'));
        });
        Notification::assertNotSentTo($this->owner, DailyDigest::class);
    }

    public function test_the_suggestion_comes_from_ai_when_it_is_set_up(): void
    {
        $lead = $this->lead(['status' => LeadStatus::Interested, 'rating' => LeadRating::Hot, 'last_contacted_at' => now()->subDays(3)]);
        $this->app->instance(NextStepAdvisor::class, new class implements NextStepAdvisor
        {
            public function isConfigured(): bool
            {
                return true;
            }

            public function suggest(Lead $lead): NextStepSuggestion
            {
                return new NextStepSuggestion('Call about the 2BHK on the 7th floor.', 'They asked for the floor plan.', 'Hi Ravi, sharing the 7th floor plan.');
            }
        });

        $this->actingAs($this->agent)->postJson(route('leads.suggestion', $lead))
            ->assertOk()
            ->assertJson(['source' => 'ai', 'step' => 'Call about the 2BHK on the 7th floor.', 'message' => 'Hi Ravi, sharing the 7th floor plan.']);
    }

    public function test_the_rules_stand_in_when_ai_is_not_set_up_or_fails(): void
    {
        $lead = $this->lead(['status' => LeadStatus::Interested, 'rating' => LeadRating::Hot, 'last_contacted_at' => now()->subDays(3)]);
        $this->app->instance(NextStepAdvisor::class, new class implements NextStepAdvisor
        {
            public function isConfigured(): bool
            {
                return true;
            }

            public function suggest(Lead $lead): NextStepSuggestion
            {
                throw new RuntimeException('Claude is busy right now. Try again in a minute.');
            }
        });

        $this->actingAs($this->agent)->postJson(route('leads.suggestion', $lead))
            ->assertOk()
            ->assertJson(['source' => 'rules', 'step' => 'Invite them to see the site this week.', 'message' => null])
            ->assertJsonPath('notice', "Claude is busy right now. Try again in a minute. This suggestion is from the CRM's own rules.");
    }

    public function test_only_people_who_can_work_the_lead_get_suggestions(): void
    {
        $other = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $lead = $this->lead(['status' => LeadStatus::Contacted]);

        $this->actingAs($other)->postJson(route('leads.suggestion', $lead))->assertForbidden();
    }
}
