<?php

// app/Console/Commands/PruneScans.php

namespace App\Console\Commands;

use App\Enums\ScanStatus;
use App\Models\Scan;
use App\Support\Scans\ScanImages;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('teos:prune-scans')]
#[Description('Delete scan photos, and unsaved readings, older than the retention limit (runs hourly)')]
class PruneScans extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('teos.scans.max_retention_days'));
        $photos = 0;
        $closed = 0;

        Scan::acrossSchools()
            ->where('created_at', '<', $cutoff)
            ->where(fn ($query) => $query->whereNotNull('images')->orWhereNotNull('result')->orWhereIn('status', [
                ScanStatus::Waiting->value, ScanStatus::Reading->value, ScanStatus::Ready->value, ScanStatus::Failed->value,
            ]))
            ->chunkById(100, function ($scans) use (&$photos, &$closed): void {
                foreach ($scans as $scan) {
                    if ($scan->hasImages()) {
                        ScanImages::delete($scan);
                        $photos++;
                    }

                    // Never reviewed in time: what was read (learner names) goes too.
                    if (! $scan->status->closed() || $scan->result !== null) {
                        $scan->forceFill(['status' => $scan->status->closed() ? $scan->status->value : ScanStatus::Cancelled->value, 'result' => null])->save();
                        $closed++;
                    }
                }
            });

        $this->components->info("Deleted photos of {$photos} scans; closed {$closed} unsaved scans.");

        return self::SUCCESS;
    }
}
