<?php

// app/Actions/Learners/DeleteLearner.php

namespace App\Actions\Learners;

use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\AttendanceMark;
use App\Models\Learner;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a learner added by mistake, with their class history. The normal way out is the status
 * (transferred, left). A learner with attendance or assessment results can't be deleted.
 */
class DeleteLearner
{
    public function handle(User $actor, Learner $learner): void
    {
        Gate::forUser($actor)->authorize('delete', $learner);

        if (AttendanceMark::query()->where('learner_id', $learner->id)->exists()) {
            throw ValidationException::withMessages(['learner' => __('learners.has_attendance')]);
        }

        if (AssessmentMark::query()->where('learner_id', $learner->id)->exists() || AssessmentLevel::query()->where('learner_id', $learner->id)->exists() || AssessmentCriterionLevel::query()->where('learner_id', $learner->id)->exists()) {
            throw ValidationException::withMessages(['learner' => __('learners.has_results')]);
        }

        Audit::record('learner.deleted', $actor, $learner, [
            'admission_number' => $learner->admission_number,
            'name' => $learner->full_name,
        ]);

        $learner->delete();
    }
}
