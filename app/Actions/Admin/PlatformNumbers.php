<?php

// app/Actions/Admin/PlatformNumbers.php

namespace App\Actions\Admin;

use App\Enums\ClaimStatus;
use App\Enums\SchoolStatus;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\SupportSession;
use App\Models\User;

/**
 * The super admin's platform numbers. One count query each; no cache yet (add one in Sprint 3.0 if needed).
 *
 * "Teachers" are active users with a school who aren't waiting for approval.
 * Merged schools are soft-deleted, so they are never counted.
 */
class PlatformNumbers
{
    /**
     * @return array{
     *     teachers: int,
     *     deactivated: int,
     *     schools: int,
     *     teacher_mode: int,
     *     claimed: int,
     *     suspended: int,
     *     active_this_week: int,
     *     new_teachers: int,
     *     new_schools: int,
     *     personal_workspaces: int,
     *     pending_claims: int,
     *     support_sessions: int
     * }
     */
    public function handle(): array
    {
        $weekAgo = now()->subDays(7);
        $teachers = User::query()->whereNotNull('school_id')->where('awaiting_approval', false);
        $schoolsByStatus = School::query()->where('is_personal', false)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'teachers' => (clone $teachers)->where('is_active', true)->count(),
            'deactivated' => (clone $teachers)->where('is_active', false)->count(),
            'schools' => (int) $schoolsByStatus->sum(),
            'teacher_mode' => (int) ($schoolsByStatus[SchoolStatus::TeacherMode->value] ?? 0),
            'claimed' => (int) ($schoolsByStatus[SchoolStatus::Claimed->value] ?? 0),
            'suspended' => (int) ($schoolsByStatus[SchoolStatus::Suspended->value] ?? 0),
            'active_this_week' => AuditLog::query()
                ->where('action', 'user.login')
                ->where('created_at', '>=', $weekAgo)
                ->whereIn('actor_id', (clone $teachers)->where('is_active', true)->select('id'))
                ->distinct()
                ->count('actor_id'),
            'new_teachers' => (clone $teachers)->where('created_at', '>=', $weekAgo)->count(),
            'new_schools' => School::query()->where('is_personal', false)->where('created_at', '>=', $weekAgo)->count(),
            'personal_workspaces' => School::query()->where('is_personal', true)->count(),
            'pending_claims' => SchoolClaim::acrossSchools()->where('status', ClaimStatus::Pending->value)->count(),
            'support_sessions' => SupportSession::query()->where('started_at', '>=', now()->subDays(30))->count(),
        ];
    }
}
