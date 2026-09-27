<?php

// app/Support/Today/TodayStats.php

namespace App\Support\Today;

use App\Enums\AttendanceStatus;
use App\Enums\Permission;
use App\Enums\ScanStatus;
use App\Models\AttendanceBook;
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
 * The numbers at the top of the Today screen: today's attendance in the teacher's Class registers (with the last
 * five school days and the change against the five before), scans to check, SBA gaps and planner tasks due.
 * Registers counted are the classes the teacher keeps the register for (class teacher, or owner in teacher
 * mode). The small cards' trends come from App\Actions\Today\RecordDailyStats.
 */
final class TodayStats
{
    /** School days shown in the "Present today" card, and compared with the same number before them. */
    public const DAYS = 5;

    /**
     * @return array{
     *     attendance: array{present: int, total: int, rate: int|null, marked: int, classes: int, days: list<array{label: string, rate: int|null, today: bool}>, trend: int|null},
     *     scans: int, tasks: int, sba: int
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
                'marked' => $classIds === [] ? 0 : AttendanceRegister::acrossSchools()->ofClassRegisters()->whereIn('school_class_id', $classIds)->whereDate('date', $now->toDateString())->count(),
                'classes' => count($classIds),
                ...self::recent($classIds, $now),
            ],
            'scans' => Scan::acrossSchools()->where('user_id', $user->id)->where('status', ScanStatus::Ready->value)->count(),
            'tasks' => Task::acrossSchools()->where('user_id', $user->id)->whereNull('done_at')->whereDate('due_on', '<=', $now->toDateString())->count(),
            'sba' => $user->checkPermissionTo(Permission::AssessmentsManage->value)
                ? count(array_filter(SbaTracker::forUser($user, $now), fn (array $card) => $card['status']->needsAttention()))
                : 0,
        ];
    }

    /**
     * Attendance rate (%) on each of the last five school days (Monday to Friday, ending today), and the change
     * in points of their average against the five school days before. No registers on a day = no rate; no
     * rates on either side = no trend.
     *
     * @param  list<int>  $classIds
     * @return array{days: list<array{label: string, rate: int|null, today: bool}>, trend: int|null}
     */
    private static function recent(array $classIds, Carbon $now): array
    {
        $schoolDays = [];
        for ($day = $now->copy()->startOfDay(); count($schoolDays) < self::DAYS * 2; $day->subDay()) {
            if (! $day->isWeekend()) {
                array_unshift($schoolDays, $day->copy());
            }
        }

        $rows = self::attendanceBetween($classIds, $schoolDays[0], $schoolDays[count($schoolDays) - 1]->copy()->endOfDay(), byDay: true)
            ->keyBy(fn (object $row) => Carbon::parse($row->date)->toDateString());

        $rate = function (Carbon $day) use ($rows): ?int {
            $row = $rows->get($day->toDateString());

            return $row && $row->total > 0 ? (int) round($row->attended / $row->total * 100) : null;
        };

        $earlier = array_filter(array_map($rate, array_slice($schoolDays, 0, self::DAYS)), fn (?int $value) => $value !== null);
        $shown = array_slice($schoolDays, self::DAYS);
        $days = array_map(fn (Carbon $day) => ['label' => $day->translatedFormat('D'), 'rate' => $rate($day), 'today' => $day->isSameDay($now)], $shown);
        $latest = array_filter(array_column($days, 'rate'), fn (?int $value) => $value !== null);

        return [
            'days' => $days,
            'trend' => $earlier !== [] && $latest !== [] ? (int) round(array_sum($latest) / count($latest) - array_sum($earlier) / count($earlier)) : null,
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
        $books = (new AttendanceBook)->getTable();

        // Dates are compared up to the end of the last day: SQLite keeps a time on them.
        return DB::table($marks)
            ->join($registers, "{$registers}.id", '=', "{$marks}.attendance_register_id")
            // Class registers only (the daily roll): a learner is counted once a day, not once per lesson.
            ->join($books, "{$books}.id", '=', "{$registers}.attendance_book_id")
            ->whereNull("{$books}.learning_area_id")
            ->whereIn("{$registers}.school_class_id", $classIds)
            ->whereBetween("{$registers}.date", [$from->toDateString(), $to->copy()->endOfDay()->toDateTimeString()])
            ->when($byDay, fn ($query) => $query->groupBy("{$registers}.date")->addSelect("{$registers}.date"))
            ->selectRaw('SUM(CASE WHEN '.$marks.'.status IN ('.implode(',', array_fill(0, count($attended), '?')).') THEN 1 ELSE 0 END) AS attended', array_values($attended))
            ->selectRaw('COUNT(*) AS total')
            ->get();
    }
}
