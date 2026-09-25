<?php

// tests/Feature/Audit/AdminActionAuditTest.php

namespace Tests\Feature\Audit;

use App\Actions\Schools\ChangeSchoolPlan;
use App\Actions\Schools\ChangeSchoolStatus;
use App\Actions\Users\AssignRole;
use App\Actions\Users\RemoveRole;
use App\Actions\Users\SetUserActive;
use App\Enums\Role;
use App\Enums\SchoolPlan;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\User;
use Tests\TestCase;

class AdminActionAuditTest extends TestCase
{
    private function onlyLog(string $action): AuditLog
    {
        return AuditLog::query()->where('action', $action)->sole();
    }

    public function test_a_password_change_is_recorded(): void
    {
        $user = $this->signIn(User::factory()->create(['password' => 'old-pass-123']));

        $this->withServerVariables(['REMOTE_ADDR' => '41.90.1.2'])->put('/password/change', [
            'current_password' => 'old-pass-123',
            'password' => 'new-pass-456',
            'password_confirmation' => 'new-pass-456',
        ]);

        $log = $this->onlyLog('user.password_changed');
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame($user->id, $log->subject_id);
        $this->assertSame($user->school_id, $log->school_id);
        $this->assertSame('41.90.1.2', $log->ip_address);
        $this->assertStringNotContainsString('new-pass-456', AuditLog::query()->get()->toJson());
    }

    public function test_giving_and_removing_a_role_is_recorded(): void
    {
        $school = School::factory()->create();
        $admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $school->id]);
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);

        app(AssignRole::class)->handle($admin, $teacher, Role::DeputyPrincipal);
        app(RemoveRole::class)->handle($admin, $teacher, Role::DeputyPrincipal);

        $given = $this->onlyLog('user.role_given');
        $this->assertSame($admin->id, $given->actor_id);
        $this->assertSame($teacher->id, $given->subject_id);
        $this->assertSame($school->id, $given->school_id);
        $this->assertSame(['role' => 'deputy-principal'], $given->details);
        $this->assertSame(['role' => 'deputy-principal'], $this->onlyLog('user.role_removed')->details);
    }

    public function test_deactivating_and_reactivating_is_recorded(): void
    {
        $school = School::factory()->create();
        $admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $school->id]);
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);

        app(SetUserActive::class)->handle($admin, $teacher, false);
        app(SetUserActive::class)->handle($admin, $teacher, true);

        $this->assertSame($teacher->id, $this->onlyLog('user.deactivated')->subject_id);
        $this->assertSame($admin->id, $this->onlyLog('user.activated')->actor_id);
    }

    public function test_super_admin_actions_on_a_school_are_recorded(): void
    {
        $superAdmin = $this->userWithRole(Role::SuperAdmin);
        $school = School::factory()->create();

        app(ChangeSchoolStatus::class)->suspend($superAdmin, $school, 'Duplicate school');
        app(ChangeSchoolPlan::class)->handle($superAdmin, $school, SchoolPlan::School);

        $status = $this->onlyLog('school.status_changed');
        $this->assertSame($superAdmin->id, $status->actor_id);
        $this->assertSame($school->getMorphClass(), $status->subject_type);
        $this->assertSame($school->id, $status->subject_id);
        $this->assertSame($school->id, $status->school_id);
        $this->assertSame(['from' => 'teacher_mode', 'to' => 'suspended', 'reason' => 'Duplicate school'], $status->details);
        $this->assertSame(['from' => 'none', 'to' => 'school'], $this->onlyLog('school.plan_changed')->details);
    }

    public function test_creating_a_super_admin_from_the_console_is_recorded_without_actor_or_ip(): void
    {
        $this->artisan('teos:create-super-admin')
            ->expectsQuestion('Full name', 'Kelvoh Admin')
            ->expectsQuestion('Phone number', '0712345678')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password (at least 8 characters, not the phone number)', 'Str0ng-secret-99')
            ->expectsQuestion('Type the password again', 'Str0ng-secret-99')
            ->assertSuccessful();

        $log = $this->onlyLog('user.role_given');
        $this->assertNull($log->actor_id);
        $this->assertNull($log->ip_address);
        $this->assertNull($log->school_id);
        $this->assertSame(['role' => 'super-admin'], $log->details);
        $this->assertSame(User::query()->sole()->id, $log->subject_id);
    }
}
