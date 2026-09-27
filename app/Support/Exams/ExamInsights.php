<?php

// app/Support/Exams/ExamInsights.php

namespace App\Support\Exams;

use App\Models\ExamAnalysis;

/**
 * What AI gets to write the insights: the learning area and grade, the class's numbers, each question's facility
 * and strand, each strand's performance, the change against earlier assessments, and per learner code the
 * percentage and each strand's percentage. Never a name, admission number or any other learner field.
 */
final class ExamInsights
{
    /**
     * @param  array<string, mixed>  $metrics  ExamMetrics::for
     * @return array<string, mixed>
     */
    public static function facts(ExamAnalysis $analysis, array $metrics): array
    {
        $analysis->loadMissing(['learningArea', 'questions.strand']);
        $strandOf = $analysis->questions->mapWithKeys(fn ($question) => [$question->id => $question->strand?->name ?? __('exams.not_mapped')]);
        $marksOf = $analysis->questions->pluck('marks', 'id');

        $learners = [];
        foreach ($metrics['rows'] as $row) {
            if ($row['percent'] === null) {
                continue;
            }

            $strands = [];
            foreach ($row['questions'] as $questionId => $mark) {
                $name = $strandOf[$questionId] ?? null;
                if ($name !== null && ($marksOf[$questionId] ?? 0) > 0) {
                    $strands[$name]['scored'] = ($strands[$name]['scored'] ?? 0) + $mark;
                    $strands[$name]['possible'] = ($strands[$name]['possible'] ?? 0) + $marksOf[$questionId];
                }
            }

            $learners[] = array_filter([
                'code' => $row['code'],
                'percent' => $row['percent'],
                'strands_percent' => array_map(fn (array $strand) => round(100 * $strand['scored'] / $strand['possible']), $strands),
            ]);
        }

        return [
            'learning_area' => $analysis->learningArea?->name,
            'grade' => $analysis->learningArea?->grade->label(),
            'marks_out_of' => $metrics['out_of'],
            'learners_with_results' => $metrics['entered'],
            'class_mean_percent' => $metrics['mean'],
            'median_percent' => $metrics['median'],
            'highest_percent' => $metrics['highest'],
            'lowest_percent' => $metrics['lowest'],
            'levels' => $metrics['levels'],
            'questions' => array_map(fn (array $question) => array_filter([
                'number' => $question['number'],
                'marks' => $question['marks'],
                'tests' => $question['text'],
                'strand' => $question['strand'],
                'facility_percent' => $question['facility'],
            ], fn ($value) => $value !== null), $metrics['questions']),
            'strands' => array_map(fn (array $strand) => ['strand' => $strand['name'], 'percent' => $strand['facility']], $metrics['strands']),
            'change_from_previous_assessments' => $metrics['change'],
            'support_threshold_percent' => $analysis->threshold_percent,
            'learners' => $learners,
        ];
    }
}
