<?php

namespace App\Actions\Projects;

use App\Actions\Properties\SaveProperty;
use App\Enums\AreaUnit;
use App\Enums\ListingType;
use App\Enums\PropertyActivityType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use App\Support\UnitNumbers;
use Illuminate\Support\Facades\DB;

/**
 * Creates one available listing card per unit of a project, numbered 1, 2, 3
 * ... after the numbers the project already has. Price, size and the number
 * itself are then set on each card.
 */
final class GenerateUnits
{
    public function __construct(private SaveProperty $save) {}

    /**
     * @param  array{unit_type: string, unit_count: int}  $spec  validated by UnitSpec
     * @return array{created: int, first: string, last: string}
     */
    public function handle(Project $project, array $spec, User $by): array
    {
        $type = PropertyType::from($spec['unit_type']);

        return DB::transaction(function () use ($project, $spec, $by, $type): array {
            $project->forceFill(['unit_type' => $type->value])->save();

            $existing = array_values(array_map(strval(...), Property::query()->where('project_id', $project->id)
                ->whereNotNull('unit_number')->lockForUpdate()->pluck('unit_number')->all()));
            $numbers = UnitNumbers::next($existing, (int) $spec['unit_count']);

            foreach ($numbers as $number) {
                $this->save->create([
                    'name' => UnitNumbers::defaultName($type->label(), $number),
                    'unit_number' => $number,
                    'listing_type' => ListingType::Sell->value,
                    'property_category' => $type->category()->value,
                    'property_type' => $type->value,
                    'status' => PropertyStatus::Available->value,
                    'price' => 0,
                    'price_negotiable' => false,
                    'area' => null,
                    'area_unit' => AreaUnit::SqFt->value,
                    'bedrooms' => null,
                    'project_id' => $project->id,
                    'project_name' => $project->name,
                    // A listing needs a locality and a project's is optional: fall back to its city, then its name.
                    'locality' => $project->locality ?: ($project->city ?: $project->name),
                    'city' => $project->city,
                    'address' => $project->address,
                    'rera_number' => $project->rera_number,
                ], $by, PropertyActivityType::Created);
            }

            return ['created' => count($numbers), 'first' => $numbers[0], 'last' => $numbers[count($numbers) - 1]];
        });
    }
}
