<?php

// app/Services/Reminders/Sources/MorningSummarySource.php

namespace App\Services\Reminders\Sources;

use App\Enums\ReminderType;
use App\Models\User;
use App\Services\Reminders\Reminder;
use App\Services\Reminders\ReminderSource;
use App\Support\Reminders\ReminderSettings;
use App\Support\SchoolCalendar;
use App\Support\Timetable\MyTimetable;
use App\Support\Today\TodayList;
use Illuminate\Support\Carbon;

/**
 * The morning summary email (default 06:30, school days in term): today's lessons and what is
 * waiting. Skipped when there is nothing to say. Teachers without an email address don't get it.
 */
class MorningSummarySource implements ReminderSource
{
    public function __construct(private SchoolCalendar $calendar) {}

    public function due(Carbon $now): iterable
    {
        if (! $this->calendar->isTermDay($now)) {
            return;
        }

        $grace = (int) config('teos.reminders.grace_minutes');
        $time = $now->format('H:i');

        $users = User::query()
            ->whereNotNull('school_id')
            ->where('is_active', true)
            ->with('school')
            ->lazyById(200);

        foreach ($users as $user) {
            $settings = ReminderSettings::for($user);

            if (! $settings->enabled(ReminderType::MorningSummary) || $settings->email() === null) {
                continue;
            }

            $sendAt = $now->copy()->setTimeFromTimeString($settings->morningSummaryTime());

            if ($now->lt($sendAt) || $now->gt($sendAt->copy()->addMinutes($grace))) {
                continue;
            }

            $today = MyTimetable::today($user, $now);
            $lines = [];

            foreach ($today['periods'] as $period) {
                if ($period['slot'] !== null) {
                    $lines[] = $period['starts'].'  '.$period['slot']->label();
                }
            }

            foreach (TodayList::pending($user, $now, registers: false) as $item) {
                $lines[] = $item['text'];
            }

            if ($lines === [] || ! $today['school_day']) {
                continue;
            }

            yield new Reminder(
                user: $user,
                type: ReminderType::MorningSummary,
                key: 'summary:'.$now->toDateString(),
                title: __('reminders.summary_title', ['date' => $now->translatedFormat('l j F')]),
                lines: $lines,
                url: route('home'),
            );
        }
    }
}
