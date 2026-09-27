<?php

// app/Jobs/ExtractSbaSchedule.php

namespace App\Jobs;

use App\Enums\ScanStatus;
use App\Models\KnecExtraction;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiProvider;
use App\Services\Ai\Readers\SbaScheduleReader;
use App\Support\Knec\KnecFiles;
use App\Support\Scans\ScanImages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Reads a circular's SBA schedule with AI, in the background (like ReadScan). The PDF goes in one call;
 * photos go as many per call as the provider takes, and each row's page is counted from the first photo's
 * page number. On success the rows wait for the super admin's review and the photos are deleted.
 */
class ExtractSbaSchedule implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    private const RETRY_AFTER = [30, 120];

    public function __construct(public int $extractionId) {}

    public function handle(AiClient $client, SbaScheduleReader $reader): void
    {
        $extraction = KnecExtraction::query()->with('document')->find($this->extractionId);

        if ($extraction === null || ! $extraction->status->inProgress()) {
            return;
        }

        $extraction->forceFill(['status' => ScanStatus::Reading->value])->save();
        $photos = $extraction->source === 'photos';

        try {
            $result = $photos ? $this->readPhotos($client, $reader, $extraction) : $this->readPdf($client, $reader, $extraction);
        } catch (AiException $exception) {
            if ($exception->retryable && $this->attempts() < $this->tries) {
                $extraction->forceFill(['status' => ScanStatus::Waiting->value, 'error' => __('scans.errors.trying_again')])->save();
                $this->release(self::RETRY_AFTER[$this->attempts() - 1] ?? 120);

                return;
            }

            $this->markFailed($extraction, $exception->teacherMessage());

            return;
        }

        if ($result === null) {
            $this->markFailed($extraction, __('scans.errors.photos_gone'));

            return;
        }

        $extraction->forceFill([
            'status' => ScanStatus::Ready->value,
            'result' => $result,
            'error' => null,
            'read_at' => now(),
            'provider' => AiProvider::current()->name,
            'model' => mb_substr(AiProvider::current()->model, 0, 60),
        ])->save();

        if ($photos) {
            ScanImages::deletePaths($extraction->images ?? []);
            $extraction->forceFill(['images' => null, 'images_deleted_at' => now()])->save();
        }
    }

    public function failed(?Throwable $exception): void
    {
        $extraction = KnecExtraction::query()->find($this->extractionId);

        if ($extraction !== null && $extraction->status->inProgress()) {
            $this->markFailed($extraction, __('scans.errors.failed'));
        }
    }

    /**
     * @return array{rows: list<array<string, mixed>>, note: string}|null
     *
     * @throws AiException
     */
    private function readPdf(AiClient $client, SbaScheduleReader $reader, KnecExtraction $extraction): ?array
    {
        $pdf = KnecFiles::forAi($extraction->document);

        return $pdf === null ? null : $reader->check($client->readJson($reader->request($extraction, [$pdf], photos: false)));
    }

    /**
     * @return array{rows: list<array<string, mixed>>, note: string}|null
     *
     * @throws AiException
     */
    private function readPhotos(AiClient $client, SbaScheduleReader $reader, KnecExtraction $extraction): ?array
    {
        $images = ScanImages::loadPaths($extraction->images ?? []);
        if ($images === []) {
            return null;
        }

        $perCall = AiProvider::current()->imagesPerCall;
        $rows = [];
        $notes = [];

        foreach (array_chunk($images, $perCall) as $index => $batch) {
            // Page of this batch's first photo, minus one: the reader numbers photos from 1 in each call.
            $offset = ((int) ($extraction->first_page ?? 1)) - 1 + $index * $perCall;
            $part = $reader->check($client->readJson($reader->request($extraction, $batch, photos: true)), $offset);

            // Readers sometimes give the page number printed on the page instead of the photo's number: a page
            // outside this batch is set to the batch's first page (with one photo per call, that is exact).
            $part['rows'] = array_map(fn (array $row) => $row['page'] === null || $row['page'] <= $offset || $row['page'] > $offset + count($batch)
                ? [...$row, 'page' => $offset + 1]
                : $row, $part['rows']);

            $rows = [...$rows, ...$part['rows']];
            $notes[] = $part['note'];
        }

        return ['rows' => $rows, 'note' => trim(implode(' ', array_unique(array_filter($notes))))];
    }

    private function markFailed(KnecExtraction $extraction, string $message): void
    {
        $extraction->forceFill(['status' => ScanStatus::Failed->value, 'error' => mb_substr($message, 0, 255)])->save();
    }
}
