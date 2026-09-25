<?php

// app/Actions/Schools/CancelSchoolClaim.php

namespace App\Actions\Schools;

use App\Enums\ClaimStatus;
use App\Models\SchoolClaim;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Gate;

/**
 * A teacher cancels their own pending claim.
 */
class CancelSchoolClaim
{
    public function handle(User $teacher, SchoolClaim $claim): SchoolClaim
    {
        Gate::forUser($teacher)->authorize('cancel', $claim);

        $claim->forceFill(['status' => ClaimStatus::Cancelled])->save();

        Audit::record('school.claim_cancelled', $teacher, $claim);

        return $claim;
    }
}
