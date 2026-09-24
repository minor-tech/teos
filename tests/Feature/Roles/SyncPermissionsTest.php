<?php

// tests/Feature/Roles/SyncPermissionsTest.php

namespace Tests\Feature\Roles;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\TestCase;

class SyncPermissionsTest extends TestCase
{
    public function test_it_creates_every_role_and_permission(): void
    {
        $this->artisan('teos:sync-permissions')->assertSuccessful();

        $this->assertEqualsCanonicalizing(
            array_map(fn (Role $role) => $role->value, Role::cases()),
            RoleModel::query()->pluck('name')->all()
        );
        $this->assertEqualsCanonicalizing(
            array_map(fn (Permission $permission) => $permission->value, Permission::cases()),
            PermissionModel::query()->pluck('name')->all()
        );
    }

    public function test_each_role_gets_exactly_its_listed_permissions(): void
    {
        $this->artisan('teos:sync-permissions')->assertSuccessful();

        foreach (Role::cases() as $role) {
            $this->assertEqualsCanonicalizing(
                array_map(fn (Permission $permission) => $permission->value, Permission::forRole($role)),
                RoleModel::findByName($role->value)->permissions->pluck('name')->all(),
                "Role [{$role->value}] has the wrong permissions."
            );
        }
    }

    public function test_deputy_principal_exists_with_no_permissions(): void
    {
        $this->artisan('teos:sync-permissions')->assertSuccessful();

        $this->assertCount(0, RoleModel::findByName(Role::DeputyPrincipal->value)->permissions);
    }

    public function test_running_it_twice_changes_nothing(): void
    {
        $this->artisan('teos:sync-permissions')->assertSuccessful();
        $roles = RoleModel::query()->count();
        $permissions = PermissionModel::query()->count();

        $this->artisan('teos:sync-permissions')->assertSuccessful();

        $this->assertSame($roles, RoleModel::query()->count());
        $this->assertSame($permissions, PermissionModel::query()->count());
    }

    public function test_it_never_touches_users(): void
    {
        $teacher = $this->userWithRole(Role::Teacher);
        $before = $teacher->fresh()->toArray();

        $this->artisan('teos:sync-permissions')->assertSuccessful();

        $this->assertSame($before, $teacher->fresh()->toArray());
        $this->assertTrue($teacher->fresh()->hasRole(Role::Teacher->value));
        $this->assertSame(1, User::query()->count());
    }

    public function test_a_permission_removed_from_a_role_in_code_is_removed_from_the_database(): void
    {
        $this->artisan('teos:sync-permissions')->assertSuccessful();
        RoleModel::findByName(Role::Teacher->value)->givePermissionTo(Permission::SchoolsChangePlan->value);

        $this->artisan('teos:sync-permissions')->assertSuccessful();

        $this->assertFalse(RoleModel::findByName(Role::Teacher->value)->hasPermissionTo(Permission::SchoolsChangePlan->value));
    }
}
