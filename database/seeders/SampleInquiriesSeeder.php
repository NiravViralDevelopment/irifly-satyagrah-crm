<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Adds sample inquiries to an existing company without touching other data:
 *
 *   php artisan db:seed --class=SampleInquiriesSeeder
 *
 * Run SampleCustomersSeeder and SamplePropertiesSeeder first so some inquiries
 * link to sample customers and listings. Running it again adds nothing new.
 */
class SampleInquiriesSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) (getenv('SAMPLE_OWNER_EMAIL') ?: 'test@example.com');
        $owner = User::where('email', $email)->first();

        if ($owner === null || $owner->company === null) {
            throw new RuntimeException("No company found for {$email}. Log in once as that user, or set SAMPLE_OWNER_EMAIL in .env.");
        }

        $agents = User::query()->where('company_id', $owner->company_id)->where('is_active', true)
            ->where('role', UserRole::Agent->value)->get()->all();

        $this->call(InquirySeeder::class, parameters: ['company' => $owner->company, 'owner' => $owner, 'agents' => $agents]);

        $this->command?->info('Sample inquiries added to '.$owner->company->name.'.');
    }
}
