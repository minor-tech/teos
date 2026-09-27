<?php

// app/Support/Today/TodayList.php

namespace App\Support\Today;

use App\Enums\SbaStatus;
use App\Enums\ScanStatus;
use App\Models\AttendanceRegister;
use App\Models\SbaScheduleEntry;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Models\Task;
use App\Models\User;
use App\Support\Assessment\SbaTracker;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\RegisterDays;
use Illuminate\Support\Carbon;

/**
 * What a teacher still has to do, for the Today screen and the morning summary email: scans waiting
 * for review, planner tasks due today or overdue, KNEC SBA work due within two weeks or late, and the latest school day's registers not marked (class teachers). Only what
 * needs action; nothing is listed just to fill the screen.
 */
final class TodayList
{
    /** KNEC SBA upload dates this close show on Today. */
    public const SBA_DAYS_AHEAD = 14;

    /**
     * @param  bool  $registers  include today's unmarked registers (not in the early-morning email)
     * @return list<array{key: string, text: string, url: string}>
     */
    public static function pending(User $user, ?Carbon $now = null, bool $registers = true): array
    {
        $now ??= now();
        $items = [];

        // Class registers (the daily roll) not marked, for the classes this teacher is class teacher of: today's on a
        // school day, otherwise the most recent school day's (a weekend or a public holiday in term).
        $classes = $registers ? ClassRoll::classTeacherOf($user, $now->year)->get() : collect();
        if ($registers && $classes->isNotEmpty()) {
            $days = app(RegisterDays::class);

            foreach ($classes as $class) {
                $day = self::registerDay($days, $class, $now);
                if ($day === null) {
                    continue;
                }

                $marked = AttendanceRegister::acrossSchools()->ofClassRegisters()->where('school_class_id', $class->id)->whereDate('date', $day->toDateString())->exists();
                if (! $marked) {
                    $isToday = $day->isSameDay($now);
                    $items[] = [
                        'key' => 'register-'.$class->id,
                        'text' => $isToday
                            ? __('today.register_not_marked', ['class' => $class->name])
                            : __('today.register_not_marked_day', ['class' => $class->name, 'day' => $day->translatedFormat('l j M')]),
                        'url' => route('attendance.show', $isToday ? $class : [$class, 'date' => $day->toDateString()]),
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
     * Today when it can have a register, otherwise the most recent school day of the last week that can (none in
     * the holidays).
     */
    private static function registerDay(RegisterDays $days, SchoolClass $class, Carbon $now): ?Carbon
    {
        for ($back = 0; $back <= 6; $back++) {
            $day = $now->copy()->subDays($back)->startOfDay();
            if ($days->problem($class, $day, $now) === null) {
                return $day;
            }
        }

        return null;
    }

    /**
     * One line when KNEC SBA work is late, or its last upload date is within two weeks and it isn't uploaded yet
     * (tracker statuses "open", "scores in TEOS" and "overdue"). Nothing when no entry is that close.
     *
     * @return array{key: string, text: string, url: string}|null
     */
    private static function sbaMissing(User $user, Carbon $now): ?array
    {
        $close = SbaScheduleEntry::query()
            ->whereYear('opens_on', $now->year)
            ->whereDate('opens_on', '<=', $now->toDateString())
            ->whereDate('upload_by', '<=', $now->copy()->addDays(self::SBA_DAYS_AHEAD)->toDateString())
            ->exists();

        if (! $close) {
            return null;
        }

        $cards = array_filter(
            SbaTracker::forUser($user, $now),
            fn (array $card) => $card['status']->needsAttention() && $card['upload_in'] <= self::SBA_DAYS_AHEAD,
        );

        if ($cards === []) {
            return null;
        }

        $late = count(array_filter($cards, fn (array $card) => $card['status'] === SbaStatus::Overdue));
        $next = min(array_map(fn (array $card) => $card['entry']->upload_by, $cards));

        return [
            'key' => 'sba',
            'text' => $late > 0
                ? trans_choice('today.sba_late', $late, ['count' => $late])
                : trans_choice('today.sba_missing', count($cards), ['count' => count($cards), 'date' => $next->translatedFormat('j M')]),
            'url' => route('sba.index', $late > 0 ? ['status' => SbaStatus::Overdue->value] : []),
        ];
    }
}
