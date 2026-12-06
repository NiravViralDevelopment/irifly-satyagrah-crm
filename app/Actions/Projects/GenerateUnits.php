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
 * Creates one listing card per unit of a project (B001, B002 ... or P101 ...),
 * all available, filed under the project. Numbers that already exist in the
 * project are skipped, so adding more units later never makes duplicates.
 */
final class GenerateUnits
{
    public function __construct(private SaveProperty $save) {}

    /**
     * @param  array<string, mixed>  $spec  validated by UnitSpec
     * @return array{created: int, skipped: int}
     */
    public function handle(Project $project, array $spec, User $by): array
    {
        $type = PropertyType::from($spec['unit_type']);
        $names = UnitNumbers::make([
            'scheme' => $spec['unit_scheme'],
            'prefix' => $spec['unit_prefix'] ?? null,
            'start' => $spec['unit_start'] ?? 1,
            'count' => $spec['unit_count'] ?? null,
            'digits' => $spec['unit_digits'] ?? 1,
            'floor_from' => $spec['floor_from'] ?? null,
            'floor_to' => $spec['floor_to'] ?? null,
            'per_floor' => $spec['per_floor'] ?? null,
        ]);

        return DB::transaction(function () use ($project, $spec, $by, $type, $names): array {
            $project->forceFill([
                'unit_type' => $type->value,
                'unit_scheme' => $spec['unit_scheme'],
                'unit_prefix' => $spec['unit_prefix'] ?? null,
                'unit_digits' => $spec['unit_scheme'] === 'sequence' ? (int) ($spec['unit_digits'] ?? 1) : null,
            ])->save();

            $existing = Property::query()->where('project_id', $project->id)->whereIn('name', $names)->pluck('name')->all();
            $created = 0;

            foreach ($names as $name) {
                if (in_array($name, $existing, true)) {
                    continue;
                }

                $this->save->create([
                    'name' => $name,
                    'listing_type' => $spec['listing_type'] ?? ListingType::Sell->value,
                    'property_category' => $type->category()->value,
                    'property_type' => $type->value,
                    'status' => PropertyStatus::Available->value,
                    'price' => (int) ($spec['unit_price'] ?? 0),
                    'price_negotiable' => false,
                    'area' => $spec['unit_area'] ?? null,
                    'area_unit' => AreaUnit::SqFt->value,
                    'bedrooms' => $type->hasBedrooms() ? ($spec['unit_bedrooms'] ?? null) : null,
                    'project_id' => $project->id,
                    'project_name' => $project->name,
                    'locality' => $project->locality,
                    'city' => $project->city,
                    'address' => $project->address,
                    'rera_number' => $project->rera_number,
                ], $by, PropertyActivityType::Created);
                $created++;
            }

            return ['created' => $created, 'skipped' => count($names) - $created];
        });
    }
}
