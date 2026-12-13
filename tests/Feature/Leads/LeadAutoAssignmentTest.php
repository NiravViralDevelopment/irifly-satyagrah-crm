<?php

namespace Tests\Feature\Leads;

use App\Actions\Leads\ImportLeads;
use App\Enums\ActivityType;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadAssignmentSetting;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeadAutoAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $first;

    private User $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->first = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $this->second = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    private function turnOn(array $userIds, ?int $max = null): void
    {
        $this->actingAs($this->owner)->put(route('lead-assignment.update'), [
            'enabled' => true,
            'user_ids' => $userIds,
            'max_open_leads' => $max,
        ])->assertSessionHasNoErrors();
    }

    private function addLead(?int $projectId = null): Lead
    {
        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'New buyer '.fake()->unique()->numberBetween(1, 99999),
            'mobile' => fake()->unique()->numerify('98########'),
            'source' => 'website',
            'project_id' => $projectId,
        ])->assertSessionHasNoErrors();

        return Lead::query()->latest('id')->firstOrFail();
    }

    public function test_new_leads_go_round_the_chosen_people_in_turn(): void
    {
        $this->turnOn([$this->first->id, $this->second->id]);

        $a = $this->addLead();
        $b = $this->addLead();
        $c = $this->addLead();

        $this->assertSame($this->first->id, $a->assigned_to);
        $this->assertSame($this->second->id, $b->assigned_to);
        $this->assertSame($this->first->id, $c->assigned_to);

        $log = $a->activities()->where('type', ActivityType::Assigned)->firstOrFail();
        $this->assertTrue((bool) ($log->meta['auto'] ?? false));
        $this->actingAs($this->owner)->get(route('leads.show', $a))
            ->assertInertia(fn (Assert $page) => $page->where('activities.0.title', 'Assigned to '.$this->first->name.' automatically'));
    }

    public function test_a_lead_given_to_someone_is_left_alone(): void
    {
        $this->turnOn([$this->first->id]);

        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Chosen buyer',
            'mobile' => '9811111111',
            'source' => 'website',
            'assigned_to' => $this->second->id,
        ]);

        $this->assertSame($this->second->id, Lead::query()->firstOrFail()->assigned_to);
    }

    public function test_people_who_are_off_full_or_outside_the_project_are_skipped(): void
    {
        $project = Project::factory()->forCompany($this->company)->create();
        $this->first->projects()->attach(Project::factory()->forCompany($this->company)->create());
        $this->turnOn([$this->first->id, $this->second->id], max: 1);

        // The first person is limited to another project, so this goes to the second.
        $this->assertSame($this->second->id, $this->addLead($project->id)->assigned_to);

        // The second now holds their one allowed open lead; the first can take group-wide leads.
        $this->assertSame($this->first->id, $this->addLead()->assigned_to);

        // Both full: it waits for a manager.
        $this->assertNull($this->addLead()->assigned_to);

        // Closing a lead frees a place.
        Lead::query()->where('assigned_to', $this->second->id)->update(['status' => LeadStatus::Lost]);
        $this->assertSame($this->second->id, $this->addLead()->assigned_to);

        $this->second->forceFill(['is_active' => false])->save();
        Lead::query()->update(['status' => LeadStatus::Lost]);
        $this->assertSame($this->first->id, $this->addLead()->assigned_to);
    }

    public function test_it_is_off_until_turned_on(): void
    {
        $this->assertNull($this->addLead()->assigned_to);

        LeadAssignmentSetting::forCompany($this->company->id)->fill(['enabled' => false, 'user_ids' => [$this->first->id]])->save();
        $this->assertNull($this->addLead()->assigned_to);
    }

    public function test_only_owners_and_admins_change_it_and_someone_must_be_chosen(): void
    {
        $this->actingAs($this->first)->get(route('lead-assignment.edit'))->assertForbidden();

        $this->actingAs($this->owner)->put(route('lead-assignment.update'), ['enabled' => true, 'user_ids' => []])
            ->assertSessionHasErrors('user_ids');

        $outsider = User::factory()->inCompany(Company::factory()->onPlan('business')->create(), UserRole::Agent)->create();
        $this->actingAs($this->owner)->put(route('lead-assignment.update'), ['enabled' => true, 'user_ids' => [$outsider->id]])
            ->assertSessionHasErrors('user_ids.0');

        $this->turnOn([$this->second->id]);
        $this->actingAs($this->owner)->get(route('lead-assignment.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/lead-assignment')
                ->where('settings.enabled', true)
                ->where('next.id', $this->second->id)
                ->has('people', 3));
    }

    public function test_leads_from_imports_are_handed_out_too(): void
    {
        $this->turnOn([$this->first->id, $this->second->id]);

        $csv = "name,mobile,source\nAsha Rao,9822222222,website\nRavi Shah,9833333333,walk-in\n";
        $path = tempnam(sys_get_temp_dir(), 'leads');
        file_put_contents((string) $path, $csv);

        app(ImportLeads::class)->handle((string) $path, $this->owner);

        $this->assertEqualsCanonicalizing(
            [$this->first->id, $this->second->id],
            Lead::query()->pluck('assigned_to')->all(),
        );
    }
}
