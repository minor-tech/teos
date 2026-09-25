<?php

// app/Actions/Classes/DeleteClass.php

namespace App\Actions\Classes;

use App\Models\LearnerClass;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a class. A class that has (or had) learners can't be deleted: their history points to it.
 */
class DeleteClass
{
    /**
     * @throws ValidationException when the class has learners
     */
    public function handle(User $actor, SchoolClass $class): void
    {
        Gate::forUser($actor)->authorize('delete', $class);

        if (LearnerClass::query()->where('school_class_id', $class->id)->exists()) {
            throw ValidationException::withMessages(['class' => __('classes.has_learners')]);
        }

        // Its teaching assignments go with it (database cascade); the audit row lists them.
        Audit::record('class.deleted', $actor, $class, array_filter([
            'name' => $class->loadMissing('stream')->name,
            'year' => $class->year,
            'removed_assignments' => TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->get(['teacher_id', 'learning_area_id'])->toArray() ?: null,
        ]));

        $class->delete();
    }
}
