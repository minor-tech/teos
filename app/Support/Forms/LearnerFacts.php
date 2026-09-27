<?php

// app/Support/Forms/LearnerFacts.php

namespace App\Support\Forms;

use App\Enums\Level;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Support\Assessment\LearnerProgress;
use App\Support\Assessment\LevelMapping;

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
            'learning_areas' => self::levels($learner, $class, $year, $from, $to),
            'attendance_rate_percent' => $attendance['rate'],
            ...FormRecordFacts::for($learner, $class, $year),
        ], fn ($value) => $value !== null && $value !== []);
    }

    /**
     * Learning area => the learner's overall level (EE/ME/AE/BE with its label) this year or term.
     *
     * @return array<string, string>
     */
    private static function levels(Learner $learner, SchoolClass $class, int $year, ?string $from, ?string $to): array
    {
        $assessments = Assessment::acrossSchools()
            ->where('school_class_id', $class->id)
            ->whereYear('assessed_on', $year)
            ->when($from !== null, fn ($query) => $query->whereDate('assessed_on', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('assessed_on', '<=', $to))
            ->get(['id', 'learning_area_id', 'out_of']);

        if ($assessments->isEmpty()) {
            return [];
        }

        $mapping = LevelMapping::for(School::query()->find($class->school_id));
        $points = [];

        foreach ([AssessmentLevel::class, AssessmentCriterionLevel::class] as $model) {
            $model::query()->where('learner_id', $learner->id)->whereIn('assessment_id', $assessments->modelKeys())->get(['assessment_id', 'level'])
                ->each(function (AssessmentLevel|AssessmentCriterionLevel $level) use ($assessments, &$points): void {
                    $points[$assessments->firstWhere('id', $level->assessment_id)->learning_area_id][] = $level->level->points();
                });
        }

        AssessmentMark::query()->where('learner_id', $learner->id)->whereNotNull('mark')->whereIn('assessment_id', $assessments->modelKeys())->get(['assessment_id', 'mark'])
            ->each(function (AssessmentMark $mark) use ($assessments, $mapping, &$points): void {
                $assessment = $assessments->firstWhere('id', $mark->assessment_id);
                if ($assessment->out_of) {
                    $points[$assessment->learning_area_id][] = $mapping->levelFor((float) $mark->mark / $assessment->out_of * 100)->points();
                }
            });

        $names = LearningArea::acrossSchools()->whereKey(array_keys($points))->pluck('name', 'id');
        $levels = [];
        foreach ($points as $areaId => $list) {
            $level = Level::fromPoints(array_sum($list) / count($list));
            $levels[(string) ($names[$areaId] ?? $areaId)] = $level->value.' ('.$level->label().')';
        }

        return $levels;
    }
}
