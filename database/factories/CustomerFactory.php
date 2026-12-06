<?php

namespace Database\Factories;

use App\Enums\CustomerType;
use App\Enums\LeadSource;
use App\Enums\PreferredContact;
use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'type' => fake()->randomElement(CustomerType::cases()),
            'name' => fake()->name(),
            'mobile' => '+91'.fake()->unique()->numerify(fake()->randomElement(['98', '99', '97', '90', '88', '70']).'########'),
            'email' => fake()->boolean(70) ? fake()->unique()->safeEmail() : null,
            'preferred_contact' => PreferredContact::Call,
            'city' => fake()->randomElement(['Mumbai', 'Pune', 'Bengaluru', 'Hyderabad', 'Thane', null]),
            'source' => fake()->randomElement(LeadSource::cases()),
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (): array => ['company_id' => $company->id]);
    }

    public function type(CustomerType $type): static
    {
        return $this->state(fn (): array => ['type' => $type]);
    }
}
