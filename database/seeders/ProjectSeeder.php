<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Company;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Project;
use App\Actions\Projects\GenerateUnits;
use App\Enums\CustomerType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Property;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample projects for a group. Listings whose "Project or building" matches a
 * project's name are filed under it, and so are the leads and inquiries about
 * those listings. Safe to run again.
 */
class ProjectSeeder extends Seeder
{
    /** name, type, stage, locality, city, units, RERA, unit type, price in rupees, area, bedrooms */
    private const PROJECTS = [
        ['Skyline Heights', ProjectType::Residential, ProjectStatus::ReadyToMove, 'Andheri West', 'Mumbai', 88, 'P51800023001', PropertyType::Flat, 1_45_00_000, 980, 2],
        ['Lakeview Towers', ProjectType::Residential, ProjectStatus::UnderConstruction, 'Powai', 'Mumbai', 120, 'P51800023045', PropertyType::Flat, 2_10_00_000, 1150, 3],
        ['Palm Grove', ProjectType::Villas, ProjectStatus::UnderConstruction, 'Lonavala', 'Pune', 24, 'P52100031120', PropertyType::Villa, 2_85_00_000, 2800, 4],
    ];

    public function run(Company $company, User $owner, GenerateUnits $generate): void
    {
        foreach (self::PROJECTS as [$name, $type, $status, $locality, $city, $units, $rera, $unitType, $price, $area, $bedrooms]) {
            $project = Project::withoutGlobalScopes()->firstOrNew(['company_id' => $company->id, 'name' => $name]);
            $project->forceFill([
                'company_id' => $company->id,
                'type' => $type,
                'status' => $status,
                'locality' => $locality,
                'city' => $city,
                'total_units' => $units,
                'rera_number' => $rera,
                'possession_date' => $status === ProjectStatus::UnderConstruction ? now()->addMonths(18)->startOfMonth() : null,
                'created_by' => $owner->id,
            ])->save();

            $listingIds = Property::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('project_name', $name)
                ->pluck('id');

            Property::withoutGlobalScopes()->whereIn('id', $listingIds)->update(['project_id' => $project->id]);
            Lead::withoutGlobalScopes()->where('company_id', $company->id)->whereIn('property_id', $listingIds)->update(['project_id' => $project->id]);
            Inquiry::withoutGlobalScopes()->where('company_id', $company->id)->whereIn('property_id', $listingIds)->update(['project_id' => $project->id]);

            // The rest of the record follows its lead, so every module shows the same project.
            $leadIds = Lead::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('project_id', $project->id)
                ->pluck('id');

            $customerIds = Lead::withoutGlobalScopes()
                ->whereIn('id', $leadIds)
                ->whereNotNull('customer_id')
                ->pluck('customer_id');

            Customer::withoutGlobalScopes()->whereIn('id', $customerIds)->update(['project_id' => $project->id]);

            FollowUp::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where(fn ($q) => $q->whereIn('lead_id', $leadIds)->orWhereIn('customer_id', $customerIds))
                ->update(['project_id' => $project->id]);

            Task::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where(fn ($q) => $q->whereIn('lead_id', $leadIds)->orWhereIn('property_id', $listingIds))
                ->update(['project_id' => $project->id]);

            $this->addUnits($project, $owner, $generate, $unitType, $price, $area, $bedrooms);
        }
    }

    /**
     * One card per unit, priced and sized, with a few already taken so the
     * booked and sold views are not empty. Does nothing if units already exist.
     */
    private function addUnits(Project $project, User $owner, GenerateUnits $generate, PropertyType $unitType, int $price, int $area, int $bedrooms): void
    {
        $units = fn () => Property::withoutGlobalScopes()->where('project_id', $project->id)->whereNotNull('unit_number');

        if ($units()->exists() || $project->total_units < 1) {
            return;
        }

        $generate->handle($project, ['unit_type' => $unitType->value, 'unit_count' => $project->total_units], $owner);

        $units()->update([
            'price' => $price * 100,
            'area' => $area,
            'area_sq_ft' => $area,
            'bedrooms' => $bedrooms,
        ]);

        // A couple of units carry the builder's own numbering, as a real project would.
        $units()->where('unit_number', '1')->update(['unit_number' => 'A-101', 'name' => $unitType->label().' A-101']);
        $units()->where('unit_number', '2')->update(['unit_number' => 'A-102', 'name' => $unitType->label().' A-102']);

        $buyers = Customer::withoutGlobalScopes()
            ->where('company_id', $project->company_id)
            ->whereIn('type', [CustomerType::Buyer->value, CustomerType::Investor->value])
            ->orderBy('id')
            ->limit(4)
            ->pluck('id')
            ->all();

        $taken = [
            ['A-101', PropertyStatus::Sold],
            ['A-102', PropertyStatus::Booked],
            ['5', PropertyStatus::Sold],
            ['8', PropertyStatus::Booked],
        ];

        foreach ($taken as $i => [$number, $status]) {
            $units()->where('unit_number', $number)->update([
                'status' => $status->value,
                'deal_customer_id' => $buyers[$i] ?? null,
                'deal_at' => now()->subDays(7 * ($i + 1)),
            ]);
        }
    }
}
