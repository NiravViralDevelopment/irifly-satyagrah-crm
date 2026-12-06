<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Company;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Skyline', 'Lakeview', 'Palm', 'Green', 'Silver']).' '.fake()->randomElement(['Heights', 'Towers', 'Residency', 'Villas', 'Enclave']),
            'type' => ProjectType::Residential,
            'status' => ProjectStatus::UnderConstruction,
            'city' => 'Pune',
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (): array => ['company_id' => $company->id]);
    }
}
