<?php

// app/Console/Commands/PrunePasswordResets.php

namespace App\Console\Commands;

use App\Models\PasswordResetCode;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('teos:prune-password-resets')]
#[Description('Delete password resets that expired before they were finished (runs daily)')]
class PrunePasswordResets extends Command
{
    public function handle(): int
    {
        $deleted = PasswordResetCode::query()->where('expires_at', '<', now())->delete();

        $this->components->info("Deleted {$deleted} expired password resets.");

        return self::SUCCESS;
    }
}
