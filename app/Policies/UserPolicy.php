<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Who may manage the people in a company.
 * Owners, admins and managers see the team; owners and admins change it.
 * Nobody changes their own role or turns themselves off, admins cannot touch
 * the owner or other admins, and nobody reaches another company's people.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->company_id !== null && $actor->canManageLeads();
    }

    public function create(User $actor): bool
    {
        return $actor->company_id !== null && $actor->canManageTeam();
    }

    public function update(User $actor, User $target): bool
    {
        if ($actor->company_id === null || $actor->company_id !== $target->company_id) {
            return false;
        }

        if (! $actor->canManageTeam() || $actor->is($target) || $target->role === UserRole::Owner) {
            return false;
        }

        return $actor->role === UserRole::Owner || $target->role !== UserRole::Admin;
    }
}
