<?php

// app/Actions/Admin/EndSupportSession.php

namespace App\Actions\Admin;

use App\Models\User;
use App\Support\Audit;
use App\Support\SupportMode;

/**
 * Ends support mode (exit, timeout or sign-out) and puts the super admin back in the console as themselves.
 */
class EndSupportSession
{
    public function handle(string $endedBy): ?User
    {
        $session = SupportMode::current();
        $superAdmin = User::query()->find(SupportMode::adminId());

        if ($session !== null && $session->ended_at === null) {
            $session->forceFill(['ended_at' => now(), 'ended_by' => $endedBy])->save();
        }

        if ($superAdmin === null) {
            return null;
        }

        SupportMode::leave($superAdmin);

        if ($session !== null) {
            Audit::record('support.ended', $superAdmin, $session->user, ['ended_by' => $endedBy, 'support_session_id' => $session->id]);
        }

        return $superAdmin;
    }
}
