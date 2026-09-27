<?php

// app/Support/Exams/ExamMetrics.php

namespace App\Support\Exams;

use App\Enums\Level;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\AssessmentMark;
use App\Models\ExamAnalysis;
use App\Models\ExamQuestion;
use App\Models\ExamQuestionMark;
use App\Models\Learner;
use App\Models\School;
use App\Models\SchoolClass;
use App\Support\Assessment\AssessmentResults;
use App\Support\Assessment\LevelMapping;
use App\Support\Attendance\ClassRoll;
use Illuminate\Support\Collection;

/**
 * Everything the performance tracker reports, worked out by TEOS itself (never by AI): the class's mean, median,
 * highest and lowest (as a percentage of the exam's marks), how many at each level, each question's facility (the
 * average score on it as a percentage of its marks), each strand's performance, the change against the class's
 * previous assessments in the learning area, and the learners below the teacher's threshold. Learners get codes
 * (L01, L02... in class-list order) for AI; names are only ever shown on screen.
 */
final class ExamMetrics
{
    /**
     * @return array{
     *     entered: int,
     *     learners: int,
     *     out_of: float,
     *     mean: float|null,
     *     median: float|null,
     *     highest: float|null,
     *     lowest: float|null,
     *     levels: array<string, int>,
     *     questions: list<array{id: int, number: string, marks: float, text: string|null, strand: string|null, answered: int, facility: float|null}>,
     *     strands: list<array{name: string, possible: float, facility: float|null, questions: list<string>}>,
     *     previous: list<array{name: string, date: string, mean: float}>,
     *     change: float|null,
     *     below: list<array{learner: Learner, code: string, percent: float}>,
     *     rows: array<int, array{code: string, total: float|null, percent: float|null, level: Level|null, questions: array<int, float>}>,
     *     codes: array<string, int>,
     *     per_question: bool,
     * }
     */
    public static function for(ExamAnalysis $analysis): array
    {
        $analysis->loadMissing(['questions.strand', 'questions.subStrand']);
        $class = SchoolClass::acrossSchools()->findOrFail($analysis->school_class_id);
        $mapping = LevelMapping::for(School::query()->find($analysis->school_id));
        $assessment = $analysis->assessment_id ? Assessment::acrossSchools()->find($analysis->assessment_id) : null;
        $learners = $assessment ? AssessmentResults::learners($assessment, $class) : ClassRoll::learners($class);

        $questions = $analysis->questions;
        $outOf = (float) ($questions->sum('marks') ?: ($assessment?->out_of ?? 0));

        // Marks per question, then the totals (from the questions when a learner has any, else the assessment's total).
        $byQuestion = [];
        ExamQuestionMark::query()->whereIn('exam_question_id', $questions->modelKeys())->get(['exam_question_id', 'learner_id', 'mark'])
            ->each(function (ExamQuestionMark $mark) use (&$byQuestion): void {
                $byQuestion[$mark->learner_id][$mark->exam_question_id] = $mark->mark;
            });
        $totals = $assessment
            ? AssessmentMark::query()->where('assessment_id', $assessment->id)->whereNotNull('mark')->pluck('mark', 'learner_id')->map(fn ($mark) => (float) $mark)->all()
            : [];

        $rows = [];
        $codes = [];
        $levels = array_fill_keys(array_map(fn (Level $level) => $level->value, Level::cases()), 0);
        foreach ($learners->values() as $index => $learner) {
            $code = sprintf('L%02d', $index + 1);
            $codes[$code] = $learner->id;
            $marks = $byQuestion[$learner->id] ?? [];
            $total = $marks !== [] ? array_sum($marks) : ($totals[$learner->id] ?? null);
            $percent = $total !== null && $outOf > 0 ? round(100 * $total / $outOf, 1) : null;
            $level = $percent !== null ? $mapping->levelFor($percent) : null;
            if ($level !== null) {
                $levels[$level->value]++;
            }
            $rows[$learner->id] = ['code' => $code, 'total' => $total, 'percent' => $percent, 'level' => $level, 'questions' => $marks];
        }

        $percents = array_values(array_filter(array_column($rows, 'percent'), fn ($percent) => $percent !== null));

        $questionStats = $questions->map(function (ExamQuestion $question) use ($byQuestion): array {
            $scores = array_values(array_filter(array_map(fn (array $marks) => $marks[$question->id] ?? null, $byQuestion), fn ($mark) => $mark !== null));

            return [
                'id' => $question->id,
                'number' => $question->number,
                'marks' => $question->marks,
                'text' => $question->text,
                'strand' => $question->strand?->name,
                'answered' => count($scores),
                'facility' => $scores === [] || $question->marks <= 0 ? null : round(100 * array_sum($scores) / (count($scores) * $question->marks), 1),
            ];
        })->values()->all();

        $below = [];
        foreach ($learners as $learner) {
            $percent = $rows[$learner->id]['percent'];
            if ($percent !== null && $percent < $analysis->threshold_percent) {
                $below[] = ['learner' => $learner, 'code' => $rows[$learner->id]['code'], 'percent' => $percent];
            }
        }
        usort($below, fn (array $a, array $b) => $a['percent'] <=> $b['percent']);

        $previous = self::previous($analysis, $assessment);
        $mean = self::mean($percents);

        return [
            'entered' => count($percents),
            'learners' => $learners->count(),
            'out_of' => $outOf,
            'mean' => $mean,
            'median' => self::median($percents),
            'highest' => $percents === [] ? null : max($percents),
            'lowest' => $percents === [] ? null : min($percents),
            'levels' => $levels,
            'questions' => $questionStats,
            'strands' => self::strands($questions, $byQuestion),
            'previous' => $previous,
            'change' => $mean !== null && $previous !== [] ? round($mean - end($previous)['mean'], 1) : null,
            'below' => $below,
            'rows' => $rows,
            'codes' => $codes,
            'per_question' => $byQuestion !== [],
        ];
    }

