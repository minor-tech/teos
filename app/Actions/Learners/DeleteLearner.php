<?php

// app/Actions/Learners/DeleteLearner.php

namespace App\Actions\Learners;

use App\Models\Learner;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;

/**
 * Deletes a learner added by mistake, with their class history. The normal way out is the status
 * (transferred, left). From Sprint 1.6 and 2.1, a learner with attendance or marks can't be deleted.
 */
class DeleteLearner
{
    public function handle(User $actor, Learner $learner): void
    {
        Gate::forUser($actor)->authorize('delete', $learner);

        Audit::record('learner.deleted', $actor, $learner, [
            'admission_number' => $learner->admission_number,
            'name' => $learner->full_name,
        ]);

        $learner->delete();
    }
}
