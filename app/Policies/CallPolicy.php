<?php

namespace App\Policies;

use App\Models\Call;
use App\Models\User;

/**
 * Managers and above hear every call in their group. Sales agents hear the
 * calls they were on, and calls about the leads and customers they look after.
 * Recordings and transcripts follow the same rule.
 */
class CallPolicy
{
    public function view(User $user, Call $call): bool
    {
        if ($user->company_id === null || $call->company_id !== $user->company_id || ! $call->isInProjectsOf($user)) {
            return false;
        }

        return $user->canManageLeads()
            || $call->user_id === $user->id
            || ($call->lead_id !== null && $call->lead?->assigned_to === $user->id)
            || ($call->customer_id !== null && $call->customer?->assigned_to === $user->id);
    }

    /** Adding remarks to a call: the person on it, or a manager. */
    public function update(User $user, Call $call): bool
    {
        return $this->view($user, $call) && ($user->canManageLeads() || $call->user_id === $user->id);
    }
}
