<?php

namespace App\Actions\Team;

use App\Actions\Leads\AssignLead;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class DeactivateUser
{
    public function __construct(private AssignLead $assign) {}

    /**
     * Turn an account off. Their open leads move to $handOverTo, or become unassigned.
     * Closed leads (converted or lost) keep their agent, so reports stay true.
     *
     * @return int Number of open leads handed over
     */
    public function handle(User $user, ?User $handOverTo, User $by): int
    {
        if ($handOverTo !== null && ($handOverTo->company_id !== $user->company_id || ! $handOverTo->is_active || $handOverTo->is($user))) {
            throw new InvalidArgumentException('Leads can only be handed to another active person in the same company.');
        }

        return DB::transaction(function () use ($user, $handOverTo, $by): int {
            $user->forceFill(['is_active' => false])->save();

            $moved = 0;
            Lead::query()
                ->where('company_id', $user->company_id)
                ->where('assigned_to', $user->id)
                ->whereNotIn('status', [LeadStatus::Converted->value, LeadStatus::Lost->value])
                ->chunkById(200, function ($leads) use ($handOverTo, $by, &$moved): void {
                    foreach ($leads as $lead) {
                        $this->assign->handle($lead, $handOverTo, $by);
                        $moved++;
                    }
                });

            // Sign them out everywhere. Other session drivers are covered by EnsureUserHasCompany.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            return $moved;
        });
    }
}
