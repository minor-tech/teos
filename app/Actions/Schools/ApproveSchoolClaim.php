<?php

// app/Actions/Schools/ApproveSchoolClaim.php

namespace App\Actions\Schools;

use App\Enums\ClaimStatus;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Events\SchoolStatusChanged;
use App\Events\UserRoleChanged;
use App\Models\SchoolClaim;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Approves a claim, in one transaction: the claimant becomes school admin (and stays a teacher),
 * the school becomes claimed, and other pending claims for it are rejected automatically.
 * This is the only place a school becomes "claimed".
 */
class ApproveSchoolClaim
{
    public function handle(User $actor, SchoolClaim $claim): SchoolClaim
    {
        Gate::forUser($actor)->authorize('approve', $claim);

        return DB::transaction(function () use ($actor, $claim): SchoolClaim {
            $school = $claim->school;
            $claimant = $claim->user;

            $claim->forceFill([
                'status' => ClaimStatus::Approved,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ])->save();
            Audit::record('school.claim_approved', $actor, $claim, ['claimant_id' => $claimant->id]);

            $from = $school->status;
            $school->forceFill(['status' => SchoolStatus::Claimed])->save();
            SchoolStatusChanged::dispatch($actor, $school, $from, SchoolStatus::Claimed);

            if (! $claimant->hasRole(Role::SchoolAdmin->value)) {
                $claimant->assignRole(Role::SchoolAdmin->value);
                UserRoleChanged::dispatch($actor, $claimant, Role::SchoolAdmin, true);
            }

            SchoolClaim::acrossSchools()
                ->where('school_id', $school->id)
                ->where('status', ClaimStatus::Pending->value)
                ->whereKeyNot($claim->id)
                ->get()
                ->each(function (SchoolClaim $other) use ($actor): void {
                    $other->forceFill([
                        'status' => ClaimStatus::Rejected,
                        'decided_by' => $actor->id,
                        'decided_at' => now(),
                        'decision_reason' => __('admin.claims.auto_rejected'),
                    ])->save();

                    Audit::record('school.claim_rejected', $actor, $other, ['reason' => $other->decision_reason, 'automatic' => true]);
                });

            return $claim;
        });
    }
}
