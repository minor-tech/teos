<?php

// app/Policies/TaskPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Planner tasks are private: only the teacher who made a task sees or changes it; anyone else is
 * answered 404.
 */
class TaskPolicy
{
    public function create(User $user): bool
    {
        return $user->school_id !== null && $user->checkPermissionTo(Permission::PlannerOwn->value);
    }

    public function update(User $user, Task $task): Response
    {
        return $task->user_id === $user->id && $task->school_id === $user->school_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Task $task): Response
    {
        return $this->update($user, $task);
    }
}
