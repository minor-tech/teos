<?php

// app/Support/Attendance/RegisterMatcher.php

namespace App\Support\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Learner;
use Illuminate\Support\Collection;

/**
 * Matches what was read from a paper register to the class list: by admission number first (leading
 * zeros ignored), then by name (the same words in any order, or every word of the shorter name found
 * in the longer). Learners not found stay "present" but are marked for checking; rows that match no
 * learner are listed so the teacher sees them.
 */
final class RegisterMatcher
{
    /**
     * @param  Collection<int, Learner>  $learners
     * @param  list<array{admission_number: string, name: string, mark: string, unsure: bool}>  $rows
     * @return array{marks: array<int, array{status: AttendanceStatus, doubtful: bool}>, unmatched: list<string>}
     */
    public static function match(Collection $learners, array $rows): array
    {
        $byNumber = [];
        foreach ($learners as $learner) {
            $byNumber[self::number($learner->admission_number)] = $learner->id;
        }

        $marks = [];
        $unmatched = [];

        foreach ($rows as $row) {
            $learnerId = ($row['admission_number'] !== '' ? ($byNumber[self::number($row['admission_number'])] ?? null) : null)
                ?? self::byName($learners, $row['name']);

            if ($learnerId === null || isset($marks[$learnerId])) {
                $unmatched[] = trim($row['admission_number'].' '.$row['name']);

                continue;
            }

            $status = AttendanceStatus::tryFrom($row['mark']);
            $marks[$learnerId] = [
                'status' => $status ?? AttendanceStatus::Present,
                'doubtful' => $status === null || $row['unsure'],
            ];
        }

        // Learners the photo didn't show: present, but for checking.
        foreach ($learners as $learner) {
            $marks[$learner->id] ??= ['status' => AttendanceStatus::Present, 'doubtful' => true];
        }

        return ['marks' => $marks, 'unmatched' => $unmatched];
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
                    return null; // two learners fit: don't guess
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
