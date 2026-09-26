<?php

// app/Support/Today/TodayStats.php

namespace App\Support\Today;

use App\Enums\AttendanceStatus;
use App\Enums\Permission;
use App\Enums\ScanStatus;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\Scan;
use App\Models\Task;
use App\Models\User;
use App\Support\Assessment\SbaTracker;
use App\Support\Attendance\ClassRoll;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The numbers at the top of the Today screen: today's attendance in the teacher's registers,
 * scans to check, SBA gaps, planner tasks due, and attendance this week against last week (the chart).
 * Registers counted are the classes the teacher keeps the register for (class teacher, or owner in teacher mode).
 */
final class TodayStats
{
    /**
     * @return array{
     *     attendance: array{present: int, total: int, rate: int|null, marked: int, classes: int},
     *     scans: int, tasks: int, sba: int,
     *     week: array{days: list<string>, this: list<int|null>, last: list<int|null>},
     *     progress: array{days: list<array{label: string, marked: int, share: int|null}>, registers: array{done: int, due: int}, tasks: array{done: int, total: int}}
     * }
     */
    public static function for(User $user, ?Carbon $now = null): array
    {
        $now ??= now();
        $classIds = ClassRoll::classTeacherOf($user, $now->year)->pluck('id')->all();

        $today = self::attendanceBetween($classIds, $now->copy()->startOfDay(), $now->copy()->endOfDay());
        $present = (int) ($today->first()->attended ?? 0);
        $total = (int) ($today->first()->total ?? 0);

        return [
            'attendance' => [
                'present' => $present,
                'total' => $total,
                'rate' => $total > 0 ? (int) round($present / $total * 100) : null,
                'marked' => $classIds === [] ? 0 : AttendanceRegister::acrossSchools()->whereIn('school_class_id', $classIds)->whereDate('date', $now->toDateString())->count(),
                'classes' => count($classIds),
            ],
            'scans' => Scan::acrossSchools()->where('user_id', $user->id)->where('status', ScanStatus::Ready->value)->count(),
            'tasks' => Task::acrossSchools()->where('user_id', $user->id)->whereNull('done_at')->whereDate('due_on', '<=', $now->toDateString())->count(),
            'sba' => $user->checkPermissionTo(Permission::AssessmentsManage->value)
                ? count(array_filter(SbaTracker::forUser($user, $now), fn (array $subject) => $subject['needs_attention']))
                : 0,
            'week' => self::week($classIds, $now),
            'progress' => self::progress($user, $classIds, $now),
        ];
    }

    /**
     * Attendance rate (%) for each school day, Monday to Friday, this week and last week.
     *
     * @param  list<int>  $classIds
     * @return array{days: list<string>, this: list<int|null>, last: list<int|null>}
     */
    private static function week(array $classIds, Carbon $now): array
    {
        $monday = $now->copy()->startOfWeek(Carbon::MONDAY);
        $rows = self::attendanceBetween($classIds, $monday->copy()->subWeek(), $monday->copy()->addDays(4)->endOfDay(), byDay: true)
            ->keyBy(fn (object $row) => Carbon::parse($row->date)->toDateString());

        $rate = function (Carbon $day) use ($rows): ?int {
            $row = $rows->get($day->toDateString());

            return $row && $row->total > 0 ? (int) round($row->attended / $row->total * 100) : null;
        };

        $days = $thisWeek = $lastWeek = [];
        for ($i = 0; $i < 5; $i++) {
            $day = $monday->copy()->addDays($i);
            $days[] = $day->translatedFormat('D');
            $thisWeek[] = $day->isAfter($now) ? null : $rate($day);
            $lastWeek[] = $rate($day->copy()->subWeek());
        }

        return ['days' => $days, 'this' => $thisWeek, 'last' => $lastWeek];
    }

    /**
     * This week so far: registers marked each school day (against the teacher's classes) and planner tasks
     * due this week that are done. Future days have no share.
     *
     * @param  list<int>  $classIds
     * @return array{days: list<array{label: string, marked: int, share: int|null}>, registers: array{done: int, due: int}, tasks: array{done: int, total: int}}
     */
    private static function progress(User $user, array $classIds, Carbon $now): array
    {
        $monday = $now->copy()->startOfWeek(Carbon::MONDAY);
        $friday = $monday->copy()->addDays(4);
        $marked = $classIds === [] ? collect() : AttendanceRegister::acrossSchools()
            ->whereIn('school_class_id', $classIds)
            ->whereBetween('date', [$monday->toDateString(), $friday->copy()->endOfDay()->toDateTimeString()])
            ->get(['date'])
            ->countBy(fn (AttendanceRegister $register) => Carbon::parse($register->date)->toDateString());

        $classes = count($classIds);
        $days = [];
        $done = $due = 0;
        for ($i = 0; $i < 5; $i++) {
            $day = $monday->copy()->addDays($i);
            $count = min($classes, (int) $marked->get($day->toDateString(), 0));
            $past = ! $day->isAfter($now->copy()->endOfDay());
            $days[] = ['label' => $day->translatedFormat('D'), 'marked' => $count, 'share' => $past && $classes > 0 ? (int) round($count / $classes * 100) : null];
            if ($past) {
                $done += $count;
                $due += $classes;
            }
        }

        $tasks = Task::acrossSchools()->where('user_id', $user->id)->whereBetween('due_on', [$monday->toDateString(), $friday->copy()->addDays(2)->endOfDay()->toDateTimeString()]);

        return [
            'days' => $days,
            'registers' => ['done' => $done, 'due' => $due],
            'tasks' => ['done' => (clone $tasks)->whereNotNull('done_at')->count(), 'total' => $tasks->count()],
        ];
    }

    /**
     * @param  list<int>  $classIds
     * @return Collection<int, object{date?: string, attended: int, total: int}>
     */
    private static function attendanceBetween(array $classIds, Carbon $from, Carbon $to, bool $byDay = false): Collection
    {
        if ($classIds === []) {
            return collect();
        }

        $attended = array_map(fn (AttendanceStatus $status) => $status->value, array_filter(AttendanceStatus::cases(), fn (AttendanceStatus $status) => $status->attended()));
        $marks = (new AttendanceMark)->getTable();
        $registers = (new AttendanceRegister)->getTable();

        return DB::table($marks)
            ->join($registers, "{$registers}.id", '=', "{$marks}.attendance_register_id")
            ->whereIn("{$registers}.school_class_id", $classIds)
            ->whereBetween("{$registers}.date", [$from->toDateString(), $to->copy()->endOfDay()->toDateTimeString()])
            ->when($byDay, fn ($query) => $query->groupBy("{$registers}.date")->addSelect("{$registers}.date"))
            ->selectRaw('SUM(CASE WHEN '.$marks.'.status IN ('.implode(',', array_fill(0, count($attended), '?')).') THEN 1 ELSE 0 END) AS attended', array_values($attended))
            ->selectRaw('COUNT(*) AS total')
            ->get();
    }
}
