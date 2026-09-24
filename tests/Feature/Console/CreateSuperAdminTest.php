<?php

// tests/Feature/Console/CreateSuperAdminTest.php

namespace Tests\Feature\Console;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

class CreateSuperAdminTest extends TestCase
{
    private const PASSWORD = 'Str0ng-secret-99';

    /**
     * @param  array<string, string>  $answers
     */
    private function runCommand(array $answers = [], bool $force = false): PendingCommand
    {
        $answers = [
            'name' => 'Kelvoh Admin',
            'phone' => '0712345678',
            'email' => 'Admin@Example.com',
            'password' => self::PASSWORD,
            'confirm' => self::PASSWORD,
            ...$answers,
        ];

        return $this->artisan('teos:create-super-admin', $force ? ['--force' => true] : [])
            ->expectsQuestion('Full name', $answers['name'])
            ->expectsQuestion('Phone number', $answers['phone'])
            ->expectsQuestion('Email', $answers['email'])
            ->expectsQuestion('Password (at least 8 characters, not the phone number)', $answers['password'])
            ->expectsQuestion('Type the password again', $answers['confirm'])
            ->doesntExpectOutputToContain($answers['password']);
    }

    public function test_it_creates_a_super_admin_with_no_school(): void
    {
        $this->runCommand()
            ->expectsOutputToContain('Super admin created: Kelvoh Admin (0712345678).')
            ->assertSuccessful();

        $user = User::query()->sole();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertSame([Role::SuperAdmin->value], $user->getRoleNames()->all());
        $this->assertNull($user->school_id);
        $this->assertSame('+254712345678', $user->phone);
        $this->assertSame('admin@example.com', $user->email);
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_it_works_on_a_fresh_database_without_roles(): void
    {
        $this->assertDatabaseEmpty('roles');

        $this->runCommand()->assertSuccessful();

        $this->assertDatabaseCount('roles', count(Role::cases()));
    }

    public function test_it_refuses_when_a_super_admin_exists(): void
    {
        $this->userWithRole(Role::SuperAdmin);

        $this->artisan('teos:create-super-admin')
            ->expectsOutputToContain('A super admin already exists')
            ->assertFailed();

        $this->assertSame(1, User::query()->count());
    }

    public function test_force_adds_another_super_admin_and_leaves_the_first_untouched(): void
    {
        $first = $this->userWithRole(Role::SuperAdmin, ['phone' => '0700000001']);
        $before = $first->fresh()->toArray();

        $this->runCommand(force: true)->assertSuccessful();

        $this->assertSame(2, User::role(Role::SuperAdmin->value)->count());
        $this->assertSame($before, $first->fresh()->toArray());
    }

    public function test_it_rejects_an_invalid_phone(): void
    {
        $this->runCommand(['phone' => '0812345678'])
            ->expectsOutputToContain(__('validation.kenyan_phone'))
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_it_rejects_a_phone_already_in_use_in_any_format(): void
    {
        User::factory()->create(['phone' => '0712345678']);

        $this->runCommand(['phone' => '+254 712 345 678'])->assertFailed();

        $this->assertSame(1, User::query()->count());
    }

    public function test_it_rejects_an_email_already_in_use(): void
    {
        User::factory()->create(['email' => 'admin@example.com']);

        $this->runCommand()->assertFailed();

        $this->assertSame(1, User::query()->count());
    }

    public function test_it_rejects_a_short_password(): void
    {
        $this->runCommand(['password' => 'short', 'confirm' => 'short'])->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_it_rejects_the_phone_number_as_password(): void
    {
        $this->runCommand(['password' => '254712345678', 'confirm' => '254712345678'])
            ->expectsOutputToContain(__('validation.not_phone_number'))
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_it_rejects_a_mismatched_confirmation(): void
    {
        $this->runCommand(['confirm' => 'Different-secret-99'])->assertFailed();

        $this->assertSame(0, User::query()->count());
    }
}
