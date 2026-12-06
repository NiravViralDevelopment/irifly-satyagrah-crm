<?php

namespace Database\Factories;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PropertyCategory;
use App\Models\Company;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        $from = fake()->numberBetween(30, 300) * 1_00_000; // rupees, in lakhs

        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'mobile' => '+91'.fake()->unique()->numerify(fake()->randomElement(['98', '99', '97', '90', '88', '70']).'########'),
            'email' => fake()->boolean(70) ? fake()->unique()->safeEmail() : null,
            'interested_property' => fake()->randomElement(['2 BHK flat', '3 BHK flat', 'Villa', 'Office space', 'Shop', 'Residential plot', null]),
            'budget_from' => $from * 100,
            'budget_to' => ($from + fake()->numberBetween(10, 50) * 1_00_000) * 100,
            'preferred_location' => fake()->randomElement(['Andheri West', 'Powai', 'Thane West', 'Baner', 'Whitefield', 'Gachibowli', null]),
            'property_category' => fake()->randomElement(PropertyCategory::cases()),
            'source' => fake()->randomElement(LeadSource::cases()),
            'status' => LeadStatus::New,
            'next_follow_up_at' => null,
            'notes' => null,
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (): array => ['company_id' => $company->id]);
    }

    public function status(LeadStatus $status): static
    {
        return $this->state(fn (): array => [
            'status' => $status,
            'converted_at' => $status === LeadStatus::Converted ? now() : null,
            'lost_reason' => $status === LeadStatus::Lost ? 'Bought elsewhere' : null,
        ]);
    }
}
