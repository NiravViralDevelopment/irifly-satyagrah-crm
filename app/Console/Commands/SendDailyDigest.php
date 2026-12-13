<?php

namespace App\Console\Commands;

use App\Actions\Leads\LeadPriorities;
use App\Enums\FollowUpStatus;
use App\Enums\GroupStatus;
use App\Enums\Module;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DailyDigest;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Runs every morning (routes/console.php): emails each person the follow-ups
 * and tasks due today plus the overdue ones, for the modules in their plan,
 * and the leads that need them most today (LeadPriorities).
 */
class SendDailyDigest extends Command
{
    /** @var string */
    protected $signature = 'irifly:daily-digest';

    /** @var string */
    protected $description = 'Email each person their follow-ups and tasks for today and the overdue ones';

    public function handle(): int
    {
        $sent = 0;

        Company::query()
            ->where('status', GroupStatus::Active->value)
            ->with('plan')
            ->chunkById(100, function ($companies) use (&$sent): void {
                foreach ($companies as $company) {
                    if (! $company->subscription()->allowsAccess()) {
                        continue;
                    }

                    $timezone = $company->timezone ?: 'Asia/Kolkata';
                    $endOfToday = now($timezone)->endOfDay()->utc();

                    $followUps = $company->hasModule(Module::FollowUps)
                        ? FollowUp::withoutGlobalScopes()->where('company_id', $company->id)
                            ->where('status', FollowUpStatus::Pending)->whereNotNull('assigned_to')
                            ->where('due_at', '<=', $endOfToday)->withLiveSubject()
                            ->with(['lead', 'customer', 'inquiry'])->orderBy('due_at')->get()->groupBy('assigned_to')
                        : new Collection;

                    $tasks = $company->hasModule(Module::Tasks)
                        ? Task::withoutGlobalScopes()->where('company_id', $company->id)->whereNull('deleted_at')
                            ->open()->whereNotNull('assigned_to')->whereNotNull('due_at')
                            ->where('due_at', '<=', $endOfToday)->orderBy('due_at')->get()->groupBy('assigned_to')
                        : new Collection;

                    /** @var Collection<int, list<array{lead: Lead, score: int, kind: string, reason: string, step: string}>> $priorities */
                    $priorities = new Collection;

                    if ($company->hasModule(Module::Leads)) {
                        $now = CarbonImmutable::now();

                        foreach (User::query()->where('company_id', $company->id)->where('is_active', true)->pluck('id') as $userId) {
                            $list = LeadPriorities::forUser($company->id, (int) $userId, null, $now, $timezone, DailyDigest::PRIORITY_LIMIT);

                            if ($list !== []) {
                                $priorities->put((int) $userId, $list);
                            }
                        }
                    }

                    $people = $followUps->keys()->merge($tasks->keys())->merge($priorities->keys())->unique();

                    if ($people->isEmpty()) {
                        continue;
                    }

                    User::query()->where('company_id', $company->id)->where('is_active', true)->whereIn('id', $people)->get()
                        ->each(function (User $user) use ($followUps, $tasks, $priorities, $timezone, &$sent): void {
                            $user->notify(new DailyDigest(
                                $followUps->get($user->id, new Collection),
                                $tasks->get($user->id, new Collection),
                                $timezone,
                                $priorities->get($user->id, []),
                            ));
                            $sent++;
                        });
                }
            });

        $this->info("Sent {$sent} morning ".($sent === 1 ? 'email' : 'emails').'.');

        return self::SUCCESS;
    }
}
