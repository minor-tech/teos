<?php

// app/Actions/Today/RecordDailyStats.php

namespace App\Actions\Today;

use App\Models\DailyStat;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps one row per teacher per day with Today's small numbers (scans to check, SBA gaps, tasks due), written
 * when Today is opened, and returns each number's recent history for the cards' sparklines and trends.
 * Only real saved days count: with no earlier day there is no trend. Rows are always found by the teacher's own
 * user_id (so they follow a teacher who changes school), never by school.
 */
final class RecordDailyStats
{
    /** Days of history drawn in a sparkline (today included). */
    public const POINTS = 7;

    /**
     * @param  array{scans: int, sba: int, tasks: int}  $today
     * @return array<'scans'|'sba'|'tasks', array{points: list<int>, change: int|null, since: Carbon|null}>
     */
    public function handle(User $user, array $today, ?Carbon $now = null): array
    {
        $date = ($now ?? now())->copy()->startOfDay();
        $values = ['scans' => $today['scans'], 'sba' => $today['sba'], 'tasks' => $today['tasks']];

        // Before the daily_stats migration has been run: no history, so no trends (never a guess).
        if (! once(fn () => Schema::hasTable((new DailyStat)->getTable()))) {
            return array_map(fn () => ['points' => [], 'change' => null, 'since' => null], $values);
        }

        $row = DailyStat::acrossSchools()->where('user_id', $user->id)->whereDate('date', $date->toDateString())->first() ?? (new DailyStat)->forceFill([
            'school_id' => $user->school_id,
            'user_id' => $user->id,
            'date' => $date->toDateString(),
        ]);

        $row->forceFill($values);
        if ($row->isDirty()) {
            $row->save();
        }

        $rows = DailyStat::acrossSchools()
            ->where('user_id', $user->id)
            ->where('date', '<=', $date->copy()->endOfDay()->toDateTimeString())
            ->orderByDesc('date')
            ->limit(self::POINTS)
            ->get(['date', 'scans', 'sba', 'tasks'])
            ->reverse()
            ->values();

        $previous = $rows->count() > 1 ? $rows[$rows->count() - 2] : null;

        $history = [];
        foreach ($values as $key => $value) {
            $history[$key] = [
                'points' => $rows->pluck($key)->map(fn ($point) => (int) $point)->all(),
                'change' => $previous ? $value - (int) $previous->{$key} : null,
                'since' => $previous?->date,
            ];
        }

        return $history;
    }
}
