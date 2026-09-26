<?php

// app/Support/Attendance/RegisterMatcher.php

namespace App\Support\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Learner;
use Illuminate\Support\Collection;

/**
 * What was read from a paper register, matched to the class (LearnerMatcher). Learners the photo
 * didn't show stay "present" but are marked for checking; rows that match no learner are listed.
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
        $found = LearnerMatcher::match($learners, $rows);
        $marks = [];

        foreach ($found['matched'] as $learnerId => $row) {
            $status = AttendanceStatus::tryFrom($row['mark']);
            $marks[$learnerId] = [
                'status' => $status ?? AttendanceStatus::Present,
                'doubtful' => $status === null || $row['unsure'],
            ];
        }

        foreach ($learners as $learner) {
            $marks[$learner->id] ??= ['status' => AttendanceStatus::Present, 'doubtful' => true];
        }

        return [
            'marks' => $marks,
            'unmatched' => array_map(fn (array $row) => trim($row['admission_number'].' '.$row['name']), $found['unmatched']),
        ];
    }
}
