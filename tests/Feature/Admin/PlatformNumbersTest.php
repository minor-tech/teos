<?php

// tests/Feature/Admin/PlatformNumbersTest.php

namespace Tests\Feature\Admin;

use App\Actions\Admin\PlatformNumbers;
use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\Role;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\SupportSession;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformNumbersTest extends TestCase
{
    public function test_every_number_is_counted_correctly(): void
    {
        $open = School::factory()->create();
        $claimed = School::factory()->claimed()->create();
        School::factory()->suspended()->create();
        $merged = School::factory()->create();
        $merged->forceFill(['merged_into_id' => $open->id])->save();
        $merged->delete();
        School::factory()->create(['created_at' => now()->subDays(20)]);

        $active = $this->userWithRole(Role::Teacher, ['school_id' => $open->id]);
        $this->userWithRole(Role::Teacher, ['school_id' => $open->id, 'created_at' => now()->subDays(20)]);
        $this->userWithRole(Role::Teacher, ['school_id' => $open->id, 'is_active' => false]);
        $waiting = $this->userWithRole(Role::Teacher, ['school_id' => $claimed->id]);
        app(RequestToJoinSchool::class)->handle($waiting, $claimed);
        $superAdmin = $this->userWithRole(Role::SuperAdmin);

        // Active this week: one teacher, however many sign-ins; old sign-ins and the super admin don't count.
        Audit::record('user.login', $active, $active);
        Audit::record('user.login', $active, $active);
        Audit::record('user.login', $superAdmin, $superAdmin);
        $old = Audit::record('user.login', $waiting, $waiting);
        DB::table('audit_logs')->where('id', $old->id)->update(['created_at' => now()->subDays(8)]);

        app(CurrentSchool::class)->runFor($open, function () use ($active): void {
            (new SchoolClaim(['position' => 'principal']))->forceFill(['user_id' => $active->id])->save();
        });

        (new SupportSession)->forceFill(['super_admin_id' => $superAdmin->id, 'user_id' => $active->id, 'reason' => 'x', 'started_at' => now()])->save();
        (new SupportSession)->forceFill(['super_admin_id' => $superAdmin->id, 'user_id' => $active->id, 'reason' => 'x', 'started_at' => now()->subDays(40)])->save();

        $numbers = app(PlatformNumbers::class)->handle();

        $this->assertSame(2, $numbers['teachers']);
        $this->assertSame(1, $numbers['deactivated']);
        $this->assertSame(4, $numbers['schools']);
        $this->assertSame(2, $numbers['teacher_mode']);
        $this->assertSame(1, $numbers['claimed']);
        $this->assertSame(1, $numbers['suspended']);
        $this->assertSame(1, $numbers['active_this_week']);
        $this->assertSame(2, $numbers['new_teachers']);
        $this->assertSame(3, $numbers['new_schools']);
        $this->assertSame(1, $numbers['pending_claims']);
        $this->assertSame(1, $numbers['support_sessions']);
    }

    public function test_the_console_home_shows_the_numbers_and_the_scans_placeholder(): void
    {
        $this->userWithRole(Role::Teacher);
        $this->signInAsSuperAdmin();

        $this->get('/admin')
            ->assertOk()
            ->assertSee(__('admin.numbers.title'))
            ->assertSee(__('admin.numbers.active_this_week'))
            ->assertSee(__('admin.numbers.scans_later'));
    }

    public function test_the_numbers_use_a_fixed_number_of_queries(): void
    {
        $numbers = app(PlatformNumbers::class);
        $queriesFor = function (int $count) use ($numbers): int {
            User::factory()->count($count)->create();

            DB::flushQueryLog();
            DB::enableQueryLog();
            $numbers->handle();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->assertSame($queriesFor(2), $queriesFor(15));
    }

    public function test_only_the_super_admin_sees_the_numbers(): void
    {
        $this->signInAsSchoolAdmin();

        $this->get('/admin')->assertForbidden();
    }
}
