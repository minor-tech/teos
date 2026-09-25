<?php

// app/Actions/Schools/DeclineJoinRequest.php

namespace App\Actions\Schools;

use App\Enums\JoinRequestStatus;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * A school admin turns down a waiting teacher, with a reason they will see.
 * The teacher stays blocked from the school and can choose another school.
 */
class DeclineJoinRequest
{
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

        $request->forceFill([
            'status' => JoinRequestStatus::Declined,
            'decided_by' => $admin->id,
            'decided_at' => now(),
            'decision_reason' => $reason,
        ])->save();

        Audit::record('school.join_declined', $admin, $request, ['teacher_id' => $request->user_id, 'reason' => $reason]);

        return $request;
    }
}
