<?php

// app/Support/Knec/UnmatchedNames.php

namespace App\Support\Knec;

use App\Enums\Grade;
use App\Models\LearningArea;
use App\Models\SbaScheduleEntry;
use App\Models\User;
use App\Support\SchoolGrades;
use App\Support\TeacherGrades;

/**
 * The learning area names in this year's KNEC schedule that TEOS couldn't match to the school's own, in
 * the grades the teacher teaches. Each is asked once ("which of yours is this?"); the answer is kept for
 * the whole school (LinkLearningAreas).
 */
final class UnmatchedNames
{
    /**
     * @return list<array{grade: Grade, name: string, key: string, options: array<int, string>}>
     */
    public static function for(User $user): array
    {
        if ($user->school_id === null) {
            return [];
        }

        $grades = array_values(array_filter(TeacherGrades::for($user), fn (Grade $grade) => SchoolGrades::uses($user->school, $grade)));
        if ($grades === []) {
            return [];
        }

        $entries = SbaScheduleEntry::query()->whereYear('opens_on', now()->year)->get();
        $matcher = app(LearningAreaMatcher::class);
        $options = [];
        $unmatched = [];

        foreach ($entries as $entry) {
            foreach ($grades as $grade) {
                if (! $entry->appliesToGrade($grade)) {
                    continue;
                }

                foreach ($entry->learning_areas as $name) {
                    $key = $grade->value.'|'.LearningAreaMatcher::key($name);
                    if (isset($unmatched[$key]) || $matcher->match((int) $user->school_id, $grade, $name)['status'] !== LearningAreaMatcher::UNMATCHED) {
                        continue;
                    }

                    $options[$grade->value] ??= LearningArea::acrossSchools()->where('school_id', $user->school_id)->where('grade', $grade->value)->orderBy('name')->pluck('name', 'id')->all();
                    $unmatched[$key] = ['grade' => $grade, 'name' => $name, 'key' => $key, 'options' => $options[$grade->value]];
                }
            }
        }

        ksort($unmatched, SORT_NATURAL);

        return array_values($unmatched);
    }
}
