<?php

namespace Tests\Feature\Reports;

use App\Enums\ActivityType;
use App\Enums\BookingStatus;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $asha;

    private User $ravi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create(['name' => 'Owner']);
        $this->asha = User::factory()->inCompany($this->company, UserRole::Agent)->create(['name' => 'Asha']);
        $this->ravi = User::factory()->inCompany($this->company, UserRole::Agent)->create(['name' => 'Ravi']);
    }

    public function test_the_whole_team_is_ranked_and_every_agent_sees_the_same_board(): void
    {
        // Asha: two leads, one converted, one visit. Ravi: one lead, one big booking.
        $a1 = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->asha->id]);
        Lead::factory()->forCompany($this->company)->status(LeadStatus::Converted)->create(['assigned_to' => $this->asha->id]);
        Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->ravi->id]);
        $a1->log(ActivityType::Note, $this->asha, 'Called');
        $a1->log(ActivityType::Call, $this->asha);

        $visit = new SiteVisit(['scheduled_at' => now()->subHour(), 'status' => SiteVisitStatus::Done]);
        $visit->forceFill(['company_id' => $this->company->id, 'lead_id' => $a1->id, 'assigned_to' => $this->asha->id, 'completed_at' => now()])->save();
        $this->booking($this->ravi, 90_00_000);

        $this->actingAs($this->asha)->get(route('leaderboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('leaderboard')
                ->where('by', 'value')
                ->has('people', 2)
                ->where('people.0.name', 'Ravi')
                ->where('people.0.rank', 1)
                ->where('people.0.value', 90_00_000_00)
                ->where('people.1.name', 'Asha')
                ->where('people.1.isYou', true)
                ->where('people.1.rank', null)
                ->where('people.1.leads', 2)
                ->where('people.1.worked', 1)
                ->where('people.1.visits', 1)
                ->where('people.1.converted', 1)
                ->where('people.1.conversion', 50));

        $this->actingAs($this->ravi)->get(route('leaderboard', ['by' => 'converted']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('by', 'converted')
                ->where('people.0.name', 'Asha')
                ->where('people.0.rank', 1));
    }

    public function test_equal_scores_share_a_place_and_unknown_measures_fall_back(): void
    {
        Lead::factory()->forCompany($this->company)->status(LeadStatus::Converted)->create(['assigned_to' => $this->asha->id]);
        Lead::factory()->forCompany($this->company)->status(LeadStatus::Converted)->create(['assigned_to' => $this->ravi->id]);

        $this->actingAs($this->owner)->get(route('leaderboard', ['by' => 'converted']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('people.0.rank', 1)
                ->where('people.1.rank', 1));

        $this->actingAs($this->owner)->get(route('leaderboard', ['by' => 'nonsense']))
            ->assertInertia(fn (Assert $page) => $page->where('by', 'value'));
    }

    private function booking(User $to, int $rupees): void
    {
        $booking = new Booking([
            'property_id' => Property::factory()->forCompany($this->company)->create()->id,
            'customer_id' => Customer::factory()->forCompany($this->company)->create()->id,
            'status' => BookingStatus::Booked,
            'booked_on' => now('Asia/Kolkata')->toDateString(),
            'agreement_value' => $rupees * 100,
            'discount' => 0,
            'other_charges' => 0,
            'net_value' => $rupees * 100,
            'assigned_to' => $to->id,
            'created_by' => $to->id,
        ]);
        $booking->company_id = $this->company->id;
        $booking->reference = 'BKG-0001';
        $booking->save();
    }
}
