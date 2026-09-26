<?php

// app/Support/Today/TodayList.php

namespace App\Support\Today;

use App\Enums\ScanStatus;
use App\Models\AttendanceRegister;
use App\Models\SbaDeadline;
use App\Models\Scan;
use App\Models\Task;
use App\Models\User;
use App\Support\Assessment\SbaTracker;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\RegisterDays;
use Illuminate\Support\Carbon;

/**
 * What a teacher still has to do, for the Today screen and the morning summary email: scans waiting
 * for review, planner tasks due today or overdue, SBA deadlines in the next two weeks with learners missing a
 * score, and today's registers not marked (class teachers). Only what
 * needs action; nothing is listed just to fill the screen.
 */
final class TodayList
{
    /** SBA deadlines this close show on Today. */
    public const SBA_DAYS_AHEAD = 14;

    /**
     * @param  bool  $registers  include today's unmarked registers (not in the early-morning email)
     * @return list<array{key: string, text: string, url: string}>
     */
    public static function pending(User $user, ?Carbon $now = null, bool $registers = true): array
    {
        $now ??= now();
        $items = [];

        // Class registers (the daily roll) not marked today, for the classes this teacher is class teacher of.
        $classes = $registers ? ClassRoll::classTeacherOf($user, $now->year)->get() : collect();
        if ($registers && $classes->isNotEmpty() && ! $now->isWeekend()) {
            $marked = AttendanceRegister::acrossSchools()
                ->ofClassRegisters()
                ->whereIn('school_class_id', $classes->modelKeys())
                ->whereDate('date', $now->toDateString())
                ->pluck('school_class_id')
                ->flip();
            $days = app(RegisterDays::class);

            foreach ($classes as $class) {
                if (! $marked->has($class->id) && $days->problem($class, $now) === null) {
                    $items[] = [
                        'key' => 'register-'.$class->id,
                        'text' => __('today.register_not_marked', ['class' => $class->name]),
                        'url' => route('attendance.show', $class),
                    ];
                }
            }
        }

        $scans = Scan::acrossSchools()
            ->where('user_id', $user->id)
            ->where('status', ScanStatus::Ready->value)
            ->count();

        if ($scans > 0) {
            $items[] = [
                'key' => 'scans',
                'text' => trans_choice('today.scans_waiting', $scans, ['count' => $scans]),
                'url' => route('scans.index'),
            ];
        }

        $tasks = Task::acrossSchools()
            ->where('user_id', $user->id)
            ->whereNull('done_at')
            ->whereDate('due_on', '<=', $now->toDateString())
            ->count();

        if ($tasks > 0) {
            $items[] = [
                'key' => 'tasks',
                'text' => trans_choice('today.tasks_due', $tasks, ['count' => $tasks]),
                'url' => route('planner.index'),
            ];
        }

        $sba = self::sbaMissing($user, $now);
        if ($sba !== null) {
            $items[] = $sba;
        }

        return $items;
    }

    /**
     * One line for every class and learning area with learners missing an SBA score before a
     * deadline in the next two weeks. Nothing is checked when no deadline is that close.
     *
     * @return array{key: string, text: string, url: string}|null
     */
    private static function sbaMissing(User $user, Carbon $now): ?array
    {
        $close = SbaDeadline::query()
            ->whereDate('due_on', '>=', $now->toDateString())
            ->whereDate('due_on', '<=', $now->copy()->addDays(self::SBA_DAYS_AHEAD)->toDateString())
            ->exists();

        if (! $close) {
            return null;
        }

        $subjects = array_filter(
            SbaTracker::forUser($user, $now),
            fn (array $subject) => $subject['deadline'] !== null
                && $subject['needs_attention']
                && $subject['deadline']->due_on->gte($now->copy()->startOfDay())
                && $subject['deadline']->due_on->lte($now->copy()->addDays(self::SBA_DAYS_AHEAD)),
        );

        if ($subjects === []) {
            return null;
        }

        $next = min(array_map(fn (array $subject) => $subject['deadline']->due_on, $subjects));

        return [
            'key' => 'sba',
            'text' => trans_choice('today.sba_missing', count($subjects), ['count' => count($subjects), 'date' => $next->translatedFormat('j M')]),
            'url' => route('sba.index'),
        ];
    }
}
