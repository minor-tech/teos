<?php

// app/Support/Assessment/LearnerProgress.php

namespace App\Support\Assessment;

use App\Enums\AttendanceStatus;
use App\Enums\Level;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\AttendanceMark;
use App\Models\ExamAnalysis;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\Strand;
use App\Models\SubStrand;

/**
 * One learner's year, worked out from what the teachers entered: per learning area the level in each
 * strand (the average of its rubric levels) and every mark in date order with the trend, plus the
 * attendance summary from the registers. Nothing here is typed by hand.
 */
final class LearnerProgress
{
    /** A latest mark this many percentage points below the average of the earlier ones counts as falling. */
    public const FALLING_POINTS = 10;

    /**
     * @return array{
     *     year: int,
     *     areas: list<array{
     *         area: LearningArea,
     *         strands: list<array{strand: Strand, level: Level, scores: int}>,
     *         marks: list<array{assessment: Assessment, mark: float|null, absent: bool, percent: float|null, level: Level|null}>,
     *         falling: bool,
     *     }>,
     *     attendance: array{present: int, absent: int, late: int, excused: int, marked: int, rate: int|null},
     *     sample_mapping: bool,
     *     exams: array<int, int>,
     * }
     */
    public static function for(Learner $learner, int $year): array
    {
        $mapping = LevelMapping::for(School::query()->find($learner->school_id));

        $marks = AssessmentMark::query()->where('learner_id', $learner->id)->get()->keyBy('assessment_id');
        $levels = AssessmentLevel::query()->where('learner_id', $learner->id)->get();
        $criterionLevels = AssessmentCriterionLevel::query()->where('learner_id', $learner->id)->get(['assessment_id', 'level'])->groupBy('assessment_id');

        $assessments = Assessment::acrossSchools()
            ->where('school_id', $learner->school_id)
            ->whereKey([...$marks->keys()->all(), ...$levels->pluck('assessment_id')->all(), ...$criterionLevels->keys()->all()])
            ->whereYear('assessed_on', $year)
            ->with('learningArea')
            ->orderBy('assessed_on')
            ->orderBy('id')
            ->get();

        $subStrands = SubStrand::query()
            ->whereKey($levels->pluck('sub_strand_id')->unique()->all())
            ->with(['strand' => fn ($query) => $query->withoutGlobalScopes()])
            ->get()
            ->keyBy('id');

        $areas = [];
        foreach ($assessments->groupBy('learning_area_id') as $areaAssessments) {
            /** @var Assessment $first */
            $first = $areaAssessments->first();
            if ($first->learningArea === null) {
                continue;
            }

            $rows = [];
            $points = [];
            foreach ($areaAssessments as $assessment) {
                if ($assessment->scoring === Scoring::Marks) {
                    $entry = $marks->get($assessment->id);
                    $mark = $entry?->mark !== null ? (float) $entry->mark : null;
                    $percent = $mark !== null && $assessment->out_of ? round(100 * $mark / $assessment->out_of, 1) : null;
                    $rows[] = ['assessment' => $assessment, 'mark' => $mark, 'absent' => (bool) $entry?->absent, 'percent' => $percent, 'level' => $percent !== null ? $mapping->levelFor($percent) : null];

                    continue;
                }

                // A library rubric: the overall level is the average of the criteria levels.
                if ($assessment->scoring === Scoring::Criteria) {
                    $criteria = $criterionLevels->get($assessment->id, collect());
                    $overall = $criteria->isEmpty() ? null : Level::fromPoints($criteria->avg(fn (AssessmentCriterionLevel $level) => $level->level->points()));
                    $rows[] = ['assessment' => $assessment, 'mark' => null, 'absent' => false, 'percent' => null, 'level' => $overall];

                    continue;
                }

                foreach ($levels->where('assessment_id', $assessment->id) as $level) {
                    $strand = $subStrands->get($level->sub_strand_id)?->strand;
                    if ($strand !== null) {
                        $points[$strand->id]['strand'] = $strand;
                        $points[$strand->id]['points'][] = $level->level->points();
                    }
                }
            }

            $strands = array_values(array_map(fn (array $entry) => [
                'strand' => $entry['strand'],
                'level' => Level::fromPoints(array_sum($entry['points']) / count($entry['points'])),
                'scores' => count($entry['points']),
            ], $points));
            usort($strands, fn (array $a, array $b) => [$a['strand']->sort_order, $a['strand']->number] <=> [$b['strand']->sort_order, $b['strand']->number]);

            $areas[] = [
                'area' => $first->learningArea,
                'strands' => $strands,
                'marks' => $rows,
                'falling' => self::isFalling(array_map(fn (array $row) => $row['percent'], $rows)),
            ];
        }

        usort($areas, fn (array $a, array $b) => strnatcasecmp($a['area']->name, $b['area']->name));

        return [
            'year' => $year,
            'areas' => $areas,
            'attendance' => self::attendance($learner, $year),
            'sample_mapping' => $mapping->isSample,
            // Exams analysed in the performance tracker: assessment id => analysis id.
            'exams' => ExamAnalysis::acrossSchools()->whereIn('assessment_id', $assessments->modelKeys())->where('status', ExamAnalysis::READY)->pluck('id', 'assessment_id')->all(),
        ];
    }

    /**
     * Falling: the latest percentage is FALLING_POINTS or more below the average of the earlier ones.
     *
     * @param  list<float|null>  $percents  in date order; null = no mark
     */
    public static function isFalling(array $percents): bool
    {
        $percents = array_values(array_filter($percents, fn (?float $percent) => $percent !== null));
        if (count($percents) < 2) {
            return false;
        }

        $latest = array_pop($percents);

        return array_sum($percents) / count($percents) - $latest >= self::FALLING_POINTS;
    }

    /**
     * @return array{present: int, absent: int, late: int, excused: int, marked: int, rate: int|null}
     */
    public static function attendance(Learner $learner, int $year, ?string $from = null, ?string $to = null): array
    {
        $counts = array_fill_keys(array_map(fn (AttendanceStatus $status) => $status->value, AttendanceStatus::cases()), 0);

        AttendanceMark::query()
            ->where('learner_id', $learner->id)
            // The Class register (the daily roll): one mark a day, not one per lesson. Optionally one term's dates.
            ->whereHas('register', fn ($query) => $query->withoutGlobalScopes()->ofClassRegisters()->whereYear('date', $year)
                ->when($from !== null, fn ($inner) => $inner->whereDate('date', '>=', $from))
                ->when($to !== null, fn ($inner) => $inner->whereDate('date', '<=', $to)))
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->get()
            ->each(function (object $row) use (&$counts): void {
                $counts[$row->status] = (int) $row->total;
            });

        $marked = array_sum($counts);

        return [
            'present' => $counts['present'] ?? 0,
            'absent' => $counts['absent'] ?? 0,
            'late' => $counts['late'] ?? 0,
            'excused' => $counts['excused'] ?? 0,
            'marked' => $marked,
            'rate' => $marked > 0 ? (int) round(100 * (($counts['present'] ?? 0) + ($counts['late'] ?? 0)) / $marked) : null,
        ];
    }
}
