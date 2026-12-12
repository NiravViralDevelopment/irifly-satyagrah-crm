<?php

namespace Tests\Feature\Properties;

use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Properties\UnitGridController;
use App\Models\Company;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UnitGridTest extends TestCase
{
    use RefreshDatabase;

    private Company $group;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->group = Company::factory()->onPlan('business')->create();
        $this->owner = User::factory()->inCompany($this->group, UserRole::Owner)->create();
    }

    private function unit(Project $project, string $number, PropertyStatus $status = PropertyStatus::Available): Property
    {
        return Property::factory()->create([
            'company_id' => $this->group->id,
            'project_id' => $project->id,
            'unit_number' => $number,
            'name' => "Unit {$number}",
            'status' => $status,
        ]);
    }

    public function test_the_grid_shows_a_projects_units_in_natural_order_with_their_block(): void
    {
        $project = Project::factory()->forCompany($this->group)->create(['name' => 'Infocity Gate']);
        $this->unit($project, 'B-110');
        $this->unit($project, 'B-102', PropertyStatus::Sold);
        $this->unit($project, 'P-201', PropertyStatus::Booked);

        $this->actingAs($this->owner)->get(route('units.grid', ['project' => $project->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('units/grid')
                ->where('project.name', 'Infocity Gate')
                ->has('units', 3)
                ->where('units.0.number', 'B-102')
                ->where('units.0.block', 'B')
                ->where('units.0.status', 'sold')
                ->where('units.1.number', 'B-110')
                ->where('units.2.block', 'P'));

        $this->assertSame($project->id, CurrentProject::id(), 'Choosing a project on the grid switches to it.');
    }

    public function test_a_project_of_another_group_cannot_be_chosen(): void
    {
        $mine = Project::factory()->forCompany($this->group)->create();
        $this->unit($mine, '1');
        $theirs = Project::factory()->forCompany(Company::factory()->create())->create();

        $this->actingAs($this->owner)->get(route('units.grid', ['project' => $theirs->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('project.id', $mine->id));
    }

    public function test_a_group_without_projects_sees_the_empty_page(): void
    {
        $this->actingAs($this->owner)->get(route('units.grid'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('project', null)->has('units', 0));
    }

    public function test_blocks_are_read_from_unit_numbers(): void
    {
        $this->assertSame('B', UnitGridController::block('B-101'));
        $this->assertSame('B', UnitGridController::block('B101'));
        $this->assertSame('T2', UnitGridController::block('T2/1203'));
        $this->assertSame('A', UnitGridController::block('A 304'));
        $this->assertNull(UnitGridController::block('1203'));
    }
}
