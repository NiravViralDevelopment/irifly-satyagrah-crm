<?php

namespace App\Policies;

use App\Models\SiteVisit;
use App\Models\User;

/**
 * Managers and above work with every site visit in their group; sales agents
 * with the ones they take or set up.
 */
class SiteVisitPolicy
{
    public function view(User $user, SiteVisit $visit): bool
    {
        return $user->company_id !== null
            && $visit->company_id === $user->company_id
            && $visit->isInProjectsOf($user)
            && ($user->canManageLeads() || $visit->assigned_to === $user->id || $visit->created_by === $user->id);
    }

    public function update(User $user, SiteVisit $visit): bool
    {
        return $this->view($user, $visit);
    }
}
