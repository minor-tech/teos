<?php

// tests/Feature/Security/RequestCannotSetProtectedFieldsTest.php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\User;
use Tests\TestCase;

/**
 * Extra fields sent by a request (school, roles, plan, status, active flags) are never saved.
 */
class RequestCannotSetProtectedFieldsTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function forgedFields(School $otherSchool): array
    {
        return [
            'school_id' => $otherSchool->id,
            'role' => Role::SuperAdmin->value,
            'roles' => [Role::SuperAdmin->value, Role::SchoolAdmin->value],
            'is_active' => '0',
            'must_change_password' => '1',
            'plan' => SchoolPlan::School->value,
            'status' => SchoolStatus::Suspended->value,
        ];
    }

    public function test_changing_a_password_cannot_change_school_roles_or_flags(): void
    {
        $otherSchool = School::factory()->create();
        $user = $this->signIn($this->userWithRole(Role::Teacher, ['password' => 'old-pass-123']));
        $schoolId = $user->school_id;

        $this->putJson('/password/change', [
            'current_password' => 'old-pass-123',
            'password' => 'new-pass-456',
            'password_confirmation' => 'new-pass-456',
            ...$this->forgedFields($otherSchool),
        ])->assertOk();

        $user = $user->fresh();
        $this->assertSame($schoolId, $user->school_id);
        $this->assertSame([Role::Teacher->value], $user->getRoleNames()->all());
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->must_change_password);
        $this->assertSame(SchoolPlan::None, $user->school->plan);
        $this->assertSame(SchoolStatus::TeacherMode, $user->school->status);
    }

    public function test_signing_in_cannot_change_school_roles_or_flags(): void
    {
        $otherSchool = School::factory()->create();
        $user = $this->userWithRole(Role::Teacher, ['phone' => '0712345678', 'password' => 'secret-pass-1']);
        $schoolId = $user->school_id;

        $this->postJson('/login', [
            'login' => '0712345678',
            'password' => 'secret-pass-1',
            ...$this->forgedFields($otherSchool),
        ])->assertOk();

        $user = $user->fresh();
        $this->assertSame($schoolId, $user->school_id);
        $this->assertSame([Role::Teacher->value], $user->getRoleNames()->all());
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->must_change_password);
        $this->assertSame(SchoolStatus::TeacherMode, $otherSchool->fresh()->status);
        $this->assertSame(1, User::role(Role::Teacher->value)->count());
        $this->assertSame(0, User::role(Role::SuperAdmin->value)->count());
    }
}
