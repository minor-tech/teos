<?php

// app/Services/Reminders/Sources/NextLessonSource.php

namespace App\Services\Reminders\Sources;

use App\Enums\ReminderType;
use App\Models\School;
use App\Models\TimetableSlot;
use App\Services\Reminders\Reminder;
use App\Services\Reminders\ReminderSource;
use App\Support\Reminders\ReminderSettings;
use App\Support\SchoolCalendar;
use App\Support\Timetable\SchoolDay;
use Illuminate\Support\Carbon;

/**
 * "Next: Grade 7 East · Mathematics at 09:30", a few minutes (the teacher's choice, default 10)
 * before each lesson in their timetable. Only on school days of the school, in term.
 */
class NextLessonSource implements ReminderSource
{
    public function __construct(private SchoolCalendar $calendar) {}

    public function due(Carbon $now): iterable
    {
        if (! $this->calendar->isTermDay($now)) {
            return;
        }

        $grace = (int) config('teos.reminders.grace_minutes');
        /** @var array<int, array<int, array{starts: string, ends: string}>|null> $times school id => lesson times, or null on a non-school day */
        $times = [];

        $slots = TimetableSlot::acrossSchools()
            ->where('day', $now->dayOfWeekIso)
            ->whereHas('teacher', fn ($query) => $query->where('is_active', true))
            ->with(['teacher', 'schoolClass.stream', 'learningArea'])
            ->orderBy('lesson')
            ->get();

        $schools = School::query()->whereKey($slots->pluck('school_id')->unique())->get()->keyBy('id');

        foreach ($slots as $slot) {
            if (! array_key_exists($slot->school_id, $times)) {
                $settings = SchoolDay::settings($schools->get($slot->school_id));
                $times[$slot->school_id] = in_array($now->dayOfWeekIso, $settings['days'], true) ? SchoolDay::lessonTimes($settings) : null;
            }

            $lessonTime = $times[$slot->school_id][$slot->lesson] ?? null;

            if ($lessonTime === null || $slot->teacher === null) {
                continue;
            }

            $startsAt = $now->copy()->setTimeFromTimeString($lessonTime['starts']);
            $remindAt = $startsAt->copy()->subMinutes(ReminderSettings::for($slot->teacher)->nextLessonMinutes());

            if ($now->lt($remindAt) || $now->gt($remindAt->copy()->addMinutes($grace)) || $now->gte($startsAt)) {
                continue;
            }

            yield new Reminder(
                user: $slot->teacher,
                type: ReminderType::NextLesson,
                key: 'next_lesson:'.$now->toDateString().':'.$slot->lesson,
                title: __('reminders.next_lesson', ['lesson' => $slot->label(), 'time' => $lessonTime['starts']]),
                url: route('timetable.today'),
            );
        }
    }
}
