<?php

// app/Support/Timetable/SchoolDay.php

namespace App\Support\Timetable;

use App\Models\School;
use Illuminate\Support\Carbon;

/**
 * A school's day: when lessons start, how long they are, the breaks, and which days are school days.
 * Stored on schools.school_day (null = config('teos.school_day')); lesson times are worked out from it.
 */
final class SchoolDay
{
    public const BREAK_KINDS = ['short', 'long', 'lunch'];

    public const MAX_LESSONS = 12;

    /**
     * The school's settings, with TEOS's defaults for anything not set.
     *
     * @return array{start: string, lesson_minutes: int, lessons: int, breaks: array<string, array{after: int, minutes: int}>, days: list<int>}
     */
    public static function settings(?School $school): array
    {
        /** @var array<string, mixed> $defaults */
        $defaults = config('teos.school_day');
        $saved = $school?->school_day ?? [];

        $breaks = [];
        foreach (self::BREAK_KINDS as $kind) {
            $break = $saved['breaks'][$kind] ?? $defaults['breaks'][$kind];
            $breaks[$kind] = ['after' => (int) $break['after'], 'minutes' => (int) $break['minutes']];
        }

        return [
            'start' => (string) ($saved['start'] ?? $defaults['start']),
            'lesson_minutes' => (int) ($saved['lesson_minutes'] ?? $defaults['lesson_minutes']),
            'lessons' => (int) ($saved['lessons'] ?? $defaults['lessons']),
            'breaks' => $breaks,
            'days' => array_values(array_map('intval', $saved['days'] ?? $defaults['days'])),
        ];
    }

    /**
     * The day in order: lessons (numbered) and breaks, with start and end times ("08:00").
     *
     * @param  array{start: string, lesson_minutes: int, lessons: int, breaks: array<string, array{after: int, minutes: int}>, days: list<int>}  $settings
     * @return list<array{kind: string, lesson: int|null, starts: string, ends: string}>
     */
    public static function periods(array $settings): array
    {
        $time = Carbon::createFromFormat('H:i', $settings['start']) ?: Carbon::createFromTime(8);
        $periods = [];

        for ($lesson = 1; $lesson <= $settings['lessons']; $lesson++) {
            $starts = $time->format('H:i');
            $time->addMinutes($settings['lesson_minutes']);
            $periods[] = ['kind' => 'lesson', 'lesson' => $lesson, 'starts' => $starts, 'ends' => $time->format('H:i')];

            foreach ($settings['breaks'] as $kind => $break) {
                if ($break['after'] === $lesson && $break['minutes'] > 0 && $lesson < $settings['lessons']) {
                    $starts = $time->format('H:i');
                    $time->addMinutes($break['minutes']);
                    $periods[] = ['kind' => $kind, 'lesson' => null, 'starts' => $starts, 'ends' => $time->format('H:i')];
                }
            }
        }

        return $periods;
    }

    /**
     * Lesson number => ['starts' => '08:00', 'ends' => '08:40'].
     *
     * @param  array{start: string, lesson_minutes: int, lessons: int, breaks: array<string, array{after: int, minutes: int}>, days: list<int>}  $settings
     * @return array<int, array{starts: string, ends: string}>
     */
    public static function lessonTimes(array $settings): array
    {
        $times = [];

        foreach (self::periods($settings) as $period) {
            if ($period['lesson'] !== null) {
                $times[$period['lesson']] = ['starts' => $period['starts'], 'ends' => $period['ends']];
            }
        }

        return $times;
    }

    /**
     * Day number => "Monday" (only the school's days).
     *
     * @param  list<int>  $days
     * @return array<int, string>
     */
    public static function dayNames(array $days): array
    {
        $names = [];

        foreach ($days as $day) {
            $names[$day] = self::dayName($day);
        }

        return $names;
    }

    public static function dayName(int $day, bool $short = false): string
    {
        return __('timetable.days'.($short ? '_short' : '').'.'.$day);
    }
}
