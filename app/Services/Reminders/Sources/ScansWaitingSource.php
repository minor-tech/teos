<?php

// app/Services/Reminders/Sources/ScansWaitingSource.php

namespace App\Services\Reminders\Sources;

use App\Enums\ReminderType;
use App\Enums\ScanStatus;
use App\Models\Scan;
use App\Services\Reminders\Reminder;
use App\Services\Reminders\ReminderSource;
use Illuminate\Support\Carbon;

/**
 * "Your class list photo is ready to check", once per scan, 15 minutes after it was read
 * (not straight away: the teacher is often still on the page).
 */
class ScansWaitingSource implements ReminderSource
{
    private const AFTER_MINUTES = 15;

    public function due(Carbon $now): iterable
    {
        $scans = Scan::acrossSchools()
            ->where('status', ScanStatus::Ready->value)
            ->where('read_at', '<=', $now->copy()->subMinutes(self::AFTER_MINUTES))
            ->where('read_at', '>=', $now->copy()->subDays((int) config('teos.scans.max_retention_days')))
            ->with('user')
            ->get();

        foreach ($scans as $scan) {
            if ($scan->user === null) {
                continue;
            }

            yield new Reminder(
                user: $scan->user,
                type: ReminderType::ScansWaiting,
                key: 'scan:'.$scan->id,
                title: __('reminders.scan_ready', ['kind' => $scan->kind->label()]),
                lines: [__('reminders.scan_ready_help')],
                url: route('scans.show', $scan),
            );
        }
    }
}
