<?php

// app/Support/Assessment/AssessmentResults.php

namespace App\Support\Assessment;

use App\Enums\Level;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\Learner;
use App\Models\School;
use App\Models\SchoolClass;
use App\Support\Attendance\ClassRoll;
use Illuminate\Database\Eloquent\Collection;

/**
 * Everything worked out from an assessment's results, so the teacher never calculates by hand:
 * per learner the mark, percentage, level and position (marks), or each sub-strand's level and an
 * overall level (rubric); for the class the average, highest, lowest and how many at each level.
 */
final class AssessmentResults
{
    /**
     * @return array{
     *     learners: Collection<int, Learner>,
     *     rows: array<int, array{mark: float|null, absent: bool, percent: float|null, level: Level|null, position: int|null, levels: array<int, Level>}>,
     *     entered: int,
     *     class: array{average: float|null, highest: float|null, lowest: float|null, levels: array<string, int>},
     *     sub_strands: array<int, array<string, int>>,
     *     mapping: LevelMapping,
     * }
     */
    public static function for(Assessment $assessment): array
    {
        $class = SchoolClass::acrossSchools()->findOrFail($assessment->school_class_id);
        $learners = self::learners($assessment, $class);
        $mapping = LevelMapping::for(School::query()->find($class->school_id));
        $rows = [];
        $blankCounts = array_fill_keys(array_map(fn (Level $level) => $level->value, Level::cases()), 0);
        $levelCounts = $blankCounts;
        $subStrandCounts = [];

        if ($assessment->scoring === Scoring::Marks) {
            $marks = AssessmentMark::query()->where('assessment_id', $assessment->id)->get()->keyBy('learner_id');

            foreach ($learners as $learner) {
                $entry = $marks->get($learner->id);
                $mark = $entry?->mark !== null ? (float) $entry->mark : null;
                $percent = $mark !== null && $assessment->out_of ? round(100 * $mark / $assessment->out_of, 1) : null;
                $level = $percent !== null ? $mapping->levelFor($percent) : null;
                $rows[$learner->id] = ['mark' => $mark, 'absent' => (bool) $entry?->absent, 'percent' => $percent, 'level' => $level, 'position' => null, 'levels' => []];

                if ($level !== null) {
                    $levelCounts[$level->value]++;
                }
            }

            // Positions: 1, 2, 2, 4... on the mark (ties share a place).
            $scores = array_filter(array_map(fn (array $row) => $row['mark'], $rows), fn ($mark) => $mark !== null);
            arsort($scores);
            $place = 0;
            $previous = null;
            foreach (array_keys($scores) as $index => $learnerId) {
                if ($scores[$learnerId] !== $previous) {
                    $place = $index + 1;
                    $previous = $scores[$learnerId];
                }
                $rows[$learnerId]['position'] = $place;
            }

            $percents = array_values(array_filter(array_map(fn (array $row) => $row['percent'], $rows), fn ($percent) => $percent !== null));
            $summary = [
                'average' => $percents === [] ? null : round(array_sum($percents) / count($percents), 1),
                'highest' => $scores === [] ? null : max($scores),
                'lowest' => $scores === [] ? null : min($scores),
                'levels' => $levelCounts,
            ];
            $entered = count($scores) + count(array_filter($rows, fn (array $row) => $row['absent']));
        } else {
            $levels = AssessmentLevel::query()->where('assessment_id', $assessment->id)->get()->groupBy('learner_id');
            $subStrandIds = $assessment->subStrands()->pluck('sub_strands.id')->all();

            foreach ($subStrandIds as $subStrandId) {
                $subStrandCounts[$subStrandId] = $blankCounts;
            }

            $entered = 0;
            foreach ($learners as $learner) {
                $byStrand = [];
                foreach ($levels->get($learner->id, collect()) as $entry) {
                    $byStrand[$entry->sub_strand_id] = $entry->level;
                    if (isset($subStrandCounts[$entry->sub_strand_id])) {
                        $subStrandCounts[$entry->sub_strand_id][$entry->level->value]++;
                    }
                }

                $overall = $byStrand === [] ? null : Level::fromPoints(array_sum(array_map(fn (Level $level) => $level->points(), $byStrand)) / count($byStrand));
                $rows[$learner->id] = ['mark' => null, 'absent' => false, 'percent' => null, 'level' => $overall, 'position' => null, 'levels' => $byStrand];

                if ($overall !== null) {
                    $levelCounts[$overall->value]++;
                }
                if (count($byStrand) === count($subStrandIds) && $subStrandIds !== []) {
                    $entered++;
                }
            }

            $summary = ['average' => null, 'highest' => null, 'lowest' => null, 'levels' => $levelCounts];
        }

        return [
            'learners' => $learners,
            'rows' => $rows,
            'entered' => $entered,
            'class' => $summary,
            'sub_strands' => $subStrandCounts,
            'mapping' => $mapping,
        ];
    }

    /**
     * The class list, plus anyone who has a result but has since left or moved.
     *
     * @return Collection<int, Learner>
     */
    public static function learners(Assessment $assessment, SchoolClass $class): Collection
    {
        $learners = ClassRoll::learners($class);
        $withResults = $assessment->scoring === Scoring::Marks
            ? AssessmentMark::query()->where('assessment_id', $assessment->id)->pluck('learner_id')
            : AssessmentLevel::query()->where('assessment_id', $assessment->id)->distinct()->pluck('learner_id');
        $missing = $withResults->diff($learners->modelKeys())->all();

        if ($missing !== []) {
            $learners = $learners->merge(Learner::acrossSchools()->whereKey($missing)->get())->values();
        }

        return $learners;
    }
}
