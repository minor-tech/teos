<?php

// app/Actions/Schools/ChangeSchoolStatus.php

namespace App\Actions\Schools;

use App\Enums\SchoolStatus;
use App\Events\SchoolStatusChanged;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Suspends or unsuspends a school. Super admin only.
 * "Claimed" is never set here: only approving a claim does that (Sprint 0.4 Batch 2).
 */
class ChangeSchoolStatus
{
    /**
     * Its users are signed out on their next request (EnsureUserIsActive).
     *
     * @throws ValidationException when no reason is given
     */
    public function suspend(User $actor, School $school, string $reason): School
    {
        Gate::forUser($actor)->authorize('changeStatus', $school);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('admin.schools.reason_required')]);
        }

        if ($school->status === SchoolStatus::Suspended) {
            return $school;
        }

        return $this->change($actor, $school, SchoolStatus::Suspended, $reason);
    }

    /**
     * Back to "claimed" if the school has a school admin, otherwise to teacher mode.
     */
    public function unsuspend(User $actor, School $school): School
    {
        Gate::forUser($actor)->authorize('changeStatus', $school);

        if ($school->status !== SchoolStatus::Suspended) {
            return $school;
        }

        return $this->change($actor, $school, $school->hasSchoolAdmin() ? SchoolStatus::Claimed : SchoolStatus::TeacherMode);
    }

    private function change(User $actor, School $school, SchoolStatus $to, ?string $reason = null): School
    {
        $from = $school->status;

        $school->forceFill(['status' => $to])->save();

        SchoolStatusChanged::dispatch($actor, $school, $from, $to, $reason);

        return $school;
    }
}
