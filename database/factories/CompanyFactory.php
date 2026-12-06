<?php

namespace Database\Factories;

use App\Enums\BillingCycle;
use App\Enums\GroupStatus;
use App\Models\Company;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A paying group on the Starter plan with a month left, unless a state says otherwise.
 *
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
            'plan_id' => fn (): ?int => Plan::query()->where('code', 'starter')->value('id'),
            'billing_cycle' => BillingCycle::Monthly,
            'status' => GroupStatus::Active,
            'timezone' => 'Asia/Kolkata',
            'trial_ends_at' => null,
            'current_period_ends_at' => now()->addDays(30),
        ];
    }

    public function onPlan(string $code): static
    {
        return $this->state(fn (): array => ['plan_id' => Plan::query()->where('code', $code)->value('id')]);
    }
}
