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

    public function test_fifty_houses_become_fifty_cards_numbered_1_to_50(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'unit_type' => 'house',
            'unit_count' => 50,
        ]))->assertSessionHasNoErrors();

        $project = Project::query()->where('name', 'Bhavya Bungalows')->firstOrFail();
        $units = Property::query()->where('project_id', $project->id)->orderBy('id')->get();

        $this->assertCount(50, $units);
        $this->assertSame(['1', '2', '3'], $units->take(3)->pluck('unit_number')->all());
        $this->assertSame('50', $units->last()->unit_number);
        $this->assertSame('House 1', $units->first()->name);
        $this->assertSame(PropertyType::House, $units->first()->property_type);
        $this->assertSame(PropertyCategory::Residential, $units->first()->property_category);
        $this->assertSame(PropertyStatus::Available, $units->first()->status);
        $this->assertSame(0, $units->first()->price, 'Price is set on each card later.');
        $this->assertSame('Bhavya Bungalows', $units->first()->project_name);
        $this->assertSame('Shela', $units->first()->locality);
        $this->assertSame(50, $project->fresh()->total_units);

        // Unit order is numeric: 1, 2 ... 10, not 1, 10, 11.
        $this->actingAs($this->owner)->get(route('properties.index', ['sort' => 'unit']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('properties.data.0.unitNumber', '1')
                ->where('properties.data.9.unitNumber', '10')
                ->where('properties.data.0.project.name', 'Bhavya Bungalows'));
    }

    public function test_a_card_takes_the_builders_own_number(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project(['unit_type' => 'house', 'unit_count' => 20]));
        $project = Project::query()->firstOrFail();
        $twelve = Property::query()->where('project_id', $project->id)->where('unit_number', '12')->sole();

        $this->actingAs($this->owner)->patch(route('properties.number', $twelve), ['unit_number' => ' P2324 '])
            ->assertSessionHasNoErrors();

        $twelve->refresh();
        $this->assertSame('P2324', $twelve->unit_number);
        $this->assertSame('House P2324', $twelve->name, 'A card still named after its number follows the new number.');

        $this->actingAs($this->owner)->get(route('properties.show', $twelve))
            ->assertInertia(fn (Assert $page) => $page
                ->where('property.unitNumber', 'P2324')
                ->where('activities.0.title', 'Unit number changed from 12 to P2324'));

        // Search finds it by its number.
        $this->actingAs($this->owner)->get(route('properties.index', ['q' => 'P2324']))
            ->assertInertia(fn (Assert $page) => $page->has('properties.data', 1));

        // Another unit in the project cannot take the same number, in any case.
        $thirteen = Property::query()->where('project_id', $project->id)->where('unit_number', '13')->sole();
        $this->actingAs($this->owner)->patch(route('properties.number', $thirteen), ['unit_number' => 'p2324'])
            ->assertSessionHasErrors('unit_number');
        $this->actingAs($this->owner)->patch(route('properties.number', $thirteen), ['unit_number' => ''])
            ->assertSessionHasErrors('unit_number');
        $this->assertSame('13', $thirteen->fresh()->unit_number);

        // A card renamed by hand keeps its name when its number changes.
        $thirteen->forceFill(['name' => 'Corner bungalow'])->save();
        $this->actingAs($this->owner)->patch(route('properties.number', $thirteen), ['unit_number' => 'C-1'])->assertSessionHasNoErrors();
        $this->assertSame('Corner bungalow', $thirteen->fresh()->name);
    }

    public function test_the_edit_form_can_change_the_unit_number_too(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project(['unit_type' => 'shop', 'unit_count' => 2]));
        [$one, $two] = Property::query()->orderBy('id')->get()->all();

        $form = fn (Property $p, string $number): array => [
            'name' => $p->name, 'unit_number' => $number, 'listing_type' => 'sell', 'property_category' => 'commercial',
            'property_type' => 'shop', 'price' => '45,00,000', 'area_unit' => 'sq_ft', 'locality' => 'Shela', 'project_id' => $p->project_id,
        ];

        $this->actingAs($this->owner)->put(route('properties.update', $two), $form($two, '1'))->assertSessionHasErrors('unit_number');
        $this->actingAs($this->owner)->put(route('properties.update', $two), $form($two, 'S-12'))->assertSessionHasNoErrors();
        $this->assertSame('S-12', $two->fresh()->unit_number);
        $this->assertSame('1', $one->fresh()->unit_number);
    }

    public function test_units_are_created_for_a_project_without_a_locality(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'locality' => '', 'city' => '', 'unit_type' => 'house', 'unit_count' => 3,
        ]))->assertSessionHasNoErrors();

        $units = Property::query()->orderBy('id')->get();
        $this->assertCount(3, $units);
        $this->assertSame('Bhavya Bungalows', $units->first()->locality);

        Project::query()->firstOrFail()->update(['city' => 'Ahmedabad']);
        $this->actingAs($this->owner)->post(route('projects.units', Project::query()->firstOrFail()), ['unit_type' => 'house', 'unit_count' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame('Ahmedabad', Property::query()->latest('id')->first()->locality);
    }

    public function test_a_project_can_be_added_without_units(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project())->assertSessionHasNoErrors();

        $this->assertSame(1, Project::query()->count());
        $this->assertSame(0, Property::query()->count());
    }

    public function test_more_units_carry_on_from_the_last_number(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project(['unit_type' => 'shop', 'unit_count' => 3]));
        $project = Project::query()->firstOrFail();
        Property::query()->where('unit_number', '2')->update(['unit_number' => 'S-2']);

        $this->actingAs($this->owner)->post(route('projects.units', $project), ['unit_type' => 'shop', 'unit_count' => 2])
            ->assertSessionHasNoErrors();

        $this->assertSame(['1', 'S-2', '3', '4', '5'], Property::query()->orderBy('id')->pluck('unit_number')->all());
        $this->assertSame(PropertyCategory::Commercial, Property::query()->first()->property_category);
    }

    public function test_unit_details_are_checked(): void
    {
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'unit_type' => 'house', 'unit_count' => '',
        ]))->assertSessionHasErrors('unit_count');
        $this->actingAs($this->owner)->post(route('projects.store'), $this->project([
            'unit_type' => 'house', 'unit_count' => 1001,
        ]))->assertSessionHasErrors('unit_count');

        $this->assertSame(0, Project::query()->count());

        $agent = User::factory()->inCompany($this->group)->create();
        $project = Project::factory()->forCompany($this->group)->create();
        $this->actingAs($agent)->post(route('projects.units', $project), [
            'unit_type' => 'house', 'unit_count' => 2,
        ])->assertForbidden();
    }

    public function test_an_agent_cannot_change_someone_elses_unit(): void
    {
        $property = Property::factory()->create(['company_id' => $this->group->id, 'name' => 'House 7', 'unit_number' => '7']);
        $agent = User::factory()->inCompany($this->group)->create();

        $this->actingAs($agent)->patch(route('properties.number', $property), ['unit_number' => 'P707'])->assertForbidden();
        $this->actingAs($agent)->patch(route('properties.rename', $property), ['name' => 'P707'])->assertForbidden();
        $this->assertSame('7', $property->fresh()->unit_number);
    }
}
