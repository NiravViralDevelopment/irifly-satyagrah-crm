<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Adds sample follow-ups to an existing group: done ones with outcomes and
 * some with customers:
 *
 *   php artisan db:seed --class=SampleFollowUpsSeeder
 *
 * Uses the group of test@example.com, or of SAMPLE_OWNER_EMAIL in .env.
 */
class SampleFollowUpsSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) (getenv('SAMPLE_OWNER_EMAIL') ?: 'test@example.com');
        $owner = User::where('email', $email)->first();

        if ($owner === null || $owner->company === null) {
            throw new RuntimeException("No group found for {$email}. Log in once as that user, or set SAMPLE_OWNER_EMAIL in .env.");
        }

        $this->call(FollowUpSeeder::class, parameters: ['company' => $owner->company, 'owner' => $owner]);
        $this->command?->info('Sample follow-ups added to '.$owner->company->name.'.');
    }
}
