<?php

// app/Actions/Records/ManageHomework.php

namespace App\Actions\Records;

use App\Models\Homework;
use App\Models\HomeworkMiss;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Support\Attendance\ClassRoll;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Records\RecordAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Homework: set it for a class and learning area the teacher teaches, then mark only who did NOT submit
 * (everyone else counts as submitted). Changing the list later replaces it.
 */
class ManageHomework
{
    /**
     * @param  array<string, mixed>  $input  subject ("classId-areaId"), title, set_on, due_on
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function create(User $actor, array $input): Homework
    {
        $data = Validator::make($input, [
            'subject' => ['required', 'string', 'regex:/^\d+-\d+$/'],
            'title' => ['required', 'string', 'max:150'],
            'set_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:set_on'],
        ], ['subject.required' => __('assessments.choose_subject')])->validate();

        [$classId, $areaId] = array_map('intval', explode('-', $data['subject']));
        $class = SchoolClass::acrossSchools()->where('school_id', $actor->school_id)->find($classId);
        $area = LearningArea::acrossSchools()->where('school_id', $actor->school_id)->find($areaId);

        if ($class === null || $area === null) {
            throw ValidationException::withMessages(['subject' => __('assessments.choose_subject')]);
        }
        if (! RecordAccess::canUse($actor) || ! AssessmentPolicy::teaches($actor, $class, $area)) {
            throw new AuthorizationException;
        }

        return app(CurrentSchool::class)->runFor($class->school_id, function () use ($actor, $class, $area, $data): Homework {
            $homework = (new Homework)->forceFill([
                'school_id' => $class->school_id,
                'owner_id' => $class->owner_id,
                'school_class_id' => $class->id,
                'learning_area_id' => $area->id,
                'title' => trim($data['title']),
                'set_on' => $data['set_on'],
                'due_on' => $data['due_on'],
                'created_by' => $actor->id,
            ]);
            $homework->save();
            Audit::record('homework.created', $actor, $homework);

            return $homework;
        });
    }

    /**
     * Saves who did not submit (learner ids of the class); marks the homework checked.
     *
     * @param  list<int|string>  $learnerIds
     *
     * @throws AuthorizationException
     */
    public function recordMisses(User $actor, Homework $homework, array $learnerIds): int
    {
        self::authorize($actor, $homework);

        $class = SchoolClass::acrossSchools()->findOrFail($homework->school_class_id);
        $ids = ClassRoll::learners($class)->pluck('id')->intersect(array_map('intval', $learnerIds))->values()->all();

        DB::transaction(function () use ($homework, $ids): void {
            HomeworkMiss::query()->where('homework_id', $homework->id)->delete();
            foreach ($ids as $id) {
                (new HomeworkMiss)->forceFill(['homework_id' => $homework->id, 'learner_id' => $id])->save();
            }
            $homework->forceFill(['checked' => true])->save();
        });

        return count($ids);
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $actor, Homework $homework): void
    {
        self::authorize($actor, $homework);
        Audit::record('homework.deleted', $actor, $homework, ['title' => $homework->title]);
        $homework->delete();
    }

    /**
     * @throws AuthorizationException
     */
    public static function authorize(User $actor, Homework $homework): void
    {
        $class = SchoolClass::acrossSchools()->find($homework->school_class_id);
        $area = LearningArea::acrossSchools()->find($homework->learning_area_id);

        if (! RecordAccess::canUse($actor) || $class === null || $area === null || $class->school_id !== $actor->school_id || ! AssessmentPolicy::teaches($actor, $class, $area)) {
            throw new AuthorizationException;
        }
    }
}
