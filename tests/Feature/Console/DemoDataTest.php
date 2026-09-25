<?php

// tests/Feature/Console/DemoDataTest.php

namespace Tests\Feature\Console;

use App\Enums\ClaimStatus;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    private const PASSWORD = 'demo-pass-123';

    private function create(): PendingCommand
    {
        $this->app['env'] = 'local';

        return $this->artisan('teos:demo-data')
            ->expectsQuestion('Password for all demo teachers (at least 8 characters)', self::PASSWORD)
            ->doesntExpectOutputToContain(self::PASSWORD);
    }

    public function test_it_refuses_outside_the_local_environment(): void
    {
        $this->artisan('teos:demo-data')
            ->expectsOutputToContain('APP_ENV=local')
            ->assertFailed();

        $this->assertSame(0, School::query()->count());
    }

    public function test_it_creates_schools_teachers_and_claims(): void
    {
        $this->create()->expectsOutputToContain('Created 8 demo schools, 27 teachers and 3 pending claims.')->assertSuccessful();

        $this->assertSame(8, School::query()->where('name', 'like', '[Demo] %')->count());
        $this->assertSame(27, User::role(Role::Teacher->value)->count());
        $this->assertSame(3, SchoolClaim::acrossSchools()->where('status', ClaimStatus::Pending->value)->count());
        $this->assertSame(1, School::query()->where('status', SchoolStatus::Suspended->value)->count());

        $teacher = User::query()->where('phone', '+254700900001')->sole();
        $this->assertTrue(Hash::check(self::PASSWORD, $teacher->password));
        $this->assertTrue($teacher->hasValidSchool());
        $this->assertSame(0, User::query()->whereNotLike('phone', '+2547009%')->count());
    }

    public function test_a_demo_teacher_can_sign_in(): void
    {
        $this->create()->assertSuccessful();
        $this->app['env'] = 'testing';

        $this->postJson('/login', ['login' => '0700900001', 'password' => self::PASSWORD])->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_running_it_twice_does_not_duplicate(): void
    {
        $this->create()->assertSuccessful();

        $this->artisan('teos:demo-data')->expectsOutputToContain('already exists')->assertSuccessful();

        $this->assertSame(8, School::query()->count());
    }

    public function test_remove_deletes_only_demo_data(): void
    {
        $superAdmin = $this->userWithRole(Role::SuperAdmin);
        $realSchool = School::factory()->create(['name' => 'Real Junior School']);
        // A real teacher whose number happens to be in the demo range must survive.
        $realTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $realSchool->id, 'phone' => '+254700999999']);
        $this->create()->assertSuccessful();

        $this->artisan('teos:demo-data', ['--remove' => true])
            ->expectsOutputToContain('Removed 8 demo schools, 27 teachers and 3 claims.')
            ->assertSuccessful();

        $this->assertSame(0, School::withTrashed()->where('name', 'like', '[Demo]%')->count());
        $this->assertSame(0, SchoolClaim::acrossSchools()->count());
        $this->assertNotNull($superAdmin->fresh());
        $this->assertNotNull($realSchool->fresh());
        $this->assertNotNull($realTeacher->fresh());
        $this->assertSame(0, DB::table('model_has_roles')->whereNotIn('model_id', User::query()->pluck('id'))->count());
    }
}
