<?php

// app/Support/Today/TodayList.php

namespace App\Support\Today;

use App\Enums\ScanStatus;
use App\Models\AttendanceRegister;
use App\Models\Scan;
use App\Models\Task;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\RegisterDays;
use Illuminate\Support\Carbon;

/**
 * What a teacher still has to do, for the Today screen and the morning summary email: scans waiting
 * for review, planner tasks due today or overdue, and today's registers not marked (class teachers). Only what
 * needs action; nothing is listed just to fill the screen.
 */
final class TodayList
{
    /**
     * @param  bool  $registers  include today's unmarked registers (not in the early-morning email)
     * @return list<array{key: string, text: string, url: string}>
     */
    public static function pending(User $user, ?Carbon $now = null, bool $registers = true): array
    {
        $now ??= now();
        $items = [];

        // Registers not marked today, for the classes this teacher is class teacher of.
        $classes = $registers ? ClassRoll::classTeacherOf($user, $now->year)->get() : collect();
        if ($registers && $classes->isNotEmpty() && ! $now->isWeekend()) {
            $marked = AttendanceRegister::acrossSchools()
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

        return $items;
    }
}
