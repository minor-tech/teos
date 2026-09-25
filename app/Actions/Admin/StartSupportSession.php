<?php

// app/Actions/Admin/StartSupportSession.php

namespace App\Actions\Admin;

use App\Models\SupportSession;
use App\Models\User;
use App\Support\Audit;
use App\Support\SupportMode;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * The super admin signs in as a teacher or school admin to help them. Needs a reason; logged.
 */
class StartSupportSession
{
    /**
     * @throws ValidationException when no reason is given
     */
    public function handle(User $superAdmin, User $target, string $reason, ?string $ip): SupportSession
    {
        Gate::forUser($superAdmin)->authorize('impersonate', $target);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('admin.support.reason_required')]);
        }

        $session = new SupportSession;
        $session->forceFill([
            'super_admin_id' => $superAdmin->id,
            'user_id' => $target->id,
            'reason' => $reason,
            'started_at' => now(),
            'ip_address' => $ip,
        ])->save();

        Audit::record('support.started', $superAdmin, $target, ['reason' => $reason, 'support_session_id' => $session->id]);

        SupportMode::enter($session, $target);

        return $session;
    }
}