    /**
     * @param  list<float>  $values
     */
    public static function mean(array $values): ?float
    {
        return $values === [] ? null : round(array_sum($values) / count($values), 1);
    }

    /**
     * @param  list<float>  $values
     */
    public static function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $middle = intdiv(count($values), 2);

        return round(count($values) % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2, 1);
    }

    /**
     * Each strand's performance: marks scored on its questions as a percentage of the marks possible on them (for
     * the learners with marks per question). Questions without a strand are grouped as "Not mapped".
     *
     * @param  Collection<int, ExamQuestion>  $questions
     * @param  array<int, array<int, float>>  $byQuestion  learner id => question id => mark
     * @return list<array{name: string, possible: float, facility: float|null, questions: list<string>}>
     */
    private static function strands(Collection $questions, array $byQuestion): array
    {
        $groups = [];
        foreach ($questions as $question) {
            $name = $question->strand?->name ?? __('exams.not_mapped');
            $groups[$name] ??= ['name' => $name, 'possible' => 0.0, 'scored' => 0.0, 'attempted' => 0.0, 'questions' => []];
            $groups[$name]['possible'] += $question->marks;
            $groups[$name]['questions'][] = $question->number;

            foreach ($byQuestion as $marks) {
                if (isset($marks[$question->id])) {
                    $groups[$name]['scored'] += $marks[$question->id];
                    $groups[$name]['attempted'] += $question->marks;
                }
            }
        }

        return array_values(array_map(fn (array $group) => [
            'name' => $group['name'],
            'possible' => $group['possible'],
            'facility' => $group['attempted'] > 0 ? round(100 * $group['scored'] / $group['attempted'], 1) : null,
            'questions' => $group['questions'],
        ], $groups));
    }

    /**
     * The class's average (%) on its last three marked assessments in the learning area before this exam.
     *
     * @return list<array{name: string, date: string, mean: float}>
     */
    private static function previous(ExamAnalysis $analysis, ?Assessment $assessment): array
    {
        $earlier = Assessment::acrossSchools()
            ->where('school_class_id', $analysis->school_class_id)
            ->where('learning_area_id', $analysis->learning_area_id)
            ->where('scoring', Scoring::Marks->value)
            ->whereDate('assessed_on', '<=', $analysis->assessed_on->toDateString())
            ->when($assessment !== null, fn ($query) => $query->whereKeyNot($assessment->id))
            ->where('out_of', '>', 0)
            ->orderByDesc('assessed_on')
            ->orderByDesc('id')
            ->limit(3)
            ->get(['id', 'name', 'assessed_on', 'out_of']);

        if ($earlier->isEmpty()) {
            return [];
        }

        $means = AssessmentMark::query()->whereIn('assessment_id', $earlier->modelKeys())->whereNotNull('mark')
            ->selectRaw('assessment_id, avg(mark) as average')->groupBy('assessment_id')->pluck('average', 'assessment_id');

        return $earlier->reverse()->filter(fn (Assessment $previous) => isset($means[$previous->id]))->map(fn (Assessment $previous) => [
            'name' => $previous->name,
            'date' => $previous->assessed_on->toDateString(),
            'mean' => round(100 * (float) $means[$previous->id] / $previous->out_of, 1),
        ])->values()->all();
    }
}
