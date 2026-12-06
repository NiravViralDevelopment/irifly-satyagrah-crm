<?php

namespace Tests\Feature\Platform;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectsTest extends TestCase
{
    use RefreshDatabase;

    private Company $group;

    private User $owner;

    private Project $villa;

    private Project $bungalows;

    protected function setUp(): void
    {
        parent::setUp();

        $this->group = Company::factory()->onPlan('business')->create(['name' => 'Bhavya Group']);
        $this->owner = User::factory()->inCompany($this->group, UserRole::Owner)->create();
        $this->villa = Project::factory()->forCompany($this->group)->create(['name' => 'Bhavya Villa']);
        $this->bungalows = Project::factory()->forCompany($this->group)->create(['name' => 'Bhavya Bungalows']);
    }

    /**
     * @return array<string, mixed>
     */
    private function project(array $overrides = []): array
    {
        return ['name' => 'Bhavya Heights', 'type' => 'residential', 'status' => 'planning', 'city' => 'Ahmedabad', ...$overrides];
    }

    public function test_owners_add_projects_up_to_the_plan_limit(): void
    {
        // Business allows 5 projects; two exist.
        foreach (['Heights', 'Greens', 'Square'] as $name) {
            $this->actingAs($this->owner)->post(route('projects.store'), $this->project(['name' => "Bhavya {$name}"]))->assertSessionHasNoErrors();
        }

        $this->actingAs($this->owner)->post(route('projects.store'), $this->project(['name' => 'Bhavya Sixth']))->assertSessionHasErrors('name');
        $this->assertSame(5, Project::query()->where('company_id', $this->group->id)->count());

        $this->actingAs($this->owner)->get(route('projects.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('projects/index')->has('projects', 5)->where('limit', 5)
                // The sidebar switcher keeps its own data on this page too.
                ->has('projectScope.list', 5));
    }

    public function test_agents_cannot_change_projects(): void
    {
        $agent = User::factory()->inCompany($this->group)->create();

        $this->actingAs($agent)->post(route('projects.store'), $this->project())->assertForbidden();
        $this->actingAs($agent)->patch(route('projects.update', $this->villa), $this->project())->assertForbidden();
        $this->actingAs($agent)->delete(route('projects.destroy', $this->villa))->assertForbidden();
    }

    public function test_projects_of_another_group_are_out_of_reach(): void
    {
        $other = Company::factory()->create();
        $theirs = Project::factory()->forCompany($other)->create();

        $this->actingAs($this->owner)->patch(route('projects.update', $theirs), $this->project())->assertNotFound();
        $this->actingAs($this->owner)->post(route('projects.choose'), ['project_id' => $theirs->id])->assertNotFound();
    }

    public function test_the_project_switcher_filters_the_lists(): void
    {
        Lead::factory()->forCompany($this->group)->create(['project_id' => $this->villa->id, 'name' => 'Villa Buyer']);
        Lead::factory()->forCompany($this->group)->create(['project_id' => $this->bungalows->id]);
        Lead::factory()->forCompany($this->group)->create(['project_id' => null]);

        $this->actingAs($this->owner)->get(route('leads.index'))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 3)->where('projectScope.current', null)->has('projectScope.list', 2));

        $this->actingAs($this->owner)->post(route('projects.choose'), ['project_id' => $this->villa->id])->assertSessionHasNoErrors();

        $this->actingAs($this->owner)->get(route('leads.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('leads.data', 1)
                ->where('leads.data.0.name', 'Villa Buyer')
                ->where('leads.data.0.project.name', 'Bhavya Villa')
                ->where('projectScope.current.id', $this->villa->id));

        $this->actingAs($this->owner)->post(route('projects.choose'), ['project_id' => null]);
        $this->actingAs($this->owner)->get(route('leads.index'))->assertInertia(fn (Assert $page) => $page->has('leads.data', 3));
    }

