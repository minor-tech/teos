<?php

// app/Actions/Attendance/SaveRegister.php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceBook;
use App\Models\AttendanceChange;
use App\Models\AttendanceMark;
use App\Models\AttendanceRegister;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Attendance\Register;
use App\Support\Attendance\RegisterDays;
use App\Support\CurrentSchool;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Saves one day of a register (a class and learning area, or the Class register):
 * - handle(): the whole day. The teacher lists only who is absent, late or excused; everyone else on the
 *   class list is marked present. The first save records who marked it; after that every changed mark is
 *   recorded (from, to, who, when). Used by "Save register", "Everyone is present" and paper-register scans.
 * - correct(): one learner on a day that is already marked (a tap on a cell in the grid), recorded as a change.
 * The register's book row is made on its first save.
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
    public function handle(User $actor, Register $register, Carbon $date, array $marks): array
    {
        $class = $register->class;
        $this->authorize($actor, $register, $date);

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

        return $this->write($actor, $register, $date, $statuses, whole: true);
    }

    /**
     * @return array{register: AttendanceRegister, counts: array<string, int>, changed: int}
     *
     * @throws ValidationException
     */
    public function correct(User $actor, Register $register, Carbon $date, int $learnerId, mixed $status): array
    {
        $this->authorize($actor, $register, $date);

        $status = is_string($status) ? AttendanceStatus::tryFrom($status) : null;
        if ($status === null) {
            throw ValidationException::withMessages(['status' => __('attendance.bad_status')]);
        }

        if (! ClassRoll::learners($register->class)->contains('id', $learnerId)) {
            throw ValidationException::withMessages(['learner' => __('attendance.not_in_class')]);
        }

        $book = $register->book();
        $marked = $book && AttendanceRegister::acrossSchools()->where('attendance_book_id', $book->id)->whereDate('date', $date->toDateString())->exists();
        if (! $marked) {
            throw ValidationException::withMessages(['date' => __('attendance.day_not_marked')]);
        }

        return $this->write($actor, $register, $date, [$learnerId => $status], whole: false);
    }

    /**
     * @throws ValidationException
     */
    private function authorize(User $actor, Register $register, Carbon $date): void
    {
        Gate::forUser($actor)->authorize('mark', [AttendanceRegister::class, $register->class, $register->area]);

        if (($problem = $this->days->problem($register->class, $date)) !== null) {
            throw ValidationException::withMessages(['date' => $problem]);
        }
    }

    /**
     * @param  array<int, AttendanceStatus>  $statuses  learner id => status
     * @param  bool  $whole  the whole class for the day (counts cover everyone), or a single correction
     * @return array{register: AttendanceRegister, counts: array<string, int>, changed: int}
     */
    private function write(User $actor, Register $register, Carbon $date, array $statuses, bool $whole): array
    {
        $class = $register->class;

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor($class->school_id, function () use ($actor, $register, $class, $date, $statuses, $whole): array {
            $book = $this->book($register);

            $day = AttendanceRegister::acrossSchools()
                ->where('attendance_book_id', $book->id)
                ->whereDate('date', $date->toDateString())
                ->lockForUpdate()
                ->first();

            $existing = [];
            $changed = 0;

            if ($day === null) {
                $day = (new AttendanceRegister)->forceFill([
                    'school_id' => $class->school_id,
                    'owner_id' => $class->owner_id,
                    'school_class_id' => $class->id,
                    'attendance_book_id' => $book->id,
                    'date' => $date->toDateString(),
                    'marked_by' => $actor->id,
                    'marked_at' => now(),
                ]);
                $day->save();
            } else {
                $existing = AttendanceMark::query()->where('attendance_register_id', $day->id)->get()->keyBy('learner_id');
            }

            foreach ($statuses as $learnerId => $status) {
                $mark = $existing[$learnerId] ?? null;

                if ($mark !== null && $mark->status === $status) {
                    continue;
                }

                if ($day->wasRecentlyCreated === false) {
                    (new AttendanceChange)->forceFill([
                        'attendance_register_id' => $day->id,
                        'learner_id' => $learnerId,
                        'from_status' => $mark?->status->value,
                        'to_status' => $status->value,
                        'user_id' => $actor->id,
                    ])->save();
                    $changed++;
                }

                ($mark ?? new AttendanceMark)->forceFill([
                    'attendance_register_id' => $day->id,
                    'learner_id' => $learnerId,
                    'status' => $status->value,
                ])->save();
            }

            if ($changed > 0) {
                $day->forceFill(['updated_by' => $actor->id])->save();
            }

            // Counts for the whole day as it now stands.
            $all = $whole ? $statuses : AttendanceMark::query()->where('attendance_register_id', $day->id)->get()->mapWithKeys(fn (AttendanceMark $mark) => [$mark->learner_id => $mark->status])->all();
            $counts = array_fill_keys(array_map(fn (AttendanceStatus $status) => $status->value, AttendanceStatus::cases()), 0);
            foreach ($all as $status) {
                $counts[$status->value]++;
            }

            return ['register' => $day, 'counts' => $counts, 'changed' => $changed];
        }));
    }

    /**
     * The register's book, made on its first save. The class row is locked so two first saves can't make two.
     */
    private function book(Register $register): AttendanceBook
    {
        SchoolClass::acrossSchools()->whereKey($register->class->id)->lockForUpdate()->first();

        $book = AttendanceBook::lookup($register->class, $register->area);

        if ($book === null) {
            $book = (new AttendanceBook)->forceFill([
                'school_id' => $register->class->school_id,
                'owner_id' => $register->class->owner_id,
                'school_class_id' => $register->class->id,
                'learning_area_id' => $register->area?->id,
            ]);
            $book->save();
        }

        return $book;
    }
}
