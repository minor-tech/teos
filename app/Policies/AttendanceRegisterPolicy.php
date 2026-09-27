<?php

// app/Policies/AttendanceRegisterPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who sees and marks a register (App\Support\Attendance\Register):
 * - a learning area's register: the teacher of that learning area in that class;
 * - the Class register: the class teacher (the class's owner when it has none);
 * - either: a claimed school's admin, and in teacher mode the teacher who owns the class.
 * Another teacher's learning-area register is refused; another school's class answers 404.
 * Used as Gate::authorize('mark', [AttendanceRegister::class, $class, $area]).
 */
class AttendanceRegisterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->school_id !== null && $user->checkPermissionTo(Permission::AttendanceMark->value);
    }

    public function mark(User $user, SchoolClass $class, ?LearningArea $area = null): Response
    {
        if ($class->school_id !== $user->school_id) {
            return Response::denyAsNotFound();
        }

        if (! $this->viewAny($user)) {
            return Response::deny();
        }

        if (SchoolClassPolicy::managesSchoolClasses($user) || ($class->owner_id === $user->id && $user->school?->is_personal)) {
            return Response::allow();
        }

        $allowed = $area === null
            ? ($class->class_teacher_id ?? $class->owner_id) === $user->id
            : TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->where('learning_area_id', $area->id)->where('teacher_id', $user->id)->exists();

        return $allowed ? Response::allow() : Response::deny();
    }
}
