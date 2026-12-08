<?php

namespace Tests\Feature\Construction;

use App\Enums\MilestoneStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\ConstructionMilestone;
use App\Models\ConstructionParty;
use App\Models\LabourEntry;
use App\Models\Project;
use App\Models\QualityInspection;
use App\Models\SiteExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConstructionTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('enterprise')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->project = Project::factory()->create(['company_id' => $this->company->id, 'name' => 'Lakeview Towers']);
    }

    /**
     * @param  array<string, mixed>  $over
     * @return array<string, mixed>
     */
    private function stage(array $over = []): array
    {
        return [
            'project_id' => $this->project->id,
            'name' => 'Plinth',
            'status' => MilestoneStatus::NotStarted->value,
            'progress' => 0,
            'weight' => 1,
            ...$over,
        ];
    }

    public function test_a_stage_is_added_and_overall_progress_is_weighted(): void
    {
        $this->actingAs($this->owner)
            ->post(route('construction.milestones.store'), $this->stage(['name' => 'Survey', 'weight' => 1, 'progress' => 100, 'status' => MilestoneStatus::Done->value]))
            ->assertSessionHasNoErrors();

        $this->post(route('construction.milestones.store'), $this->stage(['name' => 'Slabs', 'weight' => 9]))
            ->assertSessionHasNoErrors();

        // One stage of weight 1 done, one of weight 9 not: a tenth of the work.
        $this->get(route('construction.milestones.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('construction/milestones')
                ->where('progressByProject.0.progress', 10)
                ->where('progressByProject.0.stages', 2));
    }

    public function test_reporting_progress_moves_the_stage_and_is_kept(): void
    {
        $this->actingAs($this->owner)->post(route('construction.milestones.store'), $this->stage());
        $milestone = ConstructionMilestone::query()->sole();

        $this->post(route('construction.milestones.report', $milestone), [
            'progress' => 40,
            'reported_on' => now('Asia/Kolkata')->subDay()->toDateString(),
            'note' => 'First lift poured.',
        ])->assertSessionHasNoErrors();

        $milestone->refresh();
        $this->assertSame(40, $milestone->progress);
        $this->assertSame(MilestoneStatus::InProgress, $milestone->status);
        $this->assertNotNull($milestone->actual_start);
        $this->assertSame(1, $milestone->updates()->count());

        $this->post(route('construction.milestones.report', $milestone), [
            'progress' => 100,
            'reported_on' => now('Asia/Kolkata')->subDay()->toDateString(),
        ])->assertSessionHasNoErrors();

        $milestone->refresh();
        $this->assertSame(MilestoneStatus::Done, $milestone->status);
        $this->assertNotNull($milestone->actual_end);
        $this->assertSame(2, $milestone->updates()->count());
    }

    public function test_a_stage_past_its_planned_end_reads_as_late(): void
    {
        $this->actingAs($this->owner)->post(route('construction.milestones.store'), $this->stage([
            'planned_end' => now('Asia/Kolkata')->subWeek()->toDateString(),
        ]));

        $this->get(route('construction.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('construction/overview')
                ->where('summary.late', 1)
                ->has('late', 1));
    }

    public function test_labour_cost_is_worked_out_from_hands_and_rates(): void
    {
        $contractor = $this->contractor();

        $this->actingAs($this->owner)->post(route('construction.labour.store'), [
            'project_id' => $this->project->id,
            'contractor_id' => $contractor->id,
            'worked_on' => now('Asia/Kolkata')->subDay()->toDateString(),
            'skilled' => 4,
            'unskilled' => 10,
            'skilled_rate' => '850',
            'unskilled_rate' => '600',
        ])->assertSessionHasNoErrors();

        // 4 x 850 + 10 x 600 = 9,400 rupees.
        $this->assertSame(9_400_00, LabourEntry::query()->sole()->amount);
    }

    public function test_a_site_expense_gets_a_reference_and_is_totalled(): void
    {
        $this->actingAs($this->owner)->post(route('construction.expenses.store'), [
            'project_id' => $this->project->id,
            'category' => 'equipment',
            'title' => 'JCB hire',
            'amount' => '45,000',
            'spent_on' => now('Asia/Kolkata')->subDay()->toDateString(),
        ])->assertSessionHasNoErrors();

        $expense = SiteExpense::query()->sole();
        $this->assertSame(45_000_00, $expense->amount);
        $this->assertStringStartsWith('SEX-', $expense->reference);

        $this->get(route('construction.log.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('construction/log')
                ->where('totals.spend', 45_000_00));
    }

    public function test_a_contractor_name_cannot_be_used_twice(): void
    {
        $this->actingAs($this->owner)->post(route('construction.parties.store'), [
            'kind' => 'contractor', 'name' => 'Patil Civil Works',
        ])->assertSessionHasNoErrors();

        $this->post(route('construction.parties.store'), ['kind' => 'vendor', 'name' => 'Patil Civil Works'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, ConstructionParty::query()->count());
    }

    public function test_a_check_that_needs_action_shows_on_the_overview(): void
    {
        $this->actingAs($this->owner)->post(route('construction.inspections.store'), [
            'project_id' => $this->project->id,
            'title' => 'Slab reinforcement',
            'inspected_on' => now('Asia/Kolkata')->subDay()->toDateString(),
            'result' => 'rework',
            'findings' => 'Cover blocks missing in two bays.',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, QualityInspection::query()->count());

        $this->get(route('construction.index'))
            ->assertInertia(fn (Assert $page) => $page->has('checks', 1));
    }

    public function test_an_agent_cannot_reach_construction(): void
    {
        $agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();

        $this->actingAs($agent)->get(route('construction.index'))->assertForbidden();
        $this->post(route('construction.parties.store'), ['kind' => 'contractor', 'name' => 'Anything'])
            ->assertForbidden();
    }

    public function test_a_business_group_is_offered_an_upgrade(): void
    {
        $smaller = Company::factory()->onPlan('business')->create();
        $user = User::factory()->inCompany($smaller, UserRole::Owner)->create();

        $this->actingAs($user)->get(route('construction.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('module-locked')
                ->where('module.value', 'construction'));
    }

    public function test_work_from_another_group_is_never_shown(): void
    {
        $other = Company::factory()->onPlan('enterprise')->create();
        $otherUser = User::factory()->inCompany($other, UserRole::Owner)->create();
        $otherProject = Project::factory()->create(['company_id' => $other->id]);

        $this->actingAs($otherUser)->post(route('construction.milestones.store'), [
            'project_id' => $otherProject->id,
            'name' => 'Their slab',
            'status' => MilestoneStatus::NotStarted->value,
            'progress' => 0,
            'weight' => 1,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->owner)->get(route('construction.milestones.index'))
            ->assertInertia(fn (Assert $page) => $page->has('milestones', 0));

        // And a stage cannot be filed under another group's project.
        $this->post(route('construction.milestones.store'), [
            'project_id' => $otherProject->id,
            'name' => 'Sneaky',
            'status' => MilestoneStatus::NotStarted->value,
            'progress' => 0,
            'weight' => 1,
        ])->assertSessionHasErrors('project_id');
    }

    private function contractor(): ConstructionParty
    {
        $party = new ConstructionParty(['kind' => 'contractor', 'name' => 'Patil Civil Works', 'is_active' => true]);
        $party->company_id = $this->company->id;
        $party->save();

        return $party;
    }
}
