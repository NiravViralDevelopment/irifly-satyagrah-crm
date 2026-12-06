<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' Realty';

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'email' => fake()->companyEmail(),
            'city' => fake()->randomElement(['Mumbai', 'Pune', 'Bengaluru', 'Hyderabad', 'Ahmedabad']),
            'plan' => 'starter',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
            'trial_ends_at' => null,
        ];
    }
}
