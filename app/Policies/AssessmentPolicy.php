<?php

// app/Policies/AssessmentPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Assessment;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use Illuminate\Auth\Access\Response;

/**
 * Who records a class's results in a learning area: the teacher who teaches it there (a teaching
 * assignment), the class's owner (teacher mode) and a claimed school's admin. Another school's
 * assessment answers 404.
 */
class AssessmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->school_id !== null && $user->checkPermissionTo(Permission::AssessmentsManage->value);
    }

    public function create(User $user, SchoolClass $class, LearningArea $area): Response
    {
        if ($class->school_id !== $user->school_id || $area->school_id !== $user->school_id) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($user) && self::teaches($user, $class, $area) ? Response::allow() : Response::deny();
    }

    public function update(User $user, Assessment $assessment): Response
    {
        if ($assessment->school_id !== $user->school_id) {
            return Response::denyAsNotFound();
        }

        $class = SchoolClass::acrossSchools()->find($assessment->school_class_id);
        $area = LearningArea::acrossSchools()->find($assessment->learning_area_id);

        return $this->viewAny($user) && $class && $area && self::teaches($user, $class, $area) ? Response::allow() : Response::deny();
    }

    public function delete(User $user, Assessment $assessment): Response
    {
        return $this->update($user, $assessment);
    }

    /**
     * A learner's progress: who owns the learner, a claimed school's admin, or whoever owns, is class
     * teacher of, or teaches the learner's current class.
     */
    public function viewProgress(User $user, Learner $learner): Response
    {
        if ($learner->school_id !== $user->school_id) {
            return Response::denyAsNotFound();
        }

        if (! $this->viewAny($user)) {
            return Response::deny();
        }

        $current = $learner->currentClass;
        $allowed = $learner->owner_id === $user->id
            || SchoolClassPolicy::managesSchoolClasses($user)
            || ($current !== null && ClassRoll::classesFor($user, $current->year)->whereKey($current->school_class_id)->exists());

        return $allowed ? Response::allow() : Response::deny();
    }

    public static function teaches(User $user, SchoolClass $class, LearningArea $area): bool
    {
        return $class->owner_id === $user->id
            || SchoolClassPolicy::managesSchoolClasses($user)
            || TeachingAssignment::acrossSchools()
                ->where('school_class_id', $class->id)
                ->where('learning_area_id', $area->id)
                ->where('teacher_id', $user->id)
                ->exists();
    }
}
