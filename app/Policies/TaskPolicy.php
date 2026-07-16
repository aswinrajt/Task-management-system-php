<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        if ($user->role->isAdmin()) {
            return true;
        }

        return $task->isOwnedBy($user) || $task->isAssignedTo($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Task $task): bool
    {
        if ($user->role->isAdmin()) {
            return true;
        }

        if ($user->role->isHead()) {
            return $task->isOwnedBy($user);
        }

        return $task->isOwnedBy($user) || $task->isAssignedTo($user);
    }

    public function updateStatus(User $user, Task $task): bool
    {
        if ($user->role->isAdmin()) {
            return true;
        }

        if ($user->role->isHead()) {
            return $task->isOwnedBy($user);
        }

        return $task->isAssignedTo($user) || $task->isOwnedBy($user);
    }

    public function assignUsers(User $user, Task $task): bool
    {
        if ($user->role->isAdmin()) {
            return true;
        }

        if ($user->role->isHead()) {
            return $task->isOwnedBy($user);
        }

        return false;
    }

    public function archive(User $user, Task $task): bool
    {
        if ($user->role->isAdmin()) {
            return true;
        }

        return $task->isOwnedBy($user);
    }

    public function restore(User $user, Task $task): bool
    {
        return $this->archive($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        if ($task->assigneeCount() > 1) {
            return false;
        }

        if ($user->role->isAdmin()) {
            return true;
        }

        return $task->isOwnedBy($user);
    }
}
