<?php

// app/Http/Controllers/Admin/ExtractionController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Knec\SaveExtraction;
use App\Actions\Knec\StartExtraction;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\KnecDocument;
use App\Models\KnecExtraction;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Support\Knec\ExtractionReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Extract SBA schedule" (super admin only): start the reading, watch it, review the rows on the shared
 * review grid, and save them as schedule entries linked to the circular, or discard them.
 */
class ExtractionController extends Controller
{
    public function store(Request $request, KnecDocument $document, StartExtraction $start): FormSaved
    {
        $extraction = $start->handle($this->user($request), $document, $request->only(['source', 'photos', 'first_page']));

        return new FormSaved(__('knec.extract.reading_title'), route('admin.extractions.show', $extraction));
    }

    public function show(KnecExtraction $extraction): View
    {
        $extraction->load('document');

        return view('admin.extractions.show', [
            'extraction' => $extraction,
            'rows' => $extraction->status->value === 'ready' ? ExtractionReview::rows($extraction) : [],
            'columns' => ExtractionReview::columns(),
            'provider' => AiProvider::current()->name,
        ]);
    }

    public function status(KnecExtraction $extraction): JsonResponse
    {
        return response()->json(['status' => $extraction->status->value, 'in_progress' => $extraction->status->inProgress()]);
    }

    public function confirm(Request $request, KnecExtraction $extraction, SaveExtraction $save): FormSaved
    {
        $saved = $save->confirm($this->user($request), $extraction, (array) $request->input('rows', []));

        return new FormSaved(trans_choice('knec.extract.saved', $saved, ['count' => $saved]), route('admin.knec-documents.show', $extraction->knec_document_id));
    }

    public function retry(Request $request, KnecExtraction $extraction, StartExtraction $start): FormSaved
    {
        $start->retry($this->user($request), $extraction);

        return new FormSaved(__('knec.extract.reading_title'), route('admin.extractions.show', $extraction));
    }

    public function destroy(Request $request, KnecExtraction $extraction, SaveExtraction $save): FormSaved
    {
        $save->discard($this->user($request), $extraction);

        return new FormSaved(__('knec.extract.discarded'), route('admin.knec-documents.show', $extraction->knec_document_id));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
