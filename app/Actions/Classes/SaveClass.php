<?php

// app/Actions/Classes/SaveClass.php

namespace App\Actions\Classes;

use App\Enums\Grade;
use App\Models\SchoolClass;
use App\Models\Stream;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\SchoolGrades;
use App\Support\SchoolTeachers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates or edits a class. Finds or creates the stream by name (ignoring case).
 * Own classes: the teacher is owner and class teacher. School classes (claimed school admin):
 * the class teacher is chosen from the school's confirmed, active teachers, or left empty.
 */
class SaveClass
{
    /**
     * @param  array<string, mixed>  $input  grade, stream, year, class_teacher_id
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $input, ?SchoolClass $existing = null): SchoolClass
    {
        $existing === null
            ? Gate::forUser($actor)->authorize('create', SchoolClass::class)
            : Gate::forUser($actor)->authorize('update', $existing);

        $schoolMode = SchoolClassPolicy::managesSchoolClasses($actor);

        $data = Validator::make($input, [
            'grade' => ['required', Rule::enum(Grade::class)],
            'stream' => ['nullable', 'string', 'max:50'],
            'year' => ['required', 'integer', 'between:2020,2100'],
            'class_teacher_id' => ['nullable', 'integer'],
        ])->validate();

        $grade = Grade::from((int) $data['grade']);
        if (! SchoolGrades::uses($actor->school, $grade) && $existing?->grade !== $grade) {
            throw ValidationException::withMessages(['grade' => __('classes.grade_not_used', ['grade' => $grade->label()])]);
        }

        $classTeacherId = $schoolMode ? $this->classTeacher($actor, $data['class_teacher_id'] ?? null) : $actor->id;

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor($actor->school_id, function () use ($actor, $data, $existing, $schoolMode, $classTeacherId): SchoolClass {
            $stream = $this->stream($data['stream'] ?? null);

            $duplicate = SchoolClass::acrossSchools()
                ->where('school_id', $actor->school_id)
                ->where('year', (int) $data['year'])
                ->where('grade', (int) $data['grade'])
                ->where('stream_id', $stream?->id)
                ->when(! $schoolMode, fn ($query) => $query->where('owner_id', $existing?->owner_id ?? $actor->id))
                ->when($existing !== null, fn ($query) => $query->whereKeyNot($existing->id))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['grade' => __('classes.duplicate')]);
            }

            $class = $existing ?? new SchoolClass;
            $class->forceFill([
                'school_id' => $actor->school_id,
                'owner_id' => $existing?->owner_id ?? $actor->id,
                'year' => (int) $data['year'],
                'grade' => (int) $data['grade'],
                'stream_id' => $stream?->id,
                'class_teacher_id' => $classTeacherId,
            ])->save();

            Audit::record($existing ? 'class.updated' : 'class.created', $actor, $class);

            return $class->load('stream', 'classTeacher');
        }));
    }

    private function stream(?string $name): ?Stream
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        return Stream::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
            ?? Stream::create(['name' => $name]);
    }

    /**
     * @throws ValidationException when the chosen teacher isn't a confirmed, active teacher of this school
     */
    private function classTeacher(User $admin, mixed $teacherId): ?int
    {
        if ($teacherId === null || $teacherId === '') {
            return null;
        }

        if (! SchoolTeachers::query($admin->school_id)->whereKey((int) $teacherId)->exists()) {
            throw ValidationException::withMessages(['class_teacher_id' => __('classes.class_teacher_invalid')]);
        }

        return (int) $teacherId;
    }
}
