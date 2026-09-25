<?php

// app/Actions/Assignments/SaveAssignments.php

namespace App\Actions\Assignments;

use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\SchoolTeachers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Sets exactly which learning areas one teacher teaches in one class: ticked areas are assigned to
 * them (taking over from another teacher if needed), unticked ones they had are removed.
 * Own classes: the teacher is always the actor. School classes: a confirmed teacher of the school.
 */
class SaveAssignments
{
    /**
     * @param  array<string, mixed>  $input  class_id, teacher_id (school mode), learning_area_ids[]
     * @return array{added: int, taken_over: int, removed: int}
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $input): array
    {
        Gate::forUser($actor)->authorize('create', TeachingAssignment::class);

        $schoolMode = SchoolClassPolicy::managesSchoolClasses($actor);

        $data = Validator::make($input, [
            'class_id' => ['required', 'integer'],
            'teacher_id' => [$schoolMode ? 'required' : 'nullable', 'integer'],
            'learning_area_ids' => ['nullable', 'array', 'max:40'],
            'learning_area_ids.*' => ['integer', 'distinct'],
        ])->validate();

        $class = SchoolClass::acrossSchools()
            ->where('school_id', $actor->school_id)
            ->when(! $schoolMode, fn ($query) => $query->where('owner_id', $actor->id))
            ->find((int) $data['class_id'])
            ?? throw ValidationException::withMessages(['class_id' => __('assignments.class_invalid')]);

        $teacherId = $schoolMode ? (int) $data['teacher_id'] : $actor->id;

        if ($schoolMode && ! SchoolTeachers::query($actor->school_id)->whereKey($teacherId)->exists()) {
            throw ValidationException::withMessages(['teacher_id' => __('classes.class_teacher_invalid')]);
        }

        $areaIds = array_map('intval', $data['learning_area_ids'] ?? []);

        if (LearningArea::query()->whereKey($areaIds)->where('grade', $class->grade->value)->count() !== count($areaIds)) {
            throw ValidationException::withMessages(['learning_area_ids' => __('assignments.area_invalid', ['grade' => $class->grade->label()])]);
        }

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor($actor->school_id, function () use ($actor, $class, $teacherId, $areaIds): array {
            $existing = TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->get()->keyBy('learning_area_id');
            $counts = ['added' => 0, 'taken_over' => 0, 'removed' => 0];

            foreach ($areaIds as $areaId) {
                $assignment = $existing->get($areaId);

                if ($assignment?->teacher_id === $teacherId) {
                    continue;
                }

                $counts[$assignment ? 'taken_over' : 'added']++;
                ($assignment ?? new TeachingAssignment)->forceFill([
                    'school_id' => $class->school_id,
                    'owner_id' => $class->owner_id,
                    'teacher_id' => $teacherId,
                    'school_class_id' => $class->id,
                    'learning_area_id' => $areaId,
                ])->save();
            }

            $dropped = $existing->filter(fn (TeachingAssignment $assignment) => $assignment->teacher_id === $teacherId && ! in_array($assignment->learning_area_id, $areaIds, true));
            TeachingAssignment::acrossSchools()->whereKey($dropped->modelKeys())->delete();
            $counts['removed'] = $dropped->count();

            if (array_sum($counts) > 0) {
                Audit::record('assignments.saved', $actor, $class, ['teacher_id' => $teacherId, 'learning_area_ids' => $areaIds, ...$counts]);
            }

            return $counts;
        }));
    }
}
