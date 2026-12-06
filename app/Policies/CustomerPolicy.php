<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/**
 * Same rules as leads: owners, admins and managers work with every customer in
 * their company; sales agents with customers assigned to them or created by them.
 */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->sameCompany($user, $customer)
            && ($user->canManageLeads() || $customer->assigned_to === $user->id || $customer->created_by === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->sameCompany($user, $customer) && $user->canManageLeads();
    }

    /** Assigning, bulk actions, import and export. */
    public function manage(User $user): bool
    {
        return $user->company_id !== null && $user->canManageLeads();
    }

    private function sameCompany(User $user, Customer $customer): bool
    {
        return $user->company_id !== null && $customer->company_id === $user->company_id;
    }
}
