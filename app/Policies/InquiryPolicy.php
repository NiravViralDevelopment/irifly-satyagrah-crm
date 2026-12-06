<?php

namespace App\Policies;

use App\Models\Inquiry;
use App\Models\User;

/**
 * Same rules as leads: owners, admins and managers work with every inquiry in
 * their company; sales agents with inquiries assigned to them or added by them.
 */
class InquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $this->sameCompany($user, $inquiry)
            && $inquiry->isInProjectsOf($user)
            && ($user->canManageLeads() || $inquiry->assigned_to === $user->id || $inquiry->created_by === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function update(User $user, Inquiry $inquiry): bool
    {
        return $this->view($user, $inquiry);
    }

    public function delete(User $user, Inquiry $inquiry): bool
    {
        return $this->sameCompany($user, $inquiry) && $user->canManageLeads();
    }

    public function manage(User $user): bool
    {
        return $user->company_id !== null && $user->canManageLeads();
    }

    private function sameCompany(User $user, Inquiry $inquiry): bool
    {
        return $user->company_id !== null && $inquiry->company_id === $user->company_id;
    }
}
