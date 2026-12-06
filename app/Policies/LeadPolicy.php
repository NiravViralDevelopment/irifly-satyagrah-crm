<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/**
 * Owners, admins and managers work with every lead in their company.
 * Sales agents work with leads assigned to them or created by them.
 * Nobody ever reaches another company's leads.
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->sameCompany($user, $lead)
            && $lead->isInProjectsOf($user)
            && ($user->canManageLeads() || $lead->assigned_to === $user->id || $lead->created_by === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->view($user, $lead);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $this->sameCompany($user, $lead) && $user->canManageLeads();
    }

    /** Assigning leads to teammates, bulk actions, import and export. */
    public function manage(User $user): bool
    {
        return $user->company_id !== null && $user->canManageLeads();
    }

    private function sameCompany(User $user, Lead $lead): bool
    {
        return $user->company_id !== null && $lead->company_id === $user->company_id;
    }
}
