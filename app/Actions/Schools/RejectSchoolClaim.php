<?php

// app/Actions/Schools/RejectSchoolClaim.php

namespace App\Actions\Schools;

use App\Enums\ClaimStatus;
use App\Models\SchoolClaim;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Rejects a claim with a reason the teacher will see. They may ask again.
 */
class RejectSchoolClaim
{
    /**
     * @throws ValidationException when no reason is given
     */
    public function handle(User $actor, SchoolClaim $claim, string $reason): SchoolClaim
    {
        Gate::forUser($actor)->authorize('reject', $claim);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('admin.claims.reason_required')]);
        }

        $claim->forceFill([
            'status' => ClaimStatus::Rejected,
            'decided_by' => $actor->id,
            'decided_at' => now(),
            'decision_reason' => $reason,
        ])->save();

        Audit::record('school.claim_rejected', $actor, $claim, ['reason' => $reason]);

        return $claim;
    }
}
