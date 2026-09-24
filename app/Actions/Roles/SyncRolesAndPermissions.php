<?php

// app/Actions/Roles/SyncRolesAndPermissions.php

namespace App\Actions\Roles;

use App\Enums\Permission;
use App\Enums\Role;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Makes the roles and permissions in the database match App\Enums\Role and App\Enums\Permission.
 * Safe to run any number of times. Never touches users.
 */
class SyncRolesAndPermissions
{
    public function __construct(private PermissionRegistrar $registrar) {}

    /**
     * @return array{roles: int, permissions: int}
     */
    public function handle(): array
    {
        $this->registrar->forgetCachedPermissions();

        foreach (Permission::cases() as $permission) {
            PermissionModel::findOrCreate($permission->value, 'web');
        }

        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web')->syncPermissions(
                array_map(fn (Permission $permission) => $permission->value, Permission::forRole($role))
            );
        }

        $this->registrar->forgetCachedPermissions();

        return ['roles' => count(Role::cases()), 'permissions' => count(Permission::cases())];
    }
}
