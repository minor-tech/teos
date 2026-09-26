<?php

// app/Actions/Scans/UploadMarkList.php

namespace App\Actions\Scans;

use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Jobs\ReadScan;
use App\Models\Scan;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiSpend;
use App\Support\Assessment\MarkListFile;
use App\Support\Scans\ScanAllowance;
use App\Support\Scans\ScanImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * A mark list file into an assessment. Excel and CSV are read by TEOS itself (no AI) and go straight
 * to the review, as a mark sheet read from a "file". A PDF is read by AI, only with a provider that
 * reads PDFs (Anthropic); otherwise the teacher is asked for Excel or a photo.
 */
class UploadMarkList
{
    /**
     * @param  array<string, mixed>  $input  assessment_id, file
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $input): Scan
    {
        Gate::forUser($actor)->authorize('create', Scan::class);

        Validator::make($input, [
            'file' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv,pdf'],
        ], ['file.extensions' => __('assessments.upload.wrong_type')])->validate();

        $assessment = StartScan::marksAssessment($actor, $input['assessment_id'] ?? null);
        /** @var UploadedFile $file */
        $file = $input['file'];
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'pdf') {
            return $this->pdf($actor, $assessment->id, $assessment->out_of, $file);
        }

        $read = MarkListFile::read((string) $file->getRealPath(), $extension, $assessment->name);

        if ($read['error'] !== null) {
            throw ValidationException::withMessages(['file' => $read['error']]);
        }

        $scan = (new Scan)->forceFill([
            'school_id' => $actor->school_id,
            'user_id' => $actor->id,
            'kind' => ScanKind::MarkSheet->value,
            'status' => ScanStatus::Ready->value,
            'context' => ['assessment_id' => $assessment->id, 'file' => mb_substr($file->getClientOriginalName(), 0, 120)],
            'pages' => 0,
            'result' => ['rows' => $read['rows'], 'note' => ''],
            'provider' => 'file',
            'read_at' => now(),
        ]);
        $scan->save();

        return $scan;
    }

    /**
     * @throws ValidationException
     */
    private function pdf(User $actor, int $assessmentId, ?int $outOf, UploadedFile $file): Scan
    {
        if (AiSpend::blockedHere()) {
            throw ValidationException::withMessages(['file' => __('scans.errors.test_mode')]);
        }

        if (AiProvider::current()->driver !== 'anthropic') {
            throw ValidationException::withMessages(['file' => __('assessments.upload.pdf_not_supported')]);
        }

        if (! AiSpend::configured() || ! AiSpend::withinBudget()) {
            throw ValidationException::withMessages(['file' => __(AiSpend::configured() ? 'scans.errors.over_budget' : 'scans.errors.not_configured')]);
        }

        if (ScanAllowance::remaining($actor) < 1) {
            throw ValidationException::withMessages(['file' => __('scans.allowance_used', ['remaining' => 0, 'total' => ScanAllowance::perTerm()])]);
        }

        $scan = (new Scan)->forceFill([
            'school_id' => $actor->school_id,
            'user_id' => $actor->id,
            'kind' => ScanKind::MarkSheet->value,
            'status' => ScanStatus::Waiting->value,
            'context' => ['assessment_id' => $assessmentId, 'out_of' => $outOf, 'file' => mb_substr($file->getClientOriginalName(), 0, 120)],
            'pages' => 1,
            'images' => [ScanImages::store($file, (int) $actor->school_id)],
        ]);
        $scan->save();

        ReadScan::dispatch($scan->id);

        return $scan->refresh();
    }
}
