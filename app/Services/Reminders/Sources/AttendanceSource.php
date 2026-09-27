<?php

// app/Services/Reminders/Sources/AttendanceSource.php

namespace App\Services\Reminders\Sources;

use App\Enums\ReminderType;
use App\Models\AttendanceRegister;
use App\Models\User;
use App\Services\Reminders\Reminder;
use App\Services\Reminders\ReminderSource;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\RegisterDays;
use App\Support\Reminders\ReminderSettings;
use Illuminate\Support\Carbon;

/**
 * "Grade 7 East register isn't marked yet", at the class teacher's chosen time (default 10:00),
 * on days a register can be kept: the Class register (the daily roll). Only the class teacher (or the
 * owner of a class without one) is reminded, not the teachers of each learning area.
 */
class AttendanceSource implements ReminderSource
{
    public function __construct(private RegisterDays $days) {}

    public function due(Carbon $now): iterable
    {
        if ($now->isWeekend()) {
            return;
        }

        $grace = (int) config('teos.reminders.grace_minutes');

        $users = User::query()
            ->whereNotNull('school_id')
            ->where('is_active', true)
            ->lazyById(200);

        foreach ($users as $user) {
            $settings = ReminderSettings::for($user);
            $at = $now->copy()->setTimeFromTimeString($settings->attendanceTime());

            if (! $settings->enabled(ReminderType::Attendance) || $now->lt($at) || $now->gt($at->copy()->addMinutes($grace))) {
                continue;
            }

            $classes = ClassRoll::classTeacherOf($user, $now->year)->get();

            if ($classes->isEmpty()) {
                continue;
            }

            $marked = AttendanceRegister::acrossSchools()
                ->ofClassRegisters()
                ->whereIn('school_class_id', $classes->modelKeys())
                ->whereDate('date', $now->toDateString())
                ->pluck('school_class_id')
                ->flip();

            foreach ($classes as $class) {
                if ($marked->has($class->id) || $this->days->problem($class, $now) !== null || ClassRoll::learners($class)->isEmpty()) {
                    continue;
                }

                yield new Reminder(
                    user: $user,
                    type: ReminderType::Attendance,
                    key: 'attendance:'.$class->id.':'.$now->toDateString(),
                    title: __('reminders.attendance', ['class' => $class->name]),
                    url: route('attendance.show', $class),
                );
            }
        }
    }
}
