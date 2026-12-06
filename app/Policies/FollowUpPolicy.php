<?php

namespace App\Policies;

use App\Models\FollowUp;
use App\Models\User;

/**
 * Managers and above work with every follow-up in their group; sales agents
 * with the ones assigned to them or set by them.
 */
class FollowUpPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, FollowUp $followUp): bool
    {
        return $user->company_id !== null
            && $followUp->company_id === $user->company_id
            && $followUp->isInProjectsOf($user)
            && ($user->canManageLeads() || $followUp->assigned_to === $user->id || $followUp->created_by === $user->id);
    }

    public function update(User $user, FollowUp $followUp): bool
    {
        return $this->view($user, $followUp);
    }
}
