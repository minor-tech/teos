<?php

// app/Console/Commands/SyncPermissions.php

namespace App\Console\Commands;

use App\Actions\Roles\SyncRolesAndPermissions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('teos:sync-permissions')]
#[Description('Create or update TEOS roles and permissions (safe to repeat; never touches users)')]
class SyncPermissions extends Command
{
    public function handle(SyncRolesAndPermissions $sync): int
    {
        $result = $sync->handle();

        $this->components->info("Roles and permissions are up to date ({$result['roles']} roles, {$result['permissions']} permissions).");

        return self::SUCCESS;
    }
}
