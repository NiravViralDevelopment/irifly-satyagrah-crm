<?php

namespace App\Policies;

use App\Enums\ExpenseStatus;
use App\Models\Expense;
use App\Models\User;

/**
 * Managers and above see, approve and change every expense. Sales agents see
 * their own claims and can change them until a manager has approved them.
 */
class ExpensePolicy
{
    public function view(User $user, Expense $expense): bool
    {
        return $user->company_id !== null
            && $expense->company_id === $user->company_id
            && $expense->isInProjectsOf($user)
            && ($user->canManageLeads() || $expense->created_by === $user->id);
    }

    public function update(User $user, Expense $expense): bool
    {
        if (! $this->view($user, $expense)) {
            return false;
        }

        return $user->canManageLeads() || $expense->status !== ExpenseStatus::Approved;
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->update($user, $expense);
    }

    public function review(User $user, Expense $expense): bool
    {
        return $this->view($user, $expense) && $user->canManageLeads();
    }
}
