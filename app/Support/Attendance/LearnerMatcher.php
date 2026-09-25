<?php

// app/Support/Attendance/LearnerMatcher.php

namespace App\Support\Attendance;

use App\Models\Learner;
use Illuminate\Support\Collection;

/**
 * Matches rows read from paper (a register, a mark sheet, script covers, a mark list file) to a class's
 * learners: by admission number first (leading zeros and spaces ignored), then by name (the same words
 * in any order, or every word of the shorter name in the longer one). Never guesses: two possible
 * learners, or a learner already matched, leaves the row unmatched for the teacher.
 */
final class LearnerMatcher
{
    /**
     * @template TRow of array{admission_number: string, name: string}
     *
     * @param  Collection<int, Learner>  $learners
     * @param  list<TRow>  $rows
     * @return array{matched: array<int, TRow>, unmatched: list<TRow>} matched: learner id => row
     */
    public static function match(Collection $learners, array $rows): array
    {
        $byNumber = [];
        foreach ($learners as $learner) {
            $byNumber[self::number($learner->admission_number)] = $learner->id;
        }

        $matched = [];
        $unmatched = [];

        foreach ($rows as $row) {
            $learnerId = ($row['admission_number'] !== '' ? ($byNumber[self::number($row['admission_number'])] ?? null) : null)
                ?? self::byName($learners, $row['name']);

            if ($learnerId === null || isset($matched[$learnerId])) {
                $unmatched[] = $row;

                continue;
            }

            $matched[$learnerId] = $row;
        }

        return ['matched' => $matched, 'unmatched' => $unmatched];
    }

    private static function number(string $value): string
    {
        $value = mb_strtolower(preg_replace('/\s+/', '', $value) ?? '');
        $trimmed = ltrim($value, '0');

        return $trimmed === '' ? $value : $trimmed;
    }

    /**
     * @param  Collection<int, Learner>  $learners
     */
    private static function byName(Collection $learners, string $name): ?int
    {
        $words = self::words($name);

        if ($words === []) {
            return null;
        }

        $found = null;

        foreach ($learners as $learner) {
            $theirs = self::words($learner->full_name);
            $shorter = count($words) <= count($theirs) ? $words : $theirs;
            $longer = $shorter === $words ? $theirs : $words;

            if (count($shorter) >= 2 && array_diff($shorter, $longer) === []) {
                if ($found !== null) {
                    return null;
                }
                $found = $learner->id;
            }
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    private static function words(string $name): array
    {
        $words = preg_split('/[^\p{L}\']+/u', mb_strtolower($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        sort($words);

        return array_values(array_unique($words));
    }
}
