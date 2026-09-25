<?php

// app/Support/Learners/ManagedClasses.php

namespace App\Support\Learners;

use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\LearnerPolicy;
use Illuminate\Database\Eloquent\Builder;

/**
 * The classes a user may put learners into: every class of their claimed school for its school admin,
 * otherwise only the classes they own (teacher mode, workspace, unconfirmed). Same rule as SaveLearner.
 */
final class ManagedClasses
{
    /**
     * @return Builder<SchoolClass>
     */
    public static function query(User $user): Builder
    {
        return SchoolClass::acrossSchools()
            ->where('school_id', $user->school_id)
            ->when(! LearnerPolicy::managesSchoolLearners($user), fn (Builder $query) => $query->where('owner_id', $user->id));
    }

    public static function find(User $user, mixed $classId): ?SchoolClass
    {
        return is_numeric($classId) ? self::query($user)->with('stream')->find((int) $classId) : null;
    }

    /**
     * id => "Grade 7 East, 2026", newest year first.
     *
     * @return array<int, string>
     */
    public static function options(User $user): array
    {
        return self::query($user)
            ->with('stream')
            ->orderByDesc('year')
            ->orderBy('grade')
            ->get()
            ->mapWithKeys(fn (SchoolClass $class) => [$class->id => self::label($class)])
            ->all();
    }

    public static function label(SchoolClass $class): string
    {
        return __('learners.class_option', ['name' => $class->name, 'year' => $class->year]);
    }
}
