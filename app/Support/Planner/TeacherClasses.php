<?php

// app/Support/Planner/TeacherClasses.php

namespace App\Support\Planner;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The classes a teacher works with: the ones they own, are class teacher of, or teach a learning
 * area in. Used where a teacher links something to "one of my classes" (planner tasks).
 */
final class TeacherClasses
{
    /**
     * @return Builder<SchoolClass>
     */
    public static function query(User $teacher): Builder
    {
        return SchoolClass::acrossSchools()
            ->where('school_id', $teacher->school_id)
            ->where(fn (Builder $query) => $query
                ->where('owner_id', $teacher->id)
                ->orWhere('class_teacher_id', $teacher->id)
                ->orWhereHas('assignments', fn (Builder $assignments) => $assignments->withoutGlobalScopes()->where('teacher_id', $teacher->id)));
    }

    /**
     * id => "Grade 7 East, 2026", newest year first.
     *
     * @return array<int, string>
     */
    public static function options(User $teacher): array
    {
        return self::query($teacher)
            ->with('stream')
            ->orderByDesc('year')
            ->orderBy('grade')
            ->get()
            ->mapWithKeys(fn (SchoolClass $class) => [$class->id => __('learners.class_option', ['name' => $class->name, 'year' => $class->year])])
            ->all();
    }
}
