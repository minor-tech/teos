<?php

// app/Actions/Timetable/SaveTimetableDay.php

namespace App\Actions\Timetable;

use App\Models\TimetableSlot;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\Timetable\MyTimetable;
use App\Support\Timetable\SchoolDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Sets a teacher's lessons for one day, and copies a day to other days. A lesson can only hold
 * something the teacher teaches (one of their teaching assignments); empty = a free lesson.
 */
class SaveTimetableDay
{
    /**
     * @param  array<string, mixed>  $lessons  lesson number => "classId-areaId" or ""
     *
     * @throws ValidationException
     */
    public function handle(User $teacher, int $day, array $lessons): int
    {
        Gate::forUser($teacher)->authorize('create', TimetableSlot::class);

        $settings = SchoolDay::settings($teacher->school);
        $this->checkDay($day, $settings['days']);

        $options = MyTimetable::options($teacher);
        $wanted = [];
        $errors = [];

        foreach ($lessons as $lesson => $choice) {
            $lesson = (int) $lesson;
            $choice = is_scalar($choice) ? (string) $choice : '';

            if ($lesson < 1 || $lesson > $settings['lessons']) {
                continue;
            }

            if ($choice === '') {
                continue;
            }

            if (! isset($options[$choice])) {
                $errors["lessons.{$lesson}"] = __('timetable.not_yours');

                continue;
            }

            $wanted[$lesson] = array_map('intval', explode('-', $choice, 2));
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $this->replaceDay($teacher, $day, $wanted);

        return count($wanted);
    }

    /**
     * Copies one day's lessons over other days (their lessons are replaced).
     *
     * @param  list<mixed>  $toDays
     * @return int how many days were changed
     *
     * @throws ValidationException
     */
    public function copy(User $teacher, int $fromDay, array $toDays): int
    {
        Gate::forUser($teacher)->authorize('create', TimetableSlot::class);

        $settings = SchoolDay::settings($teacher->school);
        $this->checkDay($fromDay, $settings['days']);
        $toDays = array_values(array_diff(array_unique(array_map('intval', array_filter($toDays, 'is_numeric'))), [$fromDay]));

        if ($toDays === [] || array_diff($toDays, $settings['days']) !== []) {
            throw ValidationException::withMessages(['days' => __('timetable.choose_days')]);
        }

        $wanted = MyTimetable::slots($teacher, $fromDay)
            ->mapWithKeys(fn (TimetableSlot $slot) => [$slot->lesson => [$slot->school_class_id, $slot->learning_area_id]])
            ->all();

        DB::transaction(function () use ($teacher, $toDays, $wanted): void {
            foreach ($toDays as $day) {
                $this->replaceDay($teacher, $day, $wanted);
            }
        });

        return count($toDays);
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $wanted  lesson => [class id, learning area id]
     */
    private function replaceDay(User $teacher, int $day, array $wanted): void
    {
        DB::transaction(fn () => app(CurrentSchool::class)->runFor($teacher->school_id, function () use ($teacher, $day, $wanted): void {
            TimetableSlot::acrossSchools()->where('teacher_id', $teacher->id)->where('day', $day)->delete();

            foreach ($wanted as $lesson => [$classId, $areaId]) {
                (new TimetableSlot)->forceFill([
                    'school_id' => $teacher->school_id,
                    'teacher_id' => $teacher->id,
                    'day' => $day,
                    'lesson' => $lesson,
                    'school_class_id' => $classId,
                    'learning_area_id' => $areaId,
                ])->save();
            }
        }));
    }

    /**
     * @param  list<int>  $days
     *
     * @throws ValidationException
     */
    private function checkDay(int $day, array $days): void
    {
        if (! in_array($day, $days, true)) {
            throw ValidationException::withMessages(['day' => __('timetable.not_a_school_day')]);
        }
    }
}
