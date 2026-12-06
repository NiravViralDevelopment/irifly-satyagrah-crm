<?php

namespace Database\Factories;

use App\Enums\InquiryStatus;
use App\Enums\LeadSource;
use App\Models\Company;
use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'reference' => 'INQ-'.fake()->unique()->numerify('9###'),
            'name' => fake()->name(),
            'mobile' => '+91'.fake()->unique()->numerify('97########'),
            'channel' => LeadSource::PropertyPortal,
            'received_at' => now()->subHours(fake()->numberBetween(1, 72)),
            'message' => 'Is this still available?',
            'status' => InquiryStatus::New,
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (): array => ['company_id' => $company->id]);
    }
}
