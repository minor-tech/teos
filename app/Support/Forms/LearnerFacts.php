<?php

// app/Support/Forms/LearnerFacts.php

namespace App\Support\Forms;

use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Support\Assessment\LearnerProgress;

/**
 * The only learner information AI ever gets for drafting a form's texts: the first name, the grade, the level
 * in each learning area, the attendance rate, and (from Sprint F3) co-curricular activities, behaviour notes by
 * category and homework completion. Never the surname, admission number, UPI, date of birth, assessment
 * numbers, parents or any other field in Learner::SENSITIVE.
 */
final class LearnerFacts
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Learner $learner, SchoolClass $class, int $year, ?Term $term = null): array
    {
        $from = $term?->starts_on?->toDateString();
        $to = $term?->ends_on?->toDateString();
        $attendance = LearnerProgress::attendance($learner, $year, $from, $to);

        return array_filter([
            'first_name' => $learner->first_name,
            'grade' => $class->grade->label(),
            'learning_areas' => self::levels($learner, $class, $year, $term),
            'attendance_rate_percent' => $attendance['rate'],
            ...FormRecordFacts::for($learner, $class, $year),
        ], fn ($value) => $value !== null && $value !== []);
    }

    /**
     * Learning area => the learner's overall level (EE/ME/AE/BE with its label) this year or term.
     *
     * @return array<string, string>
     */
    private static function levels(Learner $learner, SchoolClass $class, int $year, ?Term $term): array
    {
        $results = array_filter(ReportAreas::results($learner, $class, $year, $term), fn (array $result) => $result['level'] !== null);
        $names = LearningArea::acrossSchools()->whereKey(array_keys($results))->pluck('name', 'id');
        $levels = [];
        foreach ($results as $areaId => $result) {
            $levels[(string) ($names[$areaId] ?? $areaId)] = $result['level']->value.' ('.$result['level']->label().')';
        }

        return $levels;
    }
}
