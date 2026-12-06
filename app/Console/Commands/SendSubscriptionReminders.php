<?php

namespace App\Console\Commands;

use App\Enums\GroupStatus;
use App\Models\Company;
use App\Notifications\SubscriptionNotice;
use App\Support\Platform;
use Illuminate\Console\Command;

/**
 * Runs every morning (routes/console.php): reminds groups whose trial or paid
 * period ends in the reminder window (and the day before), and tells groups
 * whose period ended yesterday.
 */
class SendSubscriptionReminders extends Command
{
    /** @var string */
    protected $signature = 'irifly:subscription-reminders';

    /** @var string */
    protected $description = 'Email group owners about subscriptions that are ending or have ended';

    public function handle(): int
    {
        $remindIn = [max(1, (int) Platform::get('reminder_days')), 1];
        $sent = 0;

        Company::query()
            ->whereIn('status', [GroupStatus::Trial->value, GroupStatus::Active->value])
            ->with('plan')
            ->chunkById(200, function ($companies) use ($remindIn, &$sent): void {
                foreach ($companies as $company) {
                    $days = $company->subscription()->daysLeft();

                    if ($days === null) {
                        continue;
                    }

                    if (in_array($days, $remindIn, true)) {
                        SubscriptionNotice::sendToGroup($company, SubscriptionNotice::RENEWAL_DUE);
                        $sent++;
                    } elseif ($days === -1) {
                        SubscriptionNotice::sendToGroup($company, SubscriptionNotice::EXPIRED);
                        $sent++;
                    }
                }
            });

        $this->info("Sent {$sent} subscription ".($sent === 1 ? 'reminder' : 'reminders').'.');

        return self::SUCCESS;
    }
}
