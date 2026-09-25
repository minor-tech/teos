<?php

// app/Actions/Scans/SaveScan.php

namespace App\Actions\Scans;

use App\Actions\Learners\ImportLearners;
use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Saves what the teacher confirmed on a scan's review screen, through the same action as typing it
 * in (so the same checks apply), then clears what the AI read: it's no longer needed.
 */
class SaveScan
{
    public function __construct(private ImportLearners $importLearners) {}

    /**
     * @param  array<string, mixed>  $input  the reviewed rows
     * @return string the message for the teacher
     *
     * @throws ValidationException
     */
    public function handle(User $actor, Scan $scan, array $input): string
    {
        Gate::forUser($actor)->authorize('update', $scan);

        if ($scan->status !== ScanStatus::Ready) {
            throw ValidationException::withMessages(['rows' => __('scans.not_ready')]);
        }

        $message = match ($scan->kind) {
            ScanKind::ClassList => $this->classList($actor, $scan, $input),
        };

        $scan->forceFill(['status' => ScanStatus::Saved->value, 'result' => null])->save();

        return $message;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function classList(User $actor, Scan $scan, array $input): string
    {
        $result = $this->importLearners->save($actor, ['class_id' => $scan->contextValue('class_id'), 'rows' => $input['rows'] ?? null], 'scan');

        $message = trans_choice('learners.import.saved', $result['added'], ['count' => $result['added']]);

        return $result['skipped'] === []
            ? $message
            : $message.' '.trans_choice('learners.import.saved_skipped', count($result['skipped']), ['count' => count($result['skipped'])]);
    }
}
