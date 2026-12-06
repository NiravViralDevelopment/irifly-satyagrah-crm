<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * A sample company with a small team and realistic leads, for local development.
     *
     * Logins (password "password" for all):
     * test@example.com (owner), arjun@example.com, sneha@example.com, vikram@example.com (agents),
     * admin@example.com (platform console), owner@bhavya.example and owner@harihar.example.
     */
    public function run(): void
    {
        $company = Company::factory()->onPlan('business')->create([
            'name' => 'Skyline Realty',
            'slug' => 'skyline-realty',
            'email' => 'hello@skylinerealty.example',
            'city' => 'Mumbai',
        ]);

        $owner = User::factory()->inCompany($company, UserRole::Owner)->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $agents = collect([
            ['Arjun Kapoor', 'arjun@example.com'],
            ['Sneha Rao', 'sneha@example.com'],
            ['Vikram Malhotra', 'vikram@example.com'],
        ])->map(fn (array $a): User => User::factory()->inCompany($company, UserRole::Agent)->create([
            'name' => $a[0],
            'email' => $a[1],
        ]));

        $sample = ['company' => $company, 'owner' => $owner, 'agents' => $agents->all()];
        $this->call(LeadSeeder::class, parameters: $sample);
        $this->call(CustomerSeeder::class, parameters: $sample);
        $this->call(PropertySeeder::class, parameters: $sample);
        $this->call(InquirySeeder::class, parameters: $sample);
        $this->call(ProjectSeeder::class, parameters: ['company' => $company, 'owner' => $owner]);
        $this->call(FollowUpSeeder::class, parameters: ['company' => $company, 'owner' => $owner]);
        $this->call(PlatformSeeder::class);
    }
}
