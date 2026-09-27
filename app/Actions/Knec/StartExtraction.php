<?php

// app/Actions/Knec/StartExtraction.php

namespace App\Actions\Knec;

use App\Enums\Permission;
use App\Enums\ScanStatus;
use App\Jobs\ExtractSbaSchedule;
use App\Models\KnecDocument;
use App\Models\KnecExtraction;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiSpend;
use App\Support\Audit;
use App\Support\Scans\ScanImages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * "Extract SBA schedule" on a circular (super admin only). The AI reads either the PDF itself (with a
 * provider that reads PDFs: Claude) or photos of the schedule pages (every provider). KNEC documents hold
 * no learner data, so this runs even in test mode (TEOS_AI_REAL_DATA_ALLOWED=false); the month's budget
 * still applies. The reading waits for the super admin's review.
 */
class StartExtraction
{
    /**
     * @param  array<string, mixed>  $input  source (pdf|photos), photos[], first_page
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $actor, KnecDocument $document, array $input): KnecExtraction
    {
        if (! $actor->checkPermissionTo(Permission::KnecDocumentsManage->value)) {
            throw new AuthorizationException;
        }

        if (! $document->isCircular()) {
            throw ValidationException::withMessages(['source' => __('knec.extract.not_circular')]);
        }

        $data = Validator::make($input, [
            'source' => ['required', 'in:pdf,photos'],
            'photos' => ['nullable', 'array', 'max:'.(int) config('teos.scans.max_pages')],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('teos.scans.max_photo_kb')],
            'first_page' => ['nullable', 'integer', 'between:1,999'],
        ])->validate();

        $provider = AiProvider::current();
        /** @var list<UploadedFile> $photos */
        $photos = array_values($data['photos'] ?? []);

        if ($data['source'] === 'pdf' && $provider->driver !== 'anthropic') {
            throw ValidationException::withMessages(['source' => __('knec.extract.pdf_not_supported', ['provider' => $provider->name])]);
        }

        if ($data['source'] === 'photos' && $photos === []) {
            throw ValidationException::withMessages(['photos' => __('knec.extract.need_photos')]);
        }

        if (! AiSpend::configured() || ! AiSpend::withinBudget()) {
            throw ValidationException::withMessages(['source' => __(AiSpend::configured() ? 'scans.errors.over_budget' : 'scans.errors.not_configured')]);
        }

        $extraction = (new KnecExtraction)->forceFill([
            'knec_document_id' => $document->id,
            'status' => ScanStatus::Waiting->value,
            'source' => $data['source'],
            'first_page' => $data['source'] === 'photos' ? (int) ($data['first_page'] ?? 1) : null,
            'images' => $data['source'] === 'photos' ? array_map(fn (UploadedFile $photo) => ScanImages::storeIn($photo, 'knec-extractions'), $photos) : null,
            'requested_by' => $actor->id,
        ]);
        $extraction->save();

        Audit::record('knec_extraction.started', $actor, $extraction, ['document' => $document->title, 'source' => $data['source'], 'provider' => $provider->name]);

        ExtractSbaSchedule::dispatch($extraction->id);

        return $extraction->refresh();
    }

    /**
     * Try again after a failure, while the photos (or the PDF) are still there.
     *
     * @throws AuthorizationException
     */
    public function retry(User $actor, KnecExtraction $extraction): void
    {
        if (! $actor->checkPermissionTo(Permission::KnecDocumentsManage->value)) {
            throw new AuthorizationException;
        }

        if ($extraction->status !== ScanStatus::Failed || ($extraction->source === 'photos' && ($extraction->images ?? []) === [])) {
            return;
        }

        $extraction->forceFill(['status' => ScanStatus::Waiting->value, 'error' => null])->save();
        ExtractSbaSchedule::dispatch($extraction->id);
    }
}
