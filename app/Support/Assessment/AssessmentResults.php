<?php

// app/Support/Assessment/AssessmentResults.php

namespace App\Support\Assessment;

use App\Enums\Level;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\Learner;
use App\Models\RubricCriterion;
use App\Models\School;
use App\Models\SchoolClass;
use App\Support\Attendance\ClassRoll;
use Illuminate\Database\Eloquent\Collection;

/**
 * Everything worked out from an assessment's results, so the teacher never calculates by hand:
 * per learner the mark, percentage, level and position (marks), or each sub-strand's level and an
 * overall level (rubric sub-strands or library rubric criteria); for the class the average, highest, lowest and how many at each level.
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
            $partLevels = self::partLevels($assessment);
            $partIds = self::parts($assessment)->pluck('id')->all();

            foreach ($partIds as $partId) {
                $subStrandCounts[$partId] = $blankCounts;
            }
            $subStrandIds = $partIds;

            $entered = 0;
            foreach ($learners as $learner) {
                $byStrand = [];
                foreach ($partLevels[$learner->id] ?? [] as $partId => $level) {
                    if (! isset($subStrandCounts[$partId])) {
                        continue;
                    }
                    $byStrand[$partId] = $level;
                    $subStrandCounts[$partId][$level->value]++;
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
            : ($assessment->scoring === Scoring::Criteria
                ? AssessmentCriterionLevel::query()->where('assessment_id', $assessment->id)->distinct()->pluck('learner_id')
                : AssessmentLevel::query()->where('assessment_id', $assessment->id)->distinct()->pluck('learner_id'));
        $missing = $withResults->diff($learners->modelKeys())->all();

        if ($missing !== []) {
            $learners = $learners->merge(Learner::acrossSchools()->whereKey($missing)->get())->values();
        }

        return $learners;
    }

    /**
     * What levels are entered for, in order: the sub-strands (rubric levels) or the criteria of the library
     * rubric (scoring "criteria"). Criteria are numbered C1, C2...
     *
     * @return \Illuminate\Support\Collection<int, array{id: int, number: string, name: string, descriptors: array<string, string>}>
     */
    public static function parts(Assessment $assessment): \Illuminate\Support\Collection
    {
        if ($assessment->scoring === Scoring::Criteria) {
            $criteria = $assessment->relationLoaded('rubric') && $assessment->rubric?->relationLoaded('criteria')
                ? $assessment->rubric->criteria
                : RubricCriterion::query()->where('rubric_id', $assessment->rubric_id)->orderBy('sort_order')->orderBy('id')->get();

            return $criteria->values()->map(fn (RubricCriterion $criterion, int $index) => [
                'id' => $criterion->id, 'number' => 'C'.($index + 1), 'name' => $criterion->name, 'descriptors' => $criterion->descriptors,
            ])->toBase();
        }

        if ($assessment->scoring === Scoring::Rubric) {
            $subStrands = $assessment->relationLoaded('subStrands') ? $assessment->subStrands : $assessment->subStrands()->get();

            return $subStrands->map(fn ($subStrand) => ['id' => $subStrand->id, 'number' => (string) $subStrand->number, 'name' => $subStrand->name, 'descriptors' => []])->values()->toBase();
        }

        return collect();
    }

    /**
     * Every level entered: learner id => part id => level.
     *
     * @return array<int, array<int, Level>>
     */
    public static function partLevels(Assessment $assessment): array
    {
        $rows = match ($assessment->scoring) {
            Scoring::Criteria => AssessmentCriterionLevel::query()->where('assessment_id', $assessment->id)->get(['learner_id', 'rubric_criterion_id as part_id', 'level']),
            Scoring::Rubric => AssessmentLevel::query()->where('assessment_id', $assessment->id)->get(['learner_id', 'sub_strand_id as part_id', 'level']),
            default => collect(),
        };

        $levels = [];
        foreach ($rows as $row) {
            $levels[(int) $row->learner_id][(int) $row->part_id] = $row->level;
        }

        return $levels;
    }
}
