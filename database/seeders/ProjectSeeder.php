<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Company;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Project;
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
    /** name, type, stage, locality, city, units, RERA */
    private const PROJECTS = [
        ['Skyline Heights', ProjectType::Residential, ProjectStatus::ReadyToMove, 'Andheri West', 'Mumbai', 88, 'P51800023001'],
        ['Lakeview Towers', ProjectType::Residential, ProjectStatus::UnderConstruction, 'Powai', 'Mumbai', 120, 'P51800023045'],
        ['Palm Grove', ProjectType::Villas, ProjectStatus::UnderConstruction, 'Lonavala', 'Pune', 24, 'P52100031120'],
    ];

    public function run(Company $company, User $owner): void
    {
        foreach (self::PROJECTS as [$name, $type, $status, $locality, $city, $units, $rera]) {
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
        }
    }
}
