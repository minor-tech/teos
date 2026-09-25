<?php

// tests/Feature/Schools/ChangeSchoolStatusAndPlanTest.php

namespace Tests\Feature\Schools;

use App\Actions\Schools\ChangeSchoolPlan;
use App\Actions\Schools\ChangeSchoolStatus;
use App\Enums\Role;
use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Events\SchoolPlanChanged;
use App\Events\SchoolStatusChanged;
use App\Models\School;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChangeSchoolStatusAndPlanTest extends TestCase
{
    public function test_the_super_admin_can_change_a_schools_status(): void
    {
        Event::fake([SchoolStatusChanged::class]);
        $admin = $this->userWithRole(Role::SuperAdmin);
        $school = School::factory()->create();

        app(ChangeSchoolStatus::class)->suspend($admin, $school, 'Duplicate of another school');

        $this->assertSame(SchoolStatus::Suspended, $school->fresh()->status);
        Event::assertDispatched(SchoolStatusChanged::class, fn (SchoolStatusChanged $event) => $event->actor->is($admin)
            && $event->from === SchoolStatus::TeacherMode
            && $event->to === SchoolStatus::Suspended
            && $event->reason === 'Duplicate of another school');
    }

    public function test_the_super_admin_can_change_a_schools_plan(): void
    {
        Event::fake([SchoolPlanChanged::class]);
        $admin = $this->userWithRole(Role::SuperAdmin);
        $school = School::factory()->create();

        app(ChangeSchoolPlan::class)->handle($admin, $school, SchoolPlan::School);

        $this->assertSame(SchoolPlan::School, $school->fresh()->plan);
        Event::assertDispatched(SchoolPlanChanged::class);
    }

    public function test_setting_the_same_value_records_nothing(): void
    {
        Event::fake([SchoolStatusChanged::class]);
        $admin = $this->userWithRole(Role::SuperAdmin);

        // Unsuspending a school that isn't suspended changes nothing.
        app(ChangeSchoolStatus::class)->unsuspend($admin, School::factory()->create());

        Event::assertNotDispatched(SchoolStatusChanged::class);
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function otherRoles(): array
    {
        return [
            'school admin' => [Role::SchoolAdmin],
            'teacher' => [Role::Teacher],
            'deputy principal' => [Role::DeputyPrincipal],
        ];
    }

    #[DataProvider('otherRoles')]
    public function test_nobody_else_can_change_status_even_for_their_own_school(Role $role): void
    {
        $user = $this->userWithRole($role);

        $this->expectException(AuthorizationException::class);

        app(ChangeSchoolStatus::class)->suspend($user, $user->school, 'Trying');
    }

    #[DataProvider('otherRoles')]
    public function test_nobody_else_can_change_plan_even_for_their_own_school(Role $role): void
    {
        $user = $this->userWithRole($role);

        try {
            app(ChangeSchoolPlan::class)->handle($user, $user->school, SchoolPlan::School);
            $this->fail('Expected the change to be refused.');
        } catch (AuthorizationException) {
            $this->assertSame(SchoolPlan::None, $user->school->fresh()->plan);
        }
    }
}
