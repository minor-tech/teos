<?php

// app/Support/Scans/MarkScanReview.php

namespace App\Support\Scans;

use App\Models\Assessment;
use App\Models\AssessmentMark;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Support\Assessment\AssessmentResults;
use App\Support\Attendance\LearnerMatcher;

/**
 * The review of a mark sheet, script covers or mark list file: every learner of the class with the
 * mark read for them. A row is highlighted when the reader wasn't sure, the mark isn't a number, is
 * above the maximum, would change a mark already entered, or no row matched the learner (their
 * current mark, if any, is kept). Rows that matched nobody are listed.
 */
final class MarkScanReview
{
    public const ABSENT = 'ABS';

    /**
     * @return array{
     *     rows: list<array{line: null, cells: array<string, string>, doubtful: list<string>, problems: array<string, string>, skip: null}>,
     *     unmatched: list<string>,
     *     read: array<int, string> learner id => mark as read (matched learners only),
     * }
     */
    public static function for(Scan $scan, Assessment $assessment): array
    {
        $class = SchoolClass::acrossSchools()->findOrFail($assessment->school_class_id);
        $learners = AssessmentResults::learners($assessment, $class);
        $found = LearnerMatcher::match($learners, $scan->result['rows'] ?? []);
        $existing = AssessmentMark::query()->where('assessment_id', $assessment->id)->get()->keyBy('learner_id');

        $rows = [];
        $read = [];

        foreach ($learners as $learner) {
            $current = $existing->get($learner->id);
            $currentValue = $current?->absent ? self::ABSENT : ($current?->mark !== null ? self::number((string) $current->mark) : '');
            $row = $found['matched'][$learner->id] ?? null;

            if ($row === null) {
                $value = $currentValue;
                $doubtful = true;
            } else {
                $value = self::normalise($row['mark']);
                $read[$learner->id] = $value;
                $doubtful = $row['unsure']
                    || ($value !== '' && $value !== self::ABSENT && (! is_numeric($value) || (float) $value > (float) $assessment->out_of))
                    || ($currentValue !== '' && $currentValue !== $value);
            }

            $rows[] = [
                'line' => null,
                'cells' => ['learner_id' => (string) $learner->id, 'learner_id_label' => $learner->full_name.' · '.$learner->admission_number, 'mark' => $value],
                'doubtful' => $doubtful ? ['mark'] : [],
                'problems' => [],
                'skip' => null,
            ];
        }

        return [
            'rows' => $rows,
            'unmatched' => array_map(fn (array $row) => trim($row['admission_number'].' '.$row['name'].' → '.$row['mark']), $found['unmatched']),
            'read' => $read,
        ];
    }

    /**
     * "34", "34.5", "ABS" or "" as written; "a"/"absent" become ABS; "34/50" becomes 34.
     */
    public static function normalise(string $mark): string
    {
        $mark = trim(str_replace(',', '.', $mark));

        if (preg_match('/^(abs|absent|a|x|-)$/i', $mark) === 1) {
            return self::ABSENT;
        }

        if (preg_match('/^(\d+(?:\.\d+)?)\s*\/\s*\d+$/', $mark, $match) === 1) {
            return self::number($match[1]);
        }

        return is_numeric($mark) ? self::number($mark) : $mark;
    }

    private static function number(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
