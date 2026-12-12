<?php

namespace Database\Seeders;

use App\Actions\Platform\CreateGroup;
use App\Actions\Projects\GenerateUnits;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\PropertyStatus;
use App\Models\Company;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * For local development only: a platform admin and two sample groups shaped
 * like real customers, each with its owner, projects and first payment.
 *
 * Logins (password "password"): admin@example.com (platform console),
 * owner@bhavya.example and owner@harihar.example (group owners).
 */
class PlatformSeeder extends Seeder
{
    public function run(CreateGroup $create, GenerateUnits $units): void
    {
        $admin = User::query()->firstOrNew(['email' => 'admin@example.com']);
        $admin->forceFill([
            'name' => 'Platform Admin',
            'password' => 'password',
            'is_super_admin' => true,
            'is_active' => true,
            'company_id' => null,
            'email_verified_at' => now(),
        ])->save();

        $groups = [
            ['Bhavya Group', 'business', 'Ahmedabad', 'Bhavya Shah', 'owner@bhavya.example', [
                ['Bhavya Villa', ProjectType::Villas, ProjectStatus::UnderConstruction, 'Bopal'],
                ['Bhavya Bungalows', ProjectType::Villas, ProjectStatus::ReadyToMove, 'Shela'],
            ]],
            ['Harihar Developers', 'starter', 'Surat', 'Harish Patel', 'owner@harihar.example', [
                ['Harihar Residency', ProjectType::Residential, ProjectStatus::Planning, 'Vesu'],
            ]],
        ];

        foreach ($groups as [$name, $planCode, $city, $ownerName, $email, $projects]) {
            if (Company::query()->where('name', $name)->exists()) {
                continue;
            }

            $plan = Plan::query()->where('code', $planCode)->firstOrFail();

            ['company' => $company, 'owner' => $owner] = $create->handle([
                'name' => $name,
                'city' => $city,
                'contact_name' => $ownerName,
                'plan_id' => $plan->id,
                'billing_cycle' => 'monthly',
                'starts_on' => now()->subDays(20)->toDateString(),
                'periods' => 1,
                'owner_name' => $ownerName,
                'owner_email' => $email,
                'owner_password' => 'password',
                'record_payment' => true,
                'payment_amount' => $plan->monthly_price,
                'payment_method' => 'cash',
                'paid_on' => now()->subDays(20)->toDateString(),
            ], $admin);

            foreach ($projects as [$projectName, $type, $status, $locality]) {
                $project = new Project(['name' => $projectName, 'type' => $type, 'status' => $status, 'locality' => $locality, 'city' => $city]);
                $project->company_id = $company->id;
                $project->created_by = $owner->id;
                $project->save();

                // Bhavya Villa gets its 12 villas as cards, a few already booked or sold.
                if ($projectName === 'Bhavya Villa') {
                    $units->handle($project, ['unit_type' => 'villa', 'unit_count' => 12], $owner);

                    $villas = fn () => Property::withoutGlobalScopes()->where('project_id', $project->id);
                    $villas()->update(['price' => 1_45_00_000 * 100, 'area' => 2400, 'area_sq_ft' => 2400, 'bedrooms' => 4]);
                    // Two villas carry the builder's own numbers, as an example.
                    $villas()->where('unit_number', '1')->update(['unit_number' => 'B-101', 'name' => 'Villa B-101']);
                    $villas()->where('unit_number', '2')->update(['unit_number' => 'B-102', 'name' => 'Villa B-102']);
                    $villas()->whereIn('unit_number', ['B-102', '5'])->update(['status' => PropertyStatus::Booked->value]);
                    $villas()->whereIn('unit_number', ['B-101', '8'])->update(['status' => PropertyStatus::Sold->value]);
                }
            }
        }
    }
}
