<?php

// app/Listeners/RecordAuditLog.php

namespace App\Listeners;

use App\Events\LoginFailed;
use App\Events\PasswordChanged;
use App\Events\SchoolPlanChanged;
use App\Events\SchoolStatusChanged;
use App\Events\UserActivationChanged;
use App\Events\UserRoleChanged;
use App\Models\User;
use App\Support\Audit;
use App\Support\SupportMode;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Auth;

/**
 * Turns security events into audit rows. Registered in AppServiceProvider.
 * Methods are named on* (not handle*) so Laravel's listener discovery does not register them twice.
 */
class RecordAuditLog
{
    public function onLogin(Login $event): void
    {
        // Switching accounts for support mode is recorded as support.started / support.ended instead.
        if (SupportMode::isSwitching()) {
            return;
        }

        /** @var User $user */
        $user = $event->user;

        // True only when the "Keep me signed in" cookie signed the user in.
        $remembered = Auth::guard($event->guard)->viaRemember();

        Audit::record('user.login', $user, $user, $remembered ? ['remembered' => true] : []);
    }

    public function onLoginFailed(LoginFailed $event): void
    {
        Audit::record('user.login_failed', null, $event->user, [
            'login' => $event->login,
            'reason' => $event->reason,
        ], $event->user?->school_id);
    }

    public function onLogout(Logout $event): void
    {
        /** @var User|null $user */
        $user = $event->user;

        if ($user !== null) {
            Audit::record('user.logout', $user, $user);
        }
    }

    public function onPasswordChanged(PasswordChanged $event): void
    {
        Audit::record('user.password_changed', $event->user, $event->user);
    }

    public function onUserRoleChanged(UserRoleChanged $event): void
    {
        Audit::record(
            $event->given ? 'user.role_given' : 'user.role_removed',
            $event->actor,
            $event->user,
            ['role' => $event->role->value],
        );
    }

    public function onUserActivationChanged(UserActivationChanged $event): void
    {
        Audit::record($event->active ? 'user.activated' : 'user.deactivated', $event->actor, $event->user);
    }

    public function onSchoolStatusChanged(SchoolStatusChanged $event): void
    {
        Audit::record('school.status_changed', $event->actor, $event->school, array_filter([
            'from' => $event->from->value,
            'to' => $event->to->value,
            'reason' => $event->reason,
        ], fn ($value) => $value !== null));
    }

    public function onSchoolPlanChanged(SchoolPlanChanged $event): void
    {
        Audit::record('school.plan_changed', $event->actor, $event->school, [
            'from' => $event->from->value,
            'to' => $event->to->value,
        ]);
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            LoginFailed::class => 'onLoginFailed',
            Logout::class => 'onLogout',
            PasswordChanged::class => 'onPasswordChanged',
            UserRoleChanged::class => 'onUserRoleChanged',
            UserActivationChanged::class => 'onUserActivationChanged',
            SchoolStatusChanged::class => 'onSchoolStatusChanged',
            SchoolPlanChanged::class => 'onSchoolPlanChanged',
        ];
    }
}
