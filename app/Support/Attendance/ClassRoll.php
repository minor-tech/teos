<?php

// app/Support/Attendance/ClassRoll.php

namespace App\Support\Attendance;

use App\Enums\LearnerStatus;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The learners on a class's register (active learners placed in the class for its year, by name; the register
 * itself lists them by admission number),
 * and the classes whose registers a user keeps.
 */
final class ClassRoll
{
    /**
     * @return Collection<int, Learner>
     */
    public static function learners(SchoolClass $class): Collection
    {
        return Learner::acrossSchools()
            ->where('school_id', $class->school_id)
            ->where('status', LearnerStatus::Active->value)
            ->whereHas('classes', fn (Builder $query) => $query->where('school_class_id', $class->id)->where('year', $class->year))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /**
     * The learners in register order, like the paper register: by admission number (numbers of different
     * lengths in number order: 99 before 100).
     *
     * @return Collection<int, Learner>
     */
    public static function inRegisterOrder(SchoolClass $class): Collection
    {
        return self::learners($class)
            ->sortBy(fn (Learner $learner) => str_pad($learner->admission_number, 30, '0', STR_PAD_LEFT), SORT_NATURAL)
            ->values();
    }

    /**
     * Classes of this year whose register the user can mark: the whole school's for a claimed
     * school's admin, otherwise the ones they own, are class teacher of, or teach.
     *
     * @return Builder<SchoolClass>
     */
    public static function classesFor(User $user, ?int $year = null): Builder
    {
        return SchoolClass::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where('year', $year ?? now()->year)
            ->when(! SchoolClassPolicy::managesSchoolClasses($user), fn (Builder $query) => $query->where(fn (Builder $mine) => $mine
                ->where('owner_id', $user->id)
                ->orWhere('class_teacher_id', $user->id)
                ->orWhereHas('assignments', fn (Builder $assignments) => $assignments->withoutGlobalScopes()->where('teacher_id', $user->id))))
            ->with('stream')
            ->orderBy('grade')
            ->orderBy('stream_id');
    }

    /**
     * The classes a user is the one to remind about (class teacher, or the owner in teacher mode).
     *
     * @return Builder<SchoolClass>
     */
    public static function classTeacherOf(User $user, ?int $year = null): Builder
    {
        return SchoolClass::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where('year', $year ?? now()->year)
            ->where(fn (Builder $query) => $query->where('class_teacher_id', $user->id)->orWhere(fn (Builder $own) => $own->where('owner_id', $user->id)->whereNull('class_teacher_id')))
            ->with('stream');
    }
}
