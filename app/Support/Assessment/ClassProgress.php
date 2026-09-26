<?php

// app/Support/Assessment/ClassProgress.php

namespace App\Support\Assessment;

use App\Enums\Level;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Support\Attendance\ClassRoll;
use Illuminate\Support\Collection;

/**
 * Who needs help in one class and learning area this year: per strand, the learners whose level
 * (the average of their rubric levels in it) is below the chosen level; and the learners whose
 * latest mark fell well below their earlier ones (LearnerProgress::isFalling).
 */
final class ClassProgress
{
    /**
     * @return array{
     *     learners: Collection<int, Learner>,
     *     strands: list<array{strand: Strand, assessed: int, below: list<array{learner: Learner, level: Level}>}>,
     *     falling: list<array{learner: Learner, latest: float, earlier: float}>,
     *     rubric_assessments: int,
     *     marks_assessments: int,
     * }
     */
    public static function for(SchoolClass $class, LearningArea $area, Level $below = Level::Meeting): array
    {
        $learners = ClassRoll::learners($class);
        $byId = $learners->keyBy('id');

        $assessments = Assessment::acrossSchools()
            ->where('school_class_id', $class->id)
            ->where('learning_area_id', $area->id)
            ->whereYear('assessed_on', $class->year)
            ->orderBy('assessed_on')
            ->orderBy('id')
            ->get();
        $rubric = $assessments->where('scoring', Scoring::Rubric);
        $marked = $assessments->where('scoring', Scoring::Marks);

        // Strand levels: learner => strand => points.
        $strandOf = SubStrand::query()
            ->whereHas('strand', fn ($query) => $query->withoutGlobalScopes()->where('learning_area_id', $area->id))
            ->pluck('strand_id', 'id');
        $points = [];
        AssessmentLevel::query()
            ->whereIn('assessment_id', $rubric->modelKeys())
            ->whereIn('learner_id', $learners->modelKeys())
            ->get(['learner_id', 'sub_strand_id', 'level'])
            ->each(function (AssessmentLevel $level) use (&$points, $strandOf): void {
                $strandId = $strandOf[$level->sub_strand_id] ?? null;
                if ($strandId !== null) {
                    $points[$strandId][$level->learner_id][] = $level->level->points();
                }
            });

        $strands = [];
        $allStrands = Strand::query()->withoutGlobalScopes()->where('learning_area_id', $area->id)->orderBy('sort_order')->orderBy('number')->get();
        foreach ($allStrands as $strand) {
            $belowList = [];
            foreach ($points[$strand->id] ?? [] as $learnerId => $scores) {
                $level = Level::fromPoints(array_sum($scores) / count($scores));
                if ($level->points() < $below->points() && $byId->has($learnerId)) {
                    $belowList[] = ['learner' => $byId->get($learnerId), 'level' => $level];
                }
            }
            usort($belowList, fn (array $a, array $b) => [$a['level']->points(), $a['learner']->last_name, $a['learner']->first_name] <=> [$b['level']->points(), $b['learner']->last_name, $b['learner']->first_name]);

            $strands[] = ['strand' => $strand, 'assessed' => count($points[$strand->id] ?? []), 'below' => $belowList];
        }

        // Falling results: each learner's percentages in date order.
        $percents = [];
        $outOf = $marked->pluck('out_of', 'id');
        $order = array_flip($marked->modelKeys());
        AssessmentMark::query()
            ->whereIn('assessment_id', $marked->modelKeys())
            ->whereIn('learner_id', $learners->modelKeys())
            ->whereNotNull('mark')
            ->get(['assessment_id', 'learner_id', 'mark'])
            ->each(function (AssessmentMark $mark) use (&$percents, $outOf, $order): void {
                if ($outOf[$mark->assessment_id]) {
                    $percents[$mark->learner_id][$order[$mark->assessment_id]] = round(100 * (float) $mark->mark / $outOf[$mark->assessment_id], 1);
                }
            });

        $falling = [];
        foreach ($percents as $learnerId => $list) {
            ksort($list);
            $list = array_values($list);
            if (LearnerProgress::isFalling($list)) {
                $latest = array_pop($list);
                $falling[] = ['learner' => $byId->get($learnerId), 'latest' => $latest, 'earlier' => round(array_sum($list) / count($list), 1)];
            }
        }
        usort($falling, fn (array $a, array $b) => ($b['earlier'] - $b['latest']) <=> ($a['earlier'] - $a['latest']));

        return [
            'learners' => $learners,
            'strands' => $strands,
            'falling' => $falling,
            'rubric_assessments' => $rubric->count(),
            'marks_assessments' => $marked->count(),
        ];
    }
}
