<?php

// app/Actions/Schools/ApproveJoinRequest.php

namespace App\Actions\Schools;

use App\Enums\JoinRequestStatus;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * A school admin lets a waiting teacher into their school.
 */
class ApproveJoinRequest
{
    public function handle(User $admin, SchoolJoinRequest $request): SchoolJoinRequest
    {
        Gate::forUser($admin)->authorize('decide', $request);

        return DB::transaction(function () use ($admin, $request): SchoolJoinRequest {
            $request->forceFill([
                'status' => JoinRequestStatus::Approved,
                'decided_by' => $admin->id,
                'decided_at' => now(),
            ])->save();

            $request->user->forceFill(['awaiting_approval' => false])->save();

            Audit::record('school.join_approved', $admin, $request, ['teacher_id' => $request->user_id]);

            return $request;
        });
    }
}
