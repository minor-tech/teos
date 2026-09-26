<?php

// app/Actions/Admin/PlatformTrends.php

namespace App\Actions\Admin;

use App\Models\AiCall;
use App\Models\AuditLog;
use App\Models\Scan;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The console charts: the last eight weeks (Monday to Sunday), oldest first. New teachers and schools,
 * teachers who signed in, AI cost, and how often teachers corrected what a scan read.
 * Grouped in PHP from one small query each, so it works the same on MySQL and SQLite.
 */
final class PlatformTrends
{
    public const WEEKS = 8;

    /**
     * @return array{
     *     labels: list<string>, new_teachers: list<int>, new_schools: list<int>, active_teachers: list<int>,
     *     ai_cost_usd: list<float>, correction_rate: list<float|null>
     * }
     */
    public function handle(?Carbon $now = null): array
    {
        $now ??= now();
        $weeks = collect(range(self::WEEKS - 1, 0))->map(fn (int $ago) => $now->copy()->startOfWeek(Carbon::MONDAY)->subWeeks($ago));
        $from = $weeks->first();
        $week = fn (Carbon|string|null $date): ?string => $date ? Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString() : null;
        $count = fn (Collection $dates) => $weeks->map(fn (Carbon $start) => $dates->filter(fn ($date) => $week($date) === $start->toDateString())->count())->all();

        $teacherIds = User::query()->whereNotNull('school_id')->select('id');

        $logins = AuditLog::query()
            ->where('action', 'user.login')
            ->where('created_at', '>=', $from)
            ->whereIn('actor_id', $teacherIds)
            ->get(['actor_id', 'created_at'])
            ->groupBy(fn (AuditLog $log) => $week($log->created_at));

        $aiCalls = AiCall::query()->where('created_at', '>=', $from)->get(['cost_micro_usd', 'created_at'])->groupBy(fn (AiCall $call) => $week($call->created_at));

        $scans = Scan::acrossSchools()
            ->where('updated_at', '>=', $from)
            ->whereNotNull('fields_read')
            ->where('fields_read', '>', 0)
            ->get(['fields_read', 'fields_corrected', 'updated_at'])
            ->groupBy(fn (Scan $scan) => $week($scan->updated_at));

        return [
            'labels' => $weeks->map(fn (Carbon $start) => $start->translatedFormat('j M'))->all(),
            'new_teachers' => $count(User::query()->whereNotNull('school_id')->where('created_at', '>=', $from)->pluck('created_at')),
            'new_schools' => $count(School::query()->where('is_personal', false)->where('created_at', '>=', $from)->pluck('created_at')),
            'active_teachers' => $weeks->map(fn (Carbon $start) => ($logins[$start->toDateString()] ?? collect())->unique('actor_id')->count())->all(),
            'ai_cost_usd' => $weeks->map(fn (Carbon $start) => round(($aiCalls[$start->toDateString()] ?? collect())->sum('cost_micro_usd') / 1_000_000, 2))->all(),
            'correction_rate' => $weeks->map(function (Carbon $start) use ($scans) {
                $group = $scans[$start->toDateString()] ?? collect();
                $read = $group->sum('fields_read');

                return $read > 0 ? round($group->sum('fields_corrected') / $read * 100, 1) : null;
            })->all(),
        ];
    }
}
