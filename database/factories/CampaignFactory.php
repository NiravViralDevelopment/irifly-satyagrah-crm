<?php

namespace Database\Factories;

use App\Enums\LeadSource;
use App\Models\Campaign;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->randomElement(['Diwali offer', 'Weekend open house', 'Launch week', 'Monsoon bonanza']).' '.fake()->unique()->numberBetween(1, 9999);

        return [
            'company_id' => Company::factory(),
            'name' => $name,
            'code' => Str::slug($name),
            'source' => fake()->randomElement([LeadSource::Facebook, LeadSource::Instagram, LeadSource::PropertyPortal, LeadSource::Website]),
            'starts_on' => now()->subDays(20)->toDateString(),
            'ends_on' => null,
            'spend' => fake()->numberBetween(10, 200) * 1000_00,
            'is_active' => true,
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (): array => ['company_id' => $company->id]);
    }
}
