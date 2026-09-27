<?php

// app/Support/Forms/TlarWeek.php

namespace App\Support\Forms;

use App\Models\Homework;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Models\TlarEntry;
use App\Support\SchoolCalendar;
use App\Support\Timetable\SchoolDay;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * One week of the TSC Teacher Lesson Attendance Register for a class, from the timetable: the school, class, year,
 * term and week, the dates Monday to Friday, and each lesson with its learning area, time and teacher. The class
 * secretary's columns (time in, time out, assignment given) come from entries when the school keeps them in
 * TEOS, otherwise they stay blank for writing; "assignment given" is also Yes when homework was set that day.
 * The deputy head's analysis: lessons scheduled, taught and not taught (only when entries exist).
 */
final class TlarWeek
{
    /**
     * @return array{
     *     class: SchoolClass, monday: Carbon, days: array<int, Carbon>, term: Term|null, week: int|null,
     *     lessons: array<int, array{starts: string, ends: string}>,
     *     grid: array<int, array<int, array{area: string, teacher: string, area_id: int, teacher_id: int, entry: TlarEntry|null, assignment: bool}>>,
     *     totals: array{scheduled: int, taught: int, not_taught: int, recorded: int},
     * }
     */
    public static function for(SchoolClass $class, Carbon $anyDay): array
    {
        $school = School::query()->find($class->school_id);
        $settings = SchoolDay::settings($school);
        $monday = $anyDay->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();

        $days = [];
        foreach ($settings['days'] as $day) {
            if ($day <= 5) {
                $days[$day] = $monday->copy()->addDays($day - 1);
            }
        }

        $term = app(SchoolCalendar::class)->currentTerm($monday->copy()->addDays(2)) ?? app(SchoolCalendar::class)->currentTerm($monday);
        $week = $term?->starts_on ? (int) floor($term->starts_on->copy()->startOfWeek(Carbon::MONDAY)->diffInDays($monday) / 7) + 1 : null;

        $slots = TimetableSlot::acrossSchools()
            ->where('school_class_id', $class->id)
            ->whereIn('day', array_keys($days))
            ->with(['teacher:id,name', 'learningArea' => fn ($query) => $query->withoutGlobalScopes()->select('id', 'name')])
            ->get();

        $entries = TlarEntry::acrossSchools()
            ->where('school_class_id', $class->id)
            ->whereBetween('date', [$monday->toDateString(), $monday->copy()->addDays(4)->toDateString()])
            ->get()
            ->keyBy(fn (TlarEntry $entry) => $entry->date->toDateString().'|'.$entry->lesson);

        $homework = Schema::hasTable('homework')
            ? Homework::acrossSchools()->where('school_class_id', $class->id)->whereBetween('set_on', [$monday->toDateString(), $monday->copy()->addDays(4)->toDateString()])->get(['learning_area_id', 'set_on'])
                ->map(fn ($item) => $item->set_on->toDateString().'|'.$item->learning_area_id)->all()
            : [];

        $grid = [];
        $totals = ['scheduled' => 0, 'taught' => 0, 'not_taught' => 0, 'recorded' => 0];

        foreach ($slots as $slot) {
            $date = $days[$slot->day]->toDateString();
            $entry = $entries->get($date.'|'.$slot->lesson);
            $grid[$slot->day][$slot->lesson] = [
                'area' => (string) $slot->learningArea?->name,
                'teacher' => (string) $slot->teacher?->name,
                'area_id' => $slot->learning_area_id,
                'teacher_id' => $slot->teacher_id,
                'entry' => $entry,
                'assignment' => $entry?->assignment_given ?? in_array($date.'|'.$slot->learning_area_id, $homework, true),
            ];

            $totals['scheduled']++;
            if ($entry?->taught !== null) {
                $totals['recorded']++;
                $totals[$entry->taught ? 'taught' : 'not_taught']++;
            }
        }

        return [
            'class' => $class,
            'monday' => $monday,
            'days' => $days,
            'term' => $term,
            'week' => $week,
            'lessons' => SchoolDay::lessonTimes($settings),
            'grid' => $grid,
            'totals' => $totals,
        ];
    }
}
