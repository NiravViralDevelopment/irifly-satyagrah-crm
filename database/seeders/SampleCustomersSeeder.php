<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Adds sample customers to an existing company without touching other data:
 *
 *   php artisan db:seed --class=SampleCustomersSeeder
 *
 * Uses the company of test@example.com, or the email in SAMPLE_OWNER_EMAIL.
 * Running it again adds nothing new.
 */
class SampleCustomersSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) (getenv('SAMPLE_OWNER_EMAIL') ?: 'test@example.com');
        $owner = User::where('email', $email)->first();

        if ($owner === null || $owner->company === null) {
            throw new RuntimeException("No company found for {$email}. Log in once as that user, or set SAMPLE_OWNER_EMAIL in .env.");
        }

        $agents = User::query()
            ->where('company_id', $owner->company_id)
            ->where('is_active', true)
            ->where('role', UserRole::Agent->value)
            ->get()
            ->all();

        $this->call(CustomerSeeder::class, parameters: [
            'company' => $owner->company,
            'owner' => $owner,
            'agents' => $agents === [] ? [$owner] : $agents,
        ]);

        $this->command?->info('Sample customers added to '.$owner->company->name.'.');
    }
}
