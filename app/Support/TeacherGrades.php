<?php

// app/Support/TeacherGrades.php

namespace App\Support;

use App\Enums\Grade;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The grades a teacher teaches: the grades of this year's classes they own, are class teacher of or
 * teach in, plus any they chose themselves (users.grades). With none of those, the school's grades.
 * Used to show a teacher the KNEC documents and SBA schedule entries for their grades.
 */
final class TeacherGrades
{
    /**
     * @return list<Grade>
     */
    public static function for(User $user): array
    {
        $values = Grade::list($user->grades);

        if ($user->school_id !== null) {
            $taught = TeachingAssignment::acrossSchools()->where('school_id', $user->school_id)->where('teacher_id', $user->id)->pluck('school_class_id');

            $classGrades = SchoolClass::acrossSchools()
                ->where('school_id', $user->school_id)
                ->where('year', now()->year)
                ->where(fn (Builder $query) => $query->where('owner_id', $user->id)->orWhere('class_teacher_id', $user->id)->orWhereIn('id', $taught))
                ->distinct()
                ->pluck('grade');

            $values = Grade::list([...array_map(fn (Grade $grade) => $grade->value, $values), ...$classGrades->map(fn ($grade) => $grade instanceof Grade ? $grade->value : (int) $grade)]);
        }

        return $values !== [] ? $values : SchoolGrades::for($user->school);
    }

    /**
     * @return list<int>
     */
    public static function values(User $user): array
    {
        return array_map(fn (Grade $grade) => $grade->value, self::for($user));
    }
}
