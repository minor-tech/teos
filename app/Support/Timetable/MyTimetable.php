<?php

// app/Support/Timetable/MyTimetable.php

namespace App\Support\Timetable;

use App\Models\TeachingAssignment;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A teacher's own timetable, read from their slots and their school's day. Used by the timetable
 * screens and, from Sprint 1.4, the today screen and lesson reminders.
 */
final class MyTimetable
{
    /**
     * What the teacher can put in a lesson: their teaching assignments, "classId-areaId" => "Grade 7 East · Mathematics".
     *
     * @return array<string, string>
     */
    public static function options(User $teacher): array
    {
        return TeachingAssignment::acrossSchools()
            ->where('school_id', $teacher->school_id)
            ->where('teacher_id', $teacher->id)
            ->with(['schoolClass' => fn ($query) => $query->withoutGlobalScopes()->with('stream'), 'learningArea' => fn ($query) => $query->withoutGlobalScopes()])
            ->get()
            ->sortBy(fn (TeachingAssignment $assignment) => sprintf('%04d-%d-%s-%s', 9999 - (int) $assignment->schoolClass?->year, (int) $assignment->schoolClass?->grade->value, $assignment->schoolClass?->stream?->name, $assignment->learningArea?->name))
            ->mapWithKeys(fn (TeachingAssignment $assignment) => [
                self::key($assignment->school_class_id, $assignment->learning_area_id) => __('timetable.slot', [
                    'class' => $assignment->schoolClass?->name ?? '?',
                    'area' => $assignment->learningArea?->name ?? '?',
                ]),
            ])
            ->all();
    }

    public static function key(int $classId, int $areaId): string
    {
        return $classId.'-'.$areaId;
    }

    /**
     * The teacher's slots, day => lesson => slot.
     *
     * @return array<int, array<int, TimetableSlot>>
     */
    public static function grid(User $teacher): array
    {
        $grid = [];

        foreach (self::slots($teacher) as $slot) {
            $grid[$slot->day][$slot->lesson] = $slot;
        }

        return $grid;
    }

    /**
     * @return Collection<int, TimetableSlot>
     */
    public static function slots(User $teacher, ?int $day = null): Collection
    {
        return TimetableSlot::acrossSchools()
            ->where('school_id', $teacher->school_id)
            ->where('teacher_id', $teacher->id)
            ->when($day !== null, fn ($query) => $query->where('day', $day))
            ->with(['schoolClass.stream', 'learningArea'])
            ->orderBy('day')
            ->orderBy('lesson')
            ->get();
    }

    /**
     * One day as the teacher lives it: every lesson and break with its times, and what they teach.
     *
     * @return list<array{kind: string, lesson: int|null, starts: string, ends: string, slot: TimetableSlot|null}>
     */
    public static function day(User $teacher, int $day): array
    {
        $settings = SchoolDay::settings($teacher->school);
        $slots = self::slots($teacher, $day)->keyBy('lesson');

        return array_map(fn (array $period) => [...$period, 'slot' => $period['lesson'] !== null ? $slots->get($period['lesson']) : null], SchoolDay::periods($settings));
    }

    /**
     * Today's lessons with the one on now and the next one (for the today screen and reminders).
     * Not a school day: no lessons.
     *
     * @return array{school_day: bool, periods: list<array{kind: string, lesson: int|null, starts: string, ends: string, slot: TimetableSlot|null}>, current: array<string, mixed>|null, next: array<string, mixed>|null}
     */
    public static function today(User $teacher, ?Carbon $now = null): array
    {
        $now ??= now();
        $settings = SchoolDay::settings($teacher->school);

        if (! in_array($now->dayOfWeekIso, $settings['days'], true)) {
            return ['school_day' => false, 'periods' => [], 'current' => null, 'next' => null];
        }

        $periods = self::day($teacher, $now->dayOfWeekIso);
        $time = $now->format('H:i');
        $current = null;
        $next = null;

        foreach ($periods as $period) {
            if ($period['slot'] === null) {
                continue;
            }

            if ($period['starts'] <= $time && $time < $period['ends']) {
                $current = $period;
            } elseif ($period['starts'] > $time && $next === null) {
                $next = $period;
            }
        }

        return ['school_day' => true, 'periods' => $periods, 'current' => $current, 'next' => $next];
    }
}
