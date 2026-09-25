<?php

// app/Jobs/ReadScan.php

namespace App\Jobs;

use App\Enums\ScanStatus;
use App\Models\Scan;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiProvider;
use App\Support\Scans\ScanImages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Reads a scan's photos with AI, in the background. On success the answer waits on the scan for the
 * teacher's review and the photos are deleted. When the AI is busy it tries again later; when it
 * gives up, the scan is marked failed (the photos stay for "Try again" until teos:prune-scans).
 */
class ReadScan implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 240;

    /** Seconds to wait before trying again when the AI is busy. */
    private const RETRY_AFTER = [30, 120];

    public function __construct(public int $scanId) {}

    public function handle(AiClient $client): void
    {
        $scan = Scan::acrossSchools()->find($this->scanId);

        if ($scan === null || ! $scan->status->inProgress()) {
            return;
        }

        $scan->forceFill(['status' => ScanStatus::Reading->value])->save();
        $images = ScanImages::load($scan);

        if ($images === []) {
            $this->markFailed($scan, __('scans.errors.photos_gone'));

            return;
        }

        $reader = $scan->kind->reader();

        try {
            $result = $reader->check($scan, $client->readJson($reader->request($scan, $images)));
        } catch (AiException $exception) {
            if ($exception->retryable && $this->attempts() < $this->tries) {
                $scan->forceFill(['status' => ScanStatus::Waiting->value, 'error' => __('scans.errors.trying_again')])->save();
                $this->release(self::RETRY_AFTER[$this->attempts() - 1] ?? 120);

                return;
            }

            $this->markFailed($scan, $exception->teacherMessage());

            return;
        }

        $scan->forceFill([
            'status' => ScanStatus::Ready->value,
            'result' => $result,
            'error' => null,
            'read_at' => now(),
            // For the accuracy log: who read it.
            'provider' => AiProvider::current()->name,
            'model' => mb_substr(AiProvider::current()->model, 0, 60),
        ])->save();

        ScanImages::delete($scan);
    }

    /**
     * Anything unexpected (a crash, a timeout): the teacher sees a clear message, not a spinner forever.
     */
    public function failed(?Throwable $exception): void
    {
        $scan = Scan::acrossSchools()->find($this->scanId);

        if ($scan !== null && $scan->status->inProgress()) {
            $this->markFailed($scan, __('scans.errors.failed'));
        }
    }

    private function markFailed(Scan $scan, string $message): void
    {
        $scan->forceFill(['status' => ScanStatus::Failed->value, 'error' => mb_substr($message, 0, 255)])->save();
    }
}
