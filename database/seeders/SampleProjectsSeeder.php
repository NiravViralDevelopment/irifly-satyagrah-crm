<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Adds the sample projects to an existing group and files its sample listings,
 * leads and inquiries under them:
 *
 *   php artisan db:seed --class=SampleProjectsSeeder
 *
 * Uses the group of test@example.com, or of SAMPLE_OWNER_EMAIL in .env.
 */
class SampleProjectsSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) (getenv('SAMPLE_OWNER_EMAIL') ?: 'test@example.com');
        $owner = User::where('email', $email)->first();

        if ($owner === null || $owner->company === null) {
            throw new RuntimeException("No group found for {$email}. Log in once as that user, or set SAMPLE_OWNER_EMAIL in .env.");
        }

        $this->call(ProjectSeeder::class, parameters: ['company' => $owner->company, 'owner' => $owner]);
        $this->command?->info('Sample projects added to '.$owner->company->name.'.');
    }
}
