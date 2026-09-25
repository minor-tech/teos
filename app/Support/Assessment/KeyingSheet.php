<?php

// app/Support/Assessment/KeyingSheet.php

namespace App\Support\Assessment;

use App\Enums\Level;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\Learner;
use Illuminate\Support\Collection;

/**
 * A class + learning area's SBA scores laid out for keying into the KNEC portal: learners in
 * admission-number order, one column per SBA assessment with the mark and level (or the rubric level).
 * PLACEHOLDER layout until the KNEC portal's entry screens are checked (see docs/DECISIONS.md).
 */
final class KeyingSheet
{
    /**
     * @param  array<string, mixed>  $subject  SbaTracker::subject()
     * @return array{
     *     assessments: Collection<int, Assessment>,
     *     learners: Collection<int, Learner>,
     *     cells: array<int, array<int, array{mark: float|null, out_of: int|null, level: Level|null, absent: bool}>>,
     * }
     */
    public static function for(array $subject): array
    {
        /** @var Collection<int, Assessment> $assessments */
        $assessments = $subject['assessments'];
        /** @var Collection<int, Learner> $learners */
        $learners = $subject['learners']->sortBy('admission_number', SORT_NATURAL)->values();
        $cells = [];

        foreach ($assessments as $assessment) {
            $results = AssessmentResults::for($assessment);
            foreach ($learners as $learner) {
                $row = $results['rows'][$learner->id] ?? null;
                $cells[$learner->id][$assessment->id] = [
                    'mark' => $row['mark'] ?? null,
                    'out_of' => $assessment->scoring === Scoring::Marks ? $assessment->out_of : null,
                    'level' => $row['level'] ?? null,
                    'absent' => (bool) ($row['absent'] ?? false),
                ];
            }
        }

        return ['assessments' => $assessments, 'learners' => $learners, 'cells' => $cells];
    }

    /**
     * What one cell shows: "15/20 ME", "ME", "ABS" or "".
     *
     * @param  array{mark: float|null, out_of: int|null, level: Level|null, absent: bool}  $cell
     */
    public static function text(array $cell): string
    {
        if ($cell['absent'] && $cell['mark'] === null) {
            return __('sba.keying.absent');
        }

        $mark = $cell['mark'] !== null ? rtrim(rtrim(number_format($cell['mark'], 2, '.', ''), '0'), '.').'/'.$cell['out_of'] : '';

        return trim($mark.' '.($cell['level']->value ?? ''));
    }
}
