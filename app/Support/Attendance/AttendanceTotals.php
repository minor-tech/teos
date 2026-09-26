<?php

// app/Support/Attendance/AttendanceTotals.php

namespace App\Support\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\Learner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Attendance worked out from one register (a class and learning area, or the Class register), never typed:
 * per learner and per day for a period (a day, a week, a month, the term), attendance rates, and absence
 * streaks. Two queries per period.
 */
final class AttendanceTotals
{
    /** Consecutive absences (on marked days) that get highlighted. */
    public const STREAK = 3;

    /**
     * @return array{
     *     days: list<Carbon>,
     *     marks: array<string, array<int, AttendanceStatus>>,
     *     learners: Collection<int, Learner>,
     *     per_learner: array<int, array{present: int, absent: int, late: int, excused: int, marked: int, rate: int|null, streak: int}>,
     *     per_day: array<string, array{present: int, absent: int, late: int, excused: int}>,
     *     class: array{present: int, absent: int, late: int, excused: int, marked_days: int, open_days: int, rate: int|null},
     * }
     */
    public static function between(Register $register, Carbon $from, Carbon $to): array
    {
        $class = $register->class;
        $days = app(RegisterDays::class)->between($class, $from, $to);
        $learners = ClassRoll::inRegisterOrder($class);
        $book = $register->book();

        $registers = AttendanceRegister::acrossSchools()
            ->where('attendance_book_id', $book?->id ?? 0)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->orderBy('date')
            ->get(['id', 'date']);

        $dates = $registers->mapWithKeys(fn (AttendanceRegister $register) => [$register->id => $register->date->toDateString()]);
        $marks = [];

        AttendanceMark::query()
            ->whereIn('attendance_register_id', $registers->modelKeys())
            ->get(['attendance_register_id', 'learner_id', 'status'])
            ->each(function (AttendanceMark $mark) use (&$marks, $dates): void {
                $marks[$dates[$mark->attendance_register_id]][$mark->learner_id] = $mark->status;
            });
        ksort($marks);

        // Days that could have a register, plus any day that has one (an earlier term, for example).
        $known = array_map(fn (Carbon $day) => $day->toDateString(), $days);
        foreach (array_keys($marks) as $date) {
            if (! in_array($date, $known, true)) {
                $days[] = Carbon::parse($date);
            }
        }
        usort($days, fn (Carbon $a, Carbon $b) => $a <=> $b);

        $blank = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
        $perLearner = [];
        $perDay = [];

        foreach ($learners as $learner) {
            $perLearner[$learner->id] = [...$blank, 'marked' => 0, 'rate' => null, 'streak' => 0];
        }

        foreach ($marks as $date => $byLearner) {
            $perDay[$date] = $blank;

            foreach ($byLearner as $learnerId => $status) {
                $perDay[$date][$status->value]++;

                if (! isset($perLearner[$learnerId])) {
                    continue;
                }

                $perLearner[$learnerId][$status->value]++;
                $perLearner[$learnerId]['marked']++;
                // Consecutive absences up to the latest register.
                $perLearner[$learnerId]['streak'] = $status === AttendanceStatus::Absent ? $perLearner[$learnerId]['streak'] + 1 : 0;
            }
        }

        $classTotals = $blank;
        foreach ($perLearner as $learnerId => $counts) {
            $perLearner[$learnerId]['rate'] = $counts['marked'] > 0 ? (int) round(100 * ($counts['present'] + $counts['late']) / $counts['marked']) : null;

            foreach (array_keys($blank) as $key) {
                $classTotals[$key] += $counts[$key];
            }
        }

        $marked = array_sum($classTotals);

        return [
            'days' => $days,
            'marks' => $marks,
            'learners' => $learners,
            'per_learner' => $perLearner,
            'per_day' => $perDay,
            'class' => [
                ...$classTotals,
                'marked_days' => count($marks),
                'open_days' => count(array_filter($days, fn (Carbon $day) => ! isset($marks[$day->toDateString()]))),
                'rate' => $marked > 0 ? (int) round(100 * ($classTotals['present'] + $classTotals['late']) / $marked) : null,
            ],
        ];
    }
}
