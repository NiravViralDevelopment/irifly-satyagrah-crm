<?php

namespace Database\Factories;

use App\Enums\AreaUnit;
use App\Enums\ListingType;
use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Company;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    public function definition(): array
    {
        $area = fake()->numberBetween(450, 2400);

        return [
            'company_id' => Company::factory(),
            'reference' => 'P-'.fake()->unique()->numerify('9###'),
            'name' => fake()->randomElement(['Skyline Heights', 'Palm Grove', 'Lakeview Towers', 'Green Acres']).' '.fake()->numberBetween(101, 2404),
            'listing_type' => ListingType::Sell,
            'property_category' => PropertyCategory::Residential,
            'property_type' => PropertyType::Flat,
            'status' => PropertyStatus::Available,
            'price' => fake()->numberBetween(60, 300) * 1_00_000 * 100,
            'area' => $area,
            'area_unit' => AreaUnit::SqFt,
            'area_sq_ft' => $area,
            'bedrooms' => fake()->numberBetween(1, 4),
            'locality' => fake()->randomElement(['Andheri West', 'Powai', 'Baner', 'Whitefield']),
            'city' => 'Mumbai',
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (): array => ['company_id' => $company->id]);
    }
}
