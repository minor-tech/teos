<?php

// tests/Feature/Users/UserManagementRulesTest.php

namespace Tests\Feature\Users;

use App\Actions\Users\AssignRole;
use App\Actions\Users\RemoveRole;
use App\Actions\Users\SetUserActive;
use App\Enums\Role;
use App\Events\UserActivationChanged;
use App\Events\UserRoleChanged;
use App\Models\School;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class UserManagementRulesTest extends TestCase
{
    private School $school;

    private User $schoolAdmin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->schoolAdmin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]);
        $this->teacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
    }

    /**
     * Run an action and return how it was refused: 'allowed', 'denied' (403) or 'not-found' (404).
     */
    private function outcome(callable $action): string
    {
        try {
            $action();

            return 'allowed';
        } catch (AuthorizationException $exception) {
            return $exception->status() === 404 ? 'not-found' : 'denied';
        } catch (NotFoundHttpException) {
            return 'not-found';
        }
    }

    // --- Activation -------------------------------------------------------

    public function test_a_school_admin_can_deactivate_and_reactivate_a_teacher_in_their_school(): void
    {
        Event::fake([UserActivationChanged::class]);

        app(SetUserActive::class)->handle($this->schoolAdmin, $this->teacher, false);
        $this->assertFalse($this->teacher->fresh()->is_active);

        app(SetUserActive::class)->handle($this->schoolAdmin, $this->teacher, true);
        $this->assertTrue($this->teacher->fresh()->is_active);

        Event::assertDispatchedTimes(UserActivationChanged::class, 2);
    }

    public function test_a_school_admin_gets_404_for_a_user_in_another_school(): void
    {
        $otherTeacher = $this->userWithRole(Role::Teacher);

        $this->assertSame('not-found', $this->outcome(fn () => app(SetUserActive::class)->handle($this->schoolAdmin, $otherTeacher, false)));
        $this->assertTrue($otherTeacher->fresh()->is_active);
    }

    public function test_a_school_admin_cannot_deactivate_themselves_or_another_school_admin(): void
    {
        $otherAdmin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]);

        $this->assertSame('denied', $this->outcome(fn () => app(SetUserActive::class)->handle($this->schoolAdmin, $this->schoolAdmin, false)));
        $this->assertSame('denied', $this->outcome(fn () => app(SetUserActive::class)->handle($this->schoolAdmin, $otherAdmin, false)));
    }

    public function test_a_teacher_cannot_deactivate_anyone(): void
    {
        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);

        $this->assertSame('denied', $this->outcome(fn () => app(SetUserActive::class)->handle($this->teacher, $colleague, false)));
    }

    public function test_the_super_admin_can_deactivate_any_school_user_but_not_themselves_or_another_super_admin(): void
    {
        $superAdmin = $this->userWithRole(Role::SuperAdmin);
        $otherSuperAdmin = $this->userWithRole(Role::SuperAdmin);

        $this->assertSame('allowed', $this->outcome(fn () => app(SetUserActive::class)->handle($superAdmin, $this->schoolAdmin, false)));
        $this->assertSame('denied', $this->outcome(fn () => app(SetUserActive::class)->handle($superAdmin, $superAdmin, false)));
        $this->assertSame('denied', $this->outcome(fn () => app(SetUserActive::class)->handle($superAdmin, $otherSuperAdmin, false)));
    }

    // --- Roles ------------------------------------------------------------

    public function test_a_school_admin_can_give_and_remove_teacher_and_deputy_roles_in_their_school(): void
    {
        Event::fake([UserRoleChanged::class]);

        app(AssignRole::class)->handle($this->schoolAdmin, $this->teacher, Role::DeputyPrincipal);
        $this->assertTrue($this->teacher->fresh()->hasRole(Role::DeputyPrincipal->value));

        app(RemoveRole::class)->handle($this->schoolAdmin, $this->teacher, Role::DeputyPrincipal);
        $this->assertFalse($this->teacher->fresh()->hasRole(Role::DeputyPrincipal->value));

        Event::assertDispatched(UserRoleChanged::class, fn (UserRoleChanged $event) => $event->given && $event->role === Role::DeputyPrincipal);
        Event::assertDispatched(UserRoleChanged::class, fn (UserRoleChanged $event) => ! $event->given);
    }

    public function test_a_school_admin_cannot_make_anyone_school_admin_or_super_admin(): void
    {
        $this->assertSame('denied', $this->outcome(fn () => app(AssignRole::class)->handle($this->schoolAdmin, $this->teacher, Role::SchoolAdmin)));
        $this->assertSame('denied', $this->outcome(fn () => app(AssignRole::class)->handle($this->schoolAdmin, $this->teacher, Role::SuperAdmin)));
    }

    public function test_a_school_admin_gets_404_when_changing_roles_in_another_school(): void
    {
        $otherTeacher = $this->userWithRole(Role::Teacher);

        $this->assertSame('not-found', $this->outcome(fn () => app(AssignRole::class)->handle($this->schoolAdmin, $otherTeacher, Role::DeputyPrincipal)));
    }

    public function test_the_super_admin_can_make_someone_school_admin(): void
    {
        $superAdmin = $this->userWithRole(Role::SuperAdmin);

        app(AssignRole::class)->handle($superAdmin, $this->teacher, Role::SchoolAdmin);

        $this->assertTrue($this->teacher->fresh()->hasRole(Role::SchoolAdmin->value));
    }

    public function test_nobody_can_give_the_super_admin_role_through_the_app(): void
    {
        $superAdmin = $this->userWithRole(Role::SuperAdmin);

        $this->assertSame('denied', $this->outcome(fn () => app(AssignRole::class)->handle($superAdmin, $this->teacher, Role::SuperAdmin)));
        $this->assertFalse($this->teacher->fresh()->isSuperAdmin());
    }

    public function test_a_school_role_cannot_be_given_to_a_user_without_a_school(): void
    {
        $superAdmin = $this->userWithRole(Role::SuperAdmin);
        $orphan = User::factory()->withoutSchool()->create();

        $this->expectException(DomainException::class);

        app(AssignRole::class)->handle($superAdmin, $orphan, Role::Teacher);
    }

    // --- Viewing ----------------------------------------------------------

    public function test_viewing_users_follows_the_same_school_rule(): void
    {
        $otherTeacher = $this->userWithRole(Role::Teacher);

        $this->assertTrue(Gate::forUser($this->schoolAdmin)->allows('view', $this->teacher));
        $this->assertTrue(Gate::forUser($this->schoolAdmin)->inspect('view', $otherTeacher)->status() === 404);
        $this->assertTrue(Gate::forUser($this->teacher)->denies('view', $this->schoolAdmin));
        $this->assertTrue(Gate::forUser($this->teacher)->allows('view', $this->teacher) === false);
    }

    // --- The school rule ----------------------------------------------------

    public function test_only_the_super_admin_may_have_no_school(): void
    {
        $superAdmin = $this->userWithRole(Role::SuperAdmin);
        $noSchoolTeacher = User::factory()->withoutSchool()->create();
        $superAdminWithSchool = $this->userWithRole(Role::SuperAdmin, ['school_id' => $this->school->id]);

        $this->assertTrue($superAdmin->hasValidSchool());
        $this->assertTrue($this->teacher->hasValidSchool());
        $this->assertFalse($noSchoolTeacher->hasValidSchool());
        $this->assertFalse($superAdminWithSchool->hasValidSchool());
    }
}
