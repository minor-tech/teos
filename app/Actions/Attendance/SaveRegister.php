<?php

// app/Actions/Attendance/SaveRegister.php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceChange;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\RegisterDays;
use App\Support\CurrentSchool;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Saves a class's register for one day: every learner on the class list gets a mark (present unless
 * the teacher tapped something else). The first save records who marked it; after that, every
 * changed mark is recorded (from, to, who, when). Used by the register screen and paper-register scans.
 */
class SaveRegister
{
    public function __construct(private RegisterDays $days) {}

    /**
     * @param  array<int|string, mixed>  $marks  learner id => status (missing = present)
     * @return array{register: AttendanceRegister, counts: array<string, int>, changed: int}
     *
     * @throws ValidationException
     */
    public function handle(User $actor, SchoolClass $class, Carbon $date, array $marks): array
    {
        Gate::forUser($actor)->authorize('mark', [AttendanceRegister::class, $class]);

        if (($problem = $this->days->problem($class, $date)) !== null) {
            throw ValidationException::withMessages(['date' => $problem]);
        }

        $learners = ClassRoll::learners($class);

        if ($learners->isEmpty()) {
            throw ValidationException::withMessages(['date' => __('attendance.no_learners')]);
        }

        $statuses = [];
        $errors = [];
        foreach ($learners as $learner) {
            $value = $marks[$learner->id] ?? AttendanceStatus::Present->value;
            $status = is_string($value) ? AttendanceStatus::tryFrom($value) : null;

            if ($status === null) {
                $errors["marks.{$learner->id}"] = __('attendance.bad_status');

                continue;
            }

            $statuses[$learner->id] = $status;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor($class->school_id, function () use ($actor, $class, $date, $statuses): array {
            $register = AttendanceRegister::acrossSchools()
                ->where('school_class_id', $class->id)
                ->whereDate('date', $date->toDateString())
                ->lockForUpdate()
                ->first();

            $existing = [];
            $changed = 0;

            if ($register === null) {
                $register = (new AttendanceRegister)->forceFill([
                    'school_id' => $class->school_id,
                    'owner_id' => $class->owner_id,
                    'school_class_id' => $class->id,
                    'date' => $date->toDateString(),
                    'marked_by' => $actor->id,
                    'marked_at' => now(),
                ]);
                $register->save();
            } else {
                $existing = AttendanceMark::query()->where('attendance_register_id', $register->id)->get()->keyBy('learner_id');
            }

            foreach ($statuses as $learnerId => $status) {
                $mark = $existing[$learnerId] ?? null;

                if ($mark !== null && $mark->status === $status) {
                    continue;
                }

                if ($register->wasRecentlyCreated === false) {
                    (new AttendanceChange)->forceFill([
                        'attendance_register_id' => $register->id,
                        'learner_id' => $learnerId,
                        'from_status' => $mark?->status->value,
                        'to_status' => $status->value,
                        'user_id' => $actor->id,
                    ])->save();
                    $changed++;
                }

                ($mark ?? new AttendanceMark)->forceFill([
                    'attendance_register_id' => $register->id,
                    'learner_id' => $learnerId,
                    'status' => $status->value,
                ])->save();
            }

            if ($changed > 0) {
                $register->forceFill(['updated_by' => $actor->id])->save();
            }

            $counts = array_fill_keys(array_map(fn (AttendanceStatus $status) => $status->value, AttendanceStatus::cases()), 0);
            foreach ($statuses as $status) {
                $counts[$status->value]++;
            }

            return ['register' => $register, 'counts' => $counts, 'changed' => $changed];
        }));
    }
}
