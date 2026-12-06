<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * Managers and above work with every task in their group; sales agents with
 * the ones assigned to them or set by them.
 */
class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $user->company_id !== null
            && $task->company_id === $user->company_id
            && $task->isInProjectsOf($user)
            && ($user->canManageLeads() || $task->assigned_to === $user->id || $task->created_by === $user->id);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    /** The person who set it, or a manager. */
    public function delete(User $user, Task $task): bool
    {
        return $this->view($user, $task) && ($user->canManageLeads() || $task->created_by === $user->id);
    }
}
