<?php

// app/Support/Records/HomeworkStats.php

namespace App\Support\Records;

use App\Models\Homework;
use App\Models\HomeworkMiss;
use App\Models\Learner;
use Illuminate\Support\Collection;

/**
 * Homework completion from checked homework only: a learner submitted every checked homework of their class
 * except the ones they are listed as missing.
 */
final class HomeworkStats
{
    /**
     * @param  Collection<int, Learner>  $learners  the class's learners
     * @return array{checked: int, class_rate: int|null, learners: array<int, array{missed: int, rate: int|null}>}
     */
    public static function forClass(int $classId, Collection $learners, int $year): array
    {
        $homework = Homework::acrossSchools()->where('school_class_id', $classId)->where('checked', true)->whereYear('set_on', $year)->pluck('id');
        $checked = $homework->count();
        $misses = HomeworkMiss::query()->whereIn('homework_id', $homework)->get(['learner_id'])->countBy('learner_id');

        $rows = [];
        $totalDone = 0;
        foreach ($learners as $learner) {
            $missed = (int) ($misses[$learner->id] ?? 0);
            $rows[$learner->id] = ['missed' => $missed, 'rate' => $checked > 0 ? (int) round(100 * ($checked - $missed) / $checked) : null];
            $totalDone += $checked - $missed;
        }

        return [
            'checked' => $checked,
            'class_rate' => $checked > 0 && $learners->isNotEmpty() ? (int) round(100 * $totalDone / ($checked * $learners->count())) : null,
            'learners' => $rows,
        ];
    }

    /**
     * One learner's completion this year in a class, or null when nothing was checked.
     */
    public static function forLearner(int $classId, int $learnerId, int $year): ?int
    {
        $homework = Homework::acrossSchools()->where('school_class_id', $classId)->where('checked', true)->whereYear('set_on', $year)->pluck('id');
        if ($homework->isEmpty()) {
            return null;
        }

        $missed = HomeworkMiss::query()->whereIn('homework_id', $homework)->where('learner_id', $learnerId)->count();

        return (int) round(100 * ($homework->count() - $missed) / $homework->count());
    }
}
