<?php

// app/Jobs/DetectFormFields.php

namespace App\Jobs;

use App\Models\FormTemplate;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiProvider;
use App\Services\Ai\Readers\FormFieldsReader;
use App\Support\Scans\ScanImages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * "Detect fields" on an official template, in the background: its page images, as many per call as the
 * provider takes. The fields wait for the super admin's mapping; the page images are kept (they are the layout).
 */
class DetectFormFields implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(public int $templateId) {}

    public function handle(AiClient $client, FormFieldsReader $reader): void
    {
        $template = FormTemplate::query()->find($this->templateId);
        if ($template === null || $template->status !== 'detecting') {
            return;
        }

        $paths = $template->page_images ?? [];
        $perCall = AiProvider::current()->imagesPerCall;
        $fields = [];

        try {
            foreach (array_chunk($paths, $perCall) as $index => $batch) {
                $first = 1 + $index * $perCall;
                $images = ScanImages::loadPaths($batch);
                $fields = [...$fields, ...$reader->check($client->readJson($reader->request($template, $images, $first)), count($batch), $first)];
            }
        } catch (AiException $exception) {
            $template->forceFill(['status' => FormTemplate::DRAFT, 'error' => mb_substr($exception->teacherMessage(), 0, 255)])->save();

            return;
        }

        $template->forceFill(['status' => FormTemplate::DRAFT, 'fields' => $fields, 'error' => $fields === [] ? __('forms.templates.none_found') : null])->save();
    }

    public function failed(?Throwable $exception): void
    {
        FormTemplate::query()->whereKey($this->templateId)->where('status', 'detecting')->update(['status' => FormTemplate::DRAFT, 'error' => __('scans.errors.failed')]);
    }
}
