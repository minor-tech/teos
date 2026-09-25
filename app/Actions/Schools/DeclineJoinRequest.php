<?php

// app/Actions/Schools/DeclineJoinRequest.php

namespace App\Actions\Schools;

use App\Enums\JoinRequestStatus;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * A school admin removes an unconfirmed teacher, with a reason the teacher sees.
 * The teacher is moved to a personal workspace together with their own records.
 */
class DeclineJoinRequest
{
    public function __construct(
        private CreatePersonalWorkspace $createWorkspace,
        private MoveTeacher $moveTeacher,
    ) {}

    /**
     * @throws ValidationException when no reason is given
     */
    public function handle(User $admin, SchoolJoinRequest $request, string $reason): SchoolJoinRequest
    {
        Gate::forUser($admin)->authorize('decide', $request);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('schools.join.reason_required')]);
        }

        return DB::transaction(function () use ($admin, $request, $reason): SchoolJoinRequest {
            $request->forceFill([
                'status' => JoinRequestStatus::Declined,
                'decided_by' => $admin->id,
                'decided_at' => now(),
                'decision_reason' => $reason,
            ])->save();

            $teacher = $request->user;
            $workspace = $this->createWorkspace->handle($teacher->name, $request->school->county);
            $workspace->forceFill(['created_by' => $teacher->id])->save();

            $this->moveTeacher->handle($teacher, $workspace, unconfirmed: false, actor: $admin);

            Audit::record('school.join_declined', $admin, $request, ['teacher_id' => $teacher->id, 'reason' => $reason]);

            return $request;
        });
    }
}
