<?php

// app/Actions/Classes/DeleteClass.php

namespace App\Actions\Classes;

use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;

/**
 * Deletes a class. From Sprint 0.5 Batch 5, a class that has learners can't be deleted.
 */
class DeleteClass
{
    public function handle(User $actor, SchoolClass $class): void
    {
        Gate::forUser($actor)->authorize('delete', $class);

        Audit::record('class.deleted', $actor, $class, ['name' => $class->loadMissing('stream')->name, 'year' => $class->year]);

        $class->delete();
    }
}
