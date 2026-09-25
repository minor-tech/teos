<?php

// app/Support/Today/TodayList.php

namespace App\Support\Today;

use App\Enums\ScanStatus;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * What a teacher still has to do, for the Today screen and the morning summary email: scans waiting
 * for review (and, from Sprints 1.5 and 1.6, planner tasks due and registers not marked). Only what
 * needs action; nothing is listed just to fill the screen.
 */
final class TodayList
{
    /**
     * @return list<array{key: string, text: string, url: string}>
     */
    public static function pending(User $user, ?Carbon $now = null): array
    {
        $now ??= now();
        $items = [];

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

        return $items;
    }
}
