<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Same rules as leads: owners, admins and managers work with every sale in
 * their group; sales agents with sales assigned to them or added by them.
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $this->sameCompany($user, $booking)
            && $booking->isInProjectsOf($user)
            && ($user->canManageLeads() || $booking->assigned_to === $user->id || $booking->created_by === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null;
    }

    public function update(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    /** Cancelling a sale frees the unit, so it stays with managers. */
    public function cancel(User $user, Booking $booking): bool
    {
        return $this->sameCompany($user, $booking) && $booking->isInProjectsOf($user) && $user->canManageLeads();
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $this->cancel($user, $booking);
    }

    public function manage(User $user): bool
    {
        return $user->company_id !== null && $user->canManageLeads();
    }

    private function sameCompany(User $user, Booking $booking): bool
    {
        return $user->company_id !== null && $booking->company_id === $user->company_id;
    }
}
