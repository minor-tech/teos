<?php

// app/Console/Commands/PrunePendingSignups.php

namespace App\Console\Commands;

use App\Models\PendingSignup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('teos:prune-pending-signups')]
#[Description('Delete signups that expired before they were finished (runs daily)')]
class PrunePendingSignups extends Command
{
    public function handle(): int
    {
        $deleted = PendingSignup::query()->where('expires_at', '<', now())->delete();

        $this->components->info("Deleted {$deleted} expired pending signups.");

        return self::SUCCESS;
    }
}
