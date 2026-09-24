<?php

// app/Actions/Schools/ChangeSchoolStatus.php

namespace App\Actions\Schools;

use App\Enums\SchoolStatus;
use App\Events\SchoolStatusChanged;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The only way a school's status changes. Super admin only.
 */
class ChangeSchoolStatus
{
    public function handle(User $actor, School $school, SchoolStatus $status): School
    {
        Gate::forUser($actor)->authorize('changeStatus', $school);

        $from = $school->status;

        if ($from === $status) {
            return $school;
        }

        $school->forceFill(['status' => $status])->save();

        SchoolStatusChanged::dispatch($actor, $school, $from, $status);

        return $school;
    }
}
