<?php

namespace App\Console\Commands;

use App\Enums\FollowUpStatus;
use App\Enums\GroupStatus;
use App\Enums\Module;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\User;
use App\Notifications\FollowUpDigest;
use Illuminate\Console\Command;

/**
 * Runs every morning (routes/console.php): emails each person their follow-ups
 * due today and the overdue ones, in groups whose plan includes follow-ups.
 */
class SendFollowUpDigest extends Command
{
    /** @var string */
    protected $signature = 'irifly:follow-up-digest';

    /** @var string */
    protected $description = 'Email each person their follow-ups for today and the overdue ones';

    public function handle(): int
    {
        $sent = 0;

        Company::query()
            ->whereIn('status', [GroupStatus::Trial->value, GroupStatus::Active->value])
            ->with('plan')
            ->chunkById(100, function ($companies) use (&$sent): void {
                foreach ($companies as $company) {
                    if (! $company->subscription()->allowsAccess() || ! $company->hasModule(Module::FollowUps)) {
                        continue;
                    }

                    $timezone = $company->timezone ?: 'Asia/Kolkata';
                    $due = FollowUp::withoutGlobalScopes()
                        ->where('company_id', $company->id)
                        ->where('status', FollowUpStatus::Pending)
                        ->whereNotNull('assigned_to')
                        ->where('due_at', '<=', now($timezone)->endOfDay()->utc())
                        ->withLiveSubject()
                        ->with(['lead', 'customer', 'inquiry'])
                        ->orderBy('due_at')
                        ->get()
                        ->groupBy('assigned_to');

                    if ($due->isEmpty()) {
                        continue;
                    }

                    User::query()
                        ->where('company_id', $company->id)
                        ->where('is_active', true)
                        ->whereIn('id', $due->keys())
                        ->get()
                        ->each(function (User $user) use ($due, $timezone, &$sent): void {
                            $user->notify(new FollowUpDigest($due[$user->id], $timezone));
                            $sent++;
                        });
                }
            });

        $this->info("Sent {$sent} follow-up ".($sent === 1 ? 'email' : 'emails').'.');

        return self::SUCCESS;
    }
}