    public function test_new_records_join_the_chosen_project(): void
    {
        $this->actingAs($this->owner)->post(route('projects.choose'), ['project_id' => $this->villa->id]);

        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Asha Patel',
            'mobile' => '98250 11111',
            'source' => 'walk_in',
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->villa->id, Lead::query()->where('name', 'Asha Patel')->value('project_id'));

        // Choosing "whole group" in the form overrides the switcher.
        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Group Wide',
            'mobile' => '98250 22222',
            'source' => 'walk_in',
            'project_id' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull(Lead::query()->where('name', 'Group Wide')->value('project_id'));
    }

    public function test_a_lead_or_inquiry_for_a_listing_takes_the_listings_project(): void
    {
        $listing = Property::factory()->forCompany($this->group)->create(['project_id' => $this->bungalows->id]);

        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Listing Lead',
            'mobile' => '98250 33333',
            'source' => 'website',
            'property_id' => $listing->id,
            'project_id' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->bungalows->id, Lead::query()->where('name', 'Listing Lead')->value('project_id'));

        $this->actingAs($this->owner)->post(route('inquiries.store'), [
            'name' => 'New Enquirer',
            'mobile' => '98250 44444',
            'channel' => 'website',
            'property_id' => $listing->id,
        ])->assertSessionHasNoErrors();

        $inquiry = Inquiry::query()->where('name', 'New Enquirer')->firstOrFail();
        $this->assertSame($this->bungalows->id, $inquiry->project_id);
        $this->assertSame($this->bungalows->id, $inquiry->lead->project_id, 'The lead made from the inquiry joins the project too.');
    }

    public function test_people_limited_to_a_project_see_only_its_records_and_group_wide_ones(): void
    {
        $manager = User::factory()->inCompany($this->group, UserRole::Manager)->create();
        $this->actingAs($this->owner)->put(route('projects.members', $this->villa), ['user_ids' => [$manager->id]])->assertSessionHasNoErrors();

        $villaLead = Lead::factory()->forCompany($this->group)->create(['project_id' => $this->villa->id]);
        $bungalowLead = Lead::factory()->forCompany($this->group)->create(['project_id' => $this->bungalows->id]);
        Lead::factory()->forCompany($this->group)->create(['project_id' => null]);
        $villaListing = Property::factory()->forCompany($this->group)->create(['project_id' => $this->villa->id]);
        $bungalowListing = Property::factory()->forCompany($this->group)->create(['project_id' => $this->bungalows->id]);

        $this->actingAs($manager)->get(route('leads.index'))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 2)->has('projectScope.list', 1));
        $this->actingAs($manager)->get(route('leads.show', $villaLead))->assertOk();
        $this->actingAs($manager)->get(route('leads.show', $bungalowLead))->assertForbidden();

        $this->actingAs($manager)->get(route('properties.index'))
            ->assertInertia(fn (Assert $page) => $page->has('properties.data', 1));
        $this->actingAs($manager)->get(route('properties.show', $villaListing))->assertOk();
        $this->actingAs($manager)->get(route('properties.show', $bungalowListing))->assertForbidden();

        // They cannot file a record under a project they are not part of, or switch to it.
        $this->actingAs($manager)->post(route('leads.store'), [
            'name' => 'Wrong Project',
            'mobile' => '98250 55555',
            'source' => 'walk_in',
            'project_id' => $this->bungalows->id,
        ])->assertSessionHasErrors('project_id');
        $this->actingAs($manager)->post(route('projects.choose'), ['project_id' => $this->bungalows->id])->assertNotFound();

        // Owners still see everything.
        $this->actingAs($this->owner)->get(route('leads.index'))->assertInertia(fn (Assert $page) => $page->has('leads.data', 3));
    }

    public function test_removing_a_project_keeps_its_records(): void
    {
        $lead = Lead::factory()->forCompany($this->group)->create(['project_id' => $this->villa->id]);

        $this->actingAs($this->owner)->delete(route('projects.destroy', $this->villa))->assertSessionHasNoErrors();

        $this->assertSoftDeleted($this->villa);
        $this->assertNotNull($lead->fresh());
    }
}
