<?php

namespace App\Actions\Properties;

use App\Enums\AreaUnit;
use App\Enums\PropertyActivityType;
use App\Enums\PropertyStatus;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use App\Support\References;
use Illuminate\Support\Facades\DB;

/**
 * Create or update a listing from validated data, numbering new listings per
 * company (P-0001) and recording changes in the timeline.
 */
final class SaveProperty
{
    public const FIELDS = [
        'name', 'unit_number', 'listing_type', 'property_category', 'property_type', 'price', 'price_negotiable', 'deposit',
        'area', 'area_unit', 'bedrooms', 'bathrooms', 'furnishing', 'parking', 'floor', 'total_floors', 'facing',
        'possession', 'available_from', 'rera_number', 'project_name', 'locality', 'city', 'address', 'pincode',
        'description', 'owner_customer_id', 'project_id',
    ];

    public function __construct(private ChangePropertyStatus $changeStatus) {}

    /**
     * @param  array<string, mixed>  $data  validated (money in paise)
     */
    public function create(array $data, User $by, PropertyActivityType $how = PropertyActivityType::Created): Property
    {
        return DB::transaction(function () use ($data, $by, $how): Property {
            $property = new Property;
            $property->company_id = $by->company_id;
            $property->created_by = $by->id;
            $property->fill(array_intersect_key($data, array_flip(self::FIELDS)));
            self::nameProject($property);
            $property->status = PropertyStatus::tryFrom((string) ($data['status'] ?? '')) ?? PropertyStatus::Available;
            $property->assigned_to = $data['assigned_to'] ?? ($by->canManageLeads() ? null : $by->id);
            $property->area_sq_ft = self::areaInSqFt($property);
            $property->forceFill(['reference' => References::next(Property::class, (int) $by->company_id, 'P')]);
            $property->save();

            $property->log($how, $by);

            return $property;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Property $property, array $data, User $by): Property
    {
        return DB::transaction(function () use ($property, $data, $by): Property {
            $oldPrice = $property->price;
            $property->fill(array_intersect_key($data, array_flip(self::FIELDS)));
            self::nameProject($property);
            $property->area_sq_ft = self::areaInSqFt($property);
            $changed = array_values(array_diff(array_keys($property->getDirty()), ['price', 'area_sq_ft']));
            $priceChanged = $property->isDirty('price');
            $property->save();

            if ($priceChanged) {
                $property->log(PropertyActivityType::PriceChanged, $by, null, ['from' => $oldPrice, 'to' => $property->price]);
            }

            if ($changed !== []) {
                $property->log(PropertyActivityType::Updated, $by, null, ['fields' => $changed]);
            }

            if (isset($data['status'])) {
                $this->changeStatus->handle($property, PropertyStatus::from($data['status']), $by);
            }

            $assignTo = isset($data['assigned_to']) ? (int) $data['assigned_to'] : null;

            if (array_key_exists('assigned_to', $data) && $by->canManageLeads() && $property->assigned_to !== $assignTo) {
                $assignee = $assignTo ? User::query()->teammatesOf($by)->find((int) $assignTo) : null;
                $property->forceFill(['assigned_to' => $assignee?->id])->save();
                $property->log(PropertyActivityType::Assigned, $by, null, ['to' => $assignee?->name, 'to_id' => $assignee?->id]);
            }

            return $property->refresh();
        });
    }

    /** A listing filed under one of the group's projects shows that project's name unless it has its own. */
    private static function nameProject(Property $property): void
    {
        if ($property->project_id !== null && blank($property->project_name)) {
            $property->project_name = Project::query()->whereKey($property->project_id)->value('name');
        }
    }

    public static function areaInSqFt(Property $property): ?int
    {
        if ($property->area === null || $property->area === '') {
            return null;
        }

        $unit = $property->area_unit ?? AreaUnit::SqFt;

        return (int) round($unit->toSqFt((float) $property->area));
    }
}
