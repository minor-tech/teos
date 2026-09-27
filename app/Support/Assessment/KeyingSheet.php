<?php

// app/Support/Assessment/KeyingSheet.php

namespace App\Support\Assessment;

use App\Enums\Level;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\Learner;
use App\Models\School;
use Illuminate\Support\Collection;

/**
 * A tracker card's SBA scores laid out for keying into the KNEC portal: learners in admission-number
 * order, one column per SBA assessment linked to the schedule entry, with the mark and level. Grades on
 * the 4-level scale (KNEC CBA Framework, section 5.2.3) show the level number with its label: "3 ME".
 * PLACEHOLDER layout until the KNEC portal's entry screens are checked (see docs/DECISIONS.md).
 */
final class KeyingSheet
{
    /**
     * @param  array<string, mixed>  $card  SbaTracker card
     * @return array{
     *     assessments: Collection<int, Assessment>,
     *     learners: Collection<int, Learner>,
     *     cells: array<int, array<int, array{mark: float|null, out_of: int|null, level: Level|null, absent: bool}>>,
     *     numbered: bool,
     * }
     */
    public static function for(array $card): array
    {
        /** @var Collection<int, Assessment> $assessments */
        $assessments = $card['assessments'];
        /** @var Collection<int, Learner> $learners */
        $learners = $card['learners']->sortBy('admission_number', SORT_NATURAL)->values();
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

        return [
            'assessments' => $assessments,
            'learners' => $learners,
            'cells' => $cells,
            'numbered' => LevelScale::forGrade($card['class']->grade, School::query()->find($card['class']->school_id))->key === 'four',
        ];
    }

    /**
     * What one cell shows: "15/20 3 ME", "3 ME", "ABS" or "" (without numbers: "15/20 ME").
     *
     * @param  array{mark: float|null, out_of: int|null, level: Level|null, absent: bool}  $cell
     */
    public static function text(array $cell, bool $numbered = true): string
    {
        if ($cell['absent'] && $cell['mark'] === null) {
            return __('sba.keying.absent');
        }

        $mark = $cell['mark'] !== null ? rtrim(rtrim(number_format($cell['mark'], 2, '.', ''), '0'), '.').'/'.$cell['out_of'] : '';
        $level = $cell['level'] === null ? '' : ($numbered ? LevelScale::short($cell['level']) : $cell['level']->value);

        return trim($mark.' '.$level);
    }
}
