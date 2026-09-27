<?php

// app/Support/Records/RecordAccess.php

namespace App\Support\Records;

use App\Enums\Permission;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use App\Support\Attendance\ClassRoll;
use Illuminate\Support\Collection;

/**
 * Who records and who sees the classroom records.
 *   - A teacher records for the classes they teach, are class teacher of or own (this year); a claimed school's
 *     admin for every class.
 *   - Behaviour notes and parent contacts are restricted: their author, the learner's class teacher (the class's
 *     owner when it has none) and school admins only.
 */
final class RecordAccess
{
    public static function canUse(User $user): bool
    {
        return $user->school_id !== null && $user->checkPermissionTo(Permission::RecordsUse->value);
    }

    /**
     * This year's classes the user records for, by name.
     *
     * @return Collection<int, SchoolClass>
     */
    public static function classes(User $user): Collection
    {
        $taught = TeachingAssignment::acrossSchools()->where('school_id', $user->school_id)->where('teacher_id', $user->id)->pluck('school_class_id')->all();
        $manages = SchoolClassPolicy::managesSchoolClasses($user);

        return SchoolClass::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where('year', now()->year)
            ->when(! $manages, fn ($query) => $query->where(fn ($mine) => $mine
                ->where('owner_id', $user->id)
                ->orWhere('class_teacher_id', $user->id)
                ->orWhereIn('id', $taught)))
            ->with('stream')
            ->get()
            ->sortBy(fn (SchoolClass $class) => sprintf('%03d-%s', $class->grade->value + 10, $class->name))
            ->values();
    }

    public static function recordsFor(User $user, SchoolClass $class): bool
    {
        return self::canUse($user) && self::classes($user)->contains('id', $class->id);
    }

    /**
     * The learner's current class (this year) among the user's classes, or null when they don't teach them.
     */
    public static function classOf(User $user, Learner $learner): ?SchoolClass
    {
        foreach (self::classes($user) as $class) {
            if (ClassRoll::learners($class)->contains('id', $learner->id)) {
                return $class;
            }
        }

        return null;
    }

    /**
     * A restricted record (behaviour, parent contact): its author, a claimed school's admin, or the class
     * teacher of the learner's class (the owner when there is none).
     */
    public static function canSeeRestricted(User $user, int $authorId, ?int $classId): bool
    {
        if ($authorId === $user->id || SchoolClassPolicy::managesSchoolClasses($user)) {
            return true;
        }

        $class = $classId ? SchoolClass::acrossSchools()->find($classId) : null;

        return $class !== null && $class->school_id === $user->school_id
            && ($class->class_teacher_id === $user->id || ($class->class_teacher_id === null && $class->owner_id === $user->id));
    }

    /**
     * Class ids whose restricted records the user sees besides their own: classes they are class teacher of (or
     * own without a class teacher). Null = every class (a claimed school's admin).
     *
     * @return list<int>|null
     */
    public static function restrictedClassIds(User $user): ?array
    {
        if (SchoolClassPolicy::managesSchoolClasses($user)) {
            return null;
        }

        return SchoolClass::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where(fn ($query) => $query->where('class_teacher_id', $user->id)->orWhere(fn ($own) => $own->whereNull('class_teacher_id')->where('owner_id', $user->id)))
            ->pluck('id')
            ->all();
    }
}
