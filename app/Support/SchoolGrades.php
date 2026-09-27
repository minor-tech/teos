<?php

// app/Support/SchoolGrades.php

namespace App\Support;

use App\Enums\Grade;
use App\Models\School;

/**
 * The grades a school uses (schools.grades). A school that never chose keeps Grades 7–9, as before
 * TEOS supported every grade. Grade dropdowns (classes, curriculum) show only these.
 */
final class SchoolGrades
{
    /**
     * @return list<Grade>
     */
    public static function for(?School $school): array
    {
        $chosen = Grade::list($school?->grades);

        return $chosen !== [] ? $chosen : Grade::JUNIOR;
    }

    public static function uses(?School $school, Grade $grade): bool
    {
        return in_array($grade, self::for($school), true);
    }

    /**
     * @return array<int, string> value => label
     */
    public static function options(?School $school): array
    {
        return Grade::options(self::for($school));
    }
}
