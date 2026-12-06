<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

/**
 * Listings are the company's shared stock: everyone in the company can see
 * and offer every listing. Owners, admins and managers change any listing;
 * sales agents change the listings they manage or added.
 */
class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, Property $property): bool
    {
        return $this->sameCompany($user, $property) && $property->isInProjectsOf($user);
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function update(User $user, Property $property): bool
    {
        return $this->view($user, $property)
            && ($user->canManageLeads() || $property->assigned_to === $user->id || $property->created_by === $user->id);
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->sameCompany($user, $property) && $user->canManageLeads();
    }

    /** Assigning listing agents, bulk actions, import and export. */
    public function manage(User $user): bool
    {
        return $user->company_id !== null && $user->canManageLeads();
    }

    private function sameCompany(User $user, Property $property): bool
    {
        return $user->company_id !== null && $property->company_id === $user->company_id;
    }
}
