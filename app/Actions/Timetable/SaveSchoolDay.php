<?php

// app/Actions/Timetable/SaveSchoolDay.php

namespace App\Actions\Timetable;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\User;
use App\Support\Audit;
use App\Support\Timetable\SchoolDay;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Sets the school's day (start, lesson length, number of lessons, breaks, school days), shared by
 * all its teachers. Who may: in a claimed school, its school admin; in a teacher-mode school or a
 * personal workspace, any (confirmed) teacher there.
 */
class SaveSchoolDay
{
    public static function allowed(User $user): bool
    {
        $school = $user->school;

        if ($school === null || $user->awaiting_approval || ! $user->checkPermissionTo(Permission::SchoolDayManage->value)) {
            return false;
        }

        return $school->status === SchoolStatus::Claimed
            ? $user->hasRole(Role::SchoolAdmin->value)
            : true;
    }

    /**
     * @param  array<string, mixed>  $input  start, lesson_minutes, lessons, breaks[kind][after|minutes], days[]
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $actor, array $input): void
    {
        if (! self::allowed($actor)) {
            throw new AuthorizationException;
        }

        $rules = [
            'start' => ['required', 'date_format:H:i', 'after_or_equal:05:00', 'before_or_equal:12:00'],
            'lesson_minutes' => ['required', 'integer', 'between:20,90'],
            'lessons' => ['required', 'integer', 'between:1,'.SchoolDay::MAX_LESSONS],
            'days' => ['required', 'array', 'min:1', 'max:6'],
            'days.*' => ['integer', 'between:1,6', 'distinct'],
        ];
        foreach (SchoolDay::BREAK_KINDS as $kind) {
            $rules["breaks.{$kind}.after"] = ['required', 'integer', 'between:0,'.(SchoolDay::MAX_LESSONS - 1)];
            $rules["breaks.{$kind}.minutes"] = ['required', 'integer', 'between:0,120'];
        }

        $data = Validator::make($input, $rules, ['days.required' => __('timetable.school_day.days_required')])->validate();

        $days = array_map('intval', $data['days']);
        sort($days);

        $breaks = [];
        foreach (SchoolDay::BREAK_KINDS as $kind) {
            $breaks[$kind] = ['after' => (int) $data['breaks'][$kind]['after'], 'minutes' => (int) $data['breaks'][$kind]['minutes']];
        }

        $settings = [
            'start' => $data['start'],
            'lesson_minutes' => (int) $data['lesson_minutes'],
            'lessons' => (int) $data['lessons'],
            'breaks' => $breaks,
            'days' => $days,
        ];

        $periods = SchoolDay::periods($settings);
        if (end($periods)['ends'] > '19:00' || end($periods)['ends'] < $settings['start']) {
            throw ValidationException::withMessages(['lessons' => __('timetable.school_day.too_long')]);
        }

        $school = $actor->school;
        $before = $school->school_day;
        $school->forceFill(['school_day' => $settings])->save();

        Audit::record('school_day.updated', $actor, $school, ['before' => $before, 'after' => $settings]);
    }
}
