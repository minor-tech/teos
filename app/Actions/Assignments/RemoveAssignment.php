<?php

// app/Actions/Assignments/RemoveAssignment.php

namespace App\Actions\Assignments;

use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;

/**
 * Removes one assignment (a teacher no longer teaches that learning area in that class).
 */
class RemoveAssignment
{
    public function handle(User $actor, TeachingAssignment $assignment): void
    {
        Gate::forUser($actor)->authorize('delete', $assignment);

        Audit::record('assignment.removed', $actor, $assignment, [
            'teacher_id' => $assignment->teacher_id,
            'school_class_id' => $assignment->school_class_id,
            'learning_area_id' => $assignment->learning_area_id,
        ]);

        $assignment->delete();
    }
}
