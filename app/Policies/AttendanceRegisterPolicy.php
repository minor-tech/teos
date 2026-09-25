<?php

// app/Policies/AttendanceRegisterPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who marks a class's register: its class teacher, and any teacher who teaches that class (to mark
 * or correct it); the class's owner (teacher mode); and a claimed school's admin. Another school's
 * class answers 404. Used as Gate::authorize('mark', [AttendanceRegister::class, $class]).
 */
class AttendanceRegisterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->school_id !== null && $user->checkPermissionTo(Permission::AttendanceMark->value);
    }

    public function mark(User $user, SchoolClass $class): Response
    {
        if ($class->school_id !== $user->school_id) {
            return Response::denyAsNotFound();
        }

        if (! $this->viewAny($user)) {
            return Response::deny();
        }

        $allowed = $class->owner_id === $user->id
            || $class->class_teacher_id === $user->id
            || SchoolClassPolicy::managesSchoolClasses($user)
            || TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->where('teacher_id', $user->id)->exists();

        return $allowed ? Response::allow() : Response::deny();
    }
}
