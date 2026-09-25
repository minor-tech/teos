<?php

// app/Actions/Scans/ManageScan.php

namespace App\Actions\Scans;

use App\Enums\ScanStatus;
use App\Jobs\ReadScan;
use App\Models\Scan;
use App\Models\User;
use App\Services\Ai\AiSpend;
use App\Support\Scans\ScanImages;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trying a failed scan again (while its photos still exist), and cancelling a scan: its photos
 * and what was read are deleted straight away.
 */
class ManageScan
{
    /**
     * @throws ValidationException
     */
    public function retry(User $actor, Scan $scan): void
    {
        Gate::forUser($actor)->authorize('update', $scan);

        if ($scan->status !== ScanStatus::Failed || ! $scan->hasImages()) {
            throw ValidationException::withMessages(['scan' => __('scans.cannot_retry')]);
        }

        if (AiSpend::blockedHere()) {
            throw ValidationException::withMessages(['scan' => __('scans.errors.test_mode')]);
        }

        if (! AiSpend::configured() || ! AiSpend::withinBudget()) {
            throw ValidationException::withMessages(['scan' => __(AiSpend::configured() ? 'scans.errors.over_budget' : 'scans.errors.not_configured')]);
        }

        $scan->forceFill(['status' => ScanStatus::Waiting->value, 'error' => null])->save();

        ReadScan::dispatch($scan->id);
    }

    public function cancel(User $actor, Scan $scan): void
    {
        Gate::forUser($actor)->authorize('update', $scan);

        if ($scan->status->closed()) {
            return;
        }

        ScanImages::delete($scan);
        $scan->forceFill(['status' => ScanStatus::Cancelled->value, 'result' => null])->save();
    }
}
