<?php

// app/Http/Controllers/TimetableController.php

namespace App\Http\Controllers;

use App\Actions\Timetable\SaveSchoolDay;
use App\Actions\Timetable\SaveTimetableDay;
use App\Http\Responses\FormSaved;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Support\Timetable\MyTimetable;
use App\Support\Timetable\SchoolDay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * "My timetable": today, the week, and setting it one day at a time (tap a lesson, pick what you
 * teach, copy a day to other days). Plus the school day (lesson times), shared by the school.
 */
class TimetableController extends Controller
{
    public function today(Request $request): View
    {
        Gate::authorize('create', TimetableSlot::class);

        $user = $this->user($request);
        $today = MyTimetable::today($user);
        $settings = SchoolDay::settings($user->school);

        return view('timetable.today', [
            'today' => $today,
            'hasSlots' => MyTimetable::slots($user)->isNotEmpty(),
            'hasOptions' => MyTimetable::options($user) !== [],
            'nextSchoolDay' => $today['school_day'] ? null : $this->nextSchoolDay($settings['days']),
        ]);
    }

    public function week(Request $request): View
    {
        Gate::authorize('create', TimetableSlot::class);

        $user = $this->user($request);
        $settings = SchoolDay::settings($user->school);

        return view('timetable.week', [
            'days' => $settings['days'],
            'lessonTimes' => SchoolDay::lessonTimes($settings),
            'grid' => MyTimetable::grid($user),
            'today' => now()->dayOfWeekIso,
        ]);
    }

    public function edit(Request $request): View
    {
        Gate::authorize('create', TimetableSlot::class);

        $user = $this->user($request);
        $settings = SchoolDay::settings($user->school);
        $day = in_array($request->integer('day'), $settings['days'], true)
            ? $request->integer('day')
            : (in_array(now()->dayOfWeekIso, $settings['days'], true) ? now()->dayOfWeekIso : $settings['days'][0]);

        return view('timetable.edit', [
            'day' => $day,
            'days' => $settings['days'],
            'periods' => MyTimetable::day($user, $day),
            'options' => MyTimetable::options($user),
        ]);
    }

    public function updateDay(Request $request, int $day, SaveTimetableDay $save): FormSaved
    {
        $count = $save->handle($this->user($request), $day, (array) $request->input('lessons', []));

        return new FormSaved(trans_choice('timetable.day_saved', $count, ['count' => $count, 'day' => SchoolDay::dayName($day)]));
    }

    public function copyDay(Request $request, int $day, SaveTimetableDay $save): FormSaved
    {
        $count = $save->copy($this->user($request), $day, (array) $request->input('days', []));

        return new FormSaved(trans_choice('timetable.copied', $count, ['count' => $count, 'day' => SchoolDay::dayName($day)]), route('timetable.week'));
    }

    public function schoolDay(Request $request): View
    {
        $user = $this->user($request);
        $settings = SchoolDay::settings($user->school);

        return view('timetable.school-day', [
            'settings' => $settings,
            'periods' => SchoolDay::periods($settings),
            'canEdit' => SaveSchoolDay::allowed($user),
            'isDefault' => $user->school?->school_day === null,
        ]);
    }

    public function updateSchoolDay(Request $request, SaveSchoolDay $save): FormSaved
    {
        $save->handle($this->user($request), $request->only(['start', 'lesson_minutes', 'lessons', 'breaks', 'days']));

        return new FormSaved(__('timetable.school_day.saved'), route('school-day.edit'));
    }

    /**
     * @param  list<int>  $days
     */
    private function nextSchoolDay(array $days): ?string
    {
        for ($ahead = 1; $ahead <= 7; $ahead++) {
            $date = now()->addDays($ahead);
            if (in_array($date->dayOfWeekIso, $days, true)) {
                return SchoolDay::dayName($date->dayOfWeekIso);
            }
        }

        return null;
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
