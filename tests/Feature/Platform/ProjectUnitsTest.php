<?php

namespace Tests\Feature\Platform;

use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectUnitsTest extends TestCase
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

    /**
     * @return array<string, mixed>
     */
    private function project(array $overrides = []): array
    {
        return ['name' => 'Bhavya Bungalows', 'type' => 'villas', 'status' => 'under_construction', 'locality' => 'Shela', 'city' => 'Ahmedabad', ...$overrides];
    }

    public function test_a_new_project_creates_its_numbered_units_in_properties(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'unit_type' => 'house',
            'unit_scheme' => 'sequence',
            'unit_prefix' => 'B',
            'unit_start' => 1,
            'unit_count' => 12,
            'unit_digits' => 3,
            'unit_price' => '85,00,000',
            'unit_area' => 1800,
            'unit_bedrooms' => 3,
        ]))->assertSessionHasNoErrors();

        $project = Project::query()->where('name', 'Bhavya Bungalows')->firstOrFail();
        $units = Property::query()->where('project_id', $project->id)->orderBy('id')->get();

        $this->assertCount(12, $units);
        $this->assertSame('B001', $units->first()->name);
        $this->assertSame('B012', $units->last()->name);
        $this->assertSame(PropertyType::House, $units->first()->property_type);
        $this->assertSame(PropertyCategory::Residential, $units->first()->property_category);
        $this->assertSame(PropertyStatus::Available, $units->first()->status);
        $this->assertSame(8500000 * 100, $units->first()->price);
        $this->assertSame(3, $units->first()->bedrooms);
        $this->assertSame('Bhavya Bungalows', $units->first()->project_name);
        $this->assertSame('Shela', $units->first()->locality);
        $this->assertSame(12, $project->fresh()->total_units);
        $this->assertSame('B', $project->fresh()->unit_prefix);

        $this->actingAs($this->owner)->get(route('properties.index', ['sort' => 'unit']))
            ->assertInertia(fn (Assert $page) => $page->where('properties.data.0.name', 'B001')->where('properties.data.0.project.name', 'Bhavya Bungalows'));
    }

    public function test_units_can_be_numbered_by_floor(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'name' => 'Palm Towers',
            'unit_type' => 'flat',
            'unit_scheme' => 'floor',
            'unit_prefix' => 'P',
            'floor_from' => 30,
            'floor_to' => 31,
            'per_floor' => 4,
        ]))->assertSessionHasNoErrors();

        $names = Property::query()->orderBy('id')->pluck('name')->all();
        $this->assertSame(['P3001', 'P3002', 'P3003', 'P3004', 'P3101', 'P3102', 'P3103', 'P3104'], $names);
        $this->assertSame(0, Property::query()->value('price'), 'Units without a price are saved as "price not set".');
    }

    public function test_a_project_can_be_added_without_units(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project())->assertSessionHasNoErrors();

        $this->assertSame(1, Project::query()->count());
        $this->assertSame(0, Property::query()->count());
    }

    public function test_more_units_can_be_added_later_without_duplicates(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'unit_type' => 'shop', 'unit_scheme' => 'sequence', 'unit_prefix' => 'S-', 'unit_start' => 1, 'unit_count' => 3, 'unit_digits' => 2,
        ]));
        $project = Project::query()->firstOrFail();

        $this->actingAs($this->owner)->post(route('projects.units', $project), [
            'unit_type' => 'shop', 'unit_scheme' => 'sequence', 'unit_prefix' => 'S-', 'unit_start' => 2, 'unit_count' => 4, 'unit_digits' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame(['S-01', 'S-02', 'S-03', 'S-04', 'S-05'], Property::query()->orderBy('id')->pluck('name')->all());
        $this->assertSame(PropertyCategory::Commercial, Property::query()->first()->property_category);
    }

    public function test_unit_details_are_checked(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'unit_type' => 'house', 'unit_scheme' => 'sequence', 'unit_count' => '',
        ]))->assertSessionHasErrors('unit_count');

        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'unit_type' => 'flat', 'unit_scheme' => 'floor', 'floor_from' => 1, 'floor_to' => 200, 'per_floor' => 10,
        ]))->assertSessionHasErrors('per_floor');

        $this->assertSame(0, Project::query()->count());

        $agent = User::factory()->inCompany($this->group)->create();
        $project = Project::factory()->forCompany($this->group)->create();
        $this->actingAs($agent)->post(route('projects.units', $project), [
            'unit_type' => 'house', 'unit_scheme' => 'sequence', 'unit_count' => 2,
        ])->assertForbidden();
    }

    public function test_fifty_houses_are_numbered_1_to_50_and_a_unit_can_take_the_builders_number(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'unit_type' => 'house',
            'unit_scheme' => 'sequence',
            'unit_prefix' => '',
            'unit_start' => 1,
            'unit_count' => 50,
            'unit_digits' => 1,
        ]))->assertSessionHasNoErrors();

        $project = Project::query()->where('name', 'Bhavya Bungalows')->firstOrFail();
        $names = Property::query()->where('project_id', $project->id)->orderBy('id')->pluck('name')->all();

        $this->assertCount(50, $names);
        $this->assertSame(['1', '2', '3'], array_slice($names, 0, 3));
        $this->assertSame('50', end($names));

        $twelve = Property::query()->where('project_id', $project->id)->where('name', '12')->sole();

        $this->actingAs($this->owner)->patch(route('properties.rename', $twelve), ['name' => ' P2324 '])
            ->assertSessionHasNoErrors();
        $this->assertSame('P2324', $twelve->fresh()->name);

        $this->actingAs($this->owner)->get(route('properties.show', $twelve))
            ->assertInertia(fn (Assert $page) => $page->where('activities.0.title', 'Renamed from 12 to P2324'));

        // Another unit in the same project cannot take the same number.
        $thirteen = Property::query()->where('project_id', $project->id)->where('name', '13')->sole();
        $this->actingAs($this->owner)->patch(route('properties.rename', $thirteen), ['name' => 'p2324'])
            ->assertSessionHasErrors('name');
        $this->assertSame('13', $thirteen->fresh()->name);

        $this->actingAs($this->owner)->patch(route('properties.rename', $thirteen), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_an_agent_cannot_rename_someone_elses_unit(): void
    {
        $property = Property::factory()->create(['company_id' => $this->group->id, 'name' => '7']);
        $agent = User::factory()->inCompany($this->group)->create();

        $this->actingAs($agent)->patch(route('properties.rename', $property), ['name' => 'P707'])->assertForbidden();
        $this->assertSame('7', $property->fresh()->name);
    }
}
