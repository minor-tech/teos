<?php

// app/Http/Controllers/LearnerDetailsController.php

namespace App\Http\Controllers;

use App\Actions\Learners\ImportLearnerDetails;
use App\Http\Responses\FormSaved;
use App\Models\Learner;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The learner record fields from Excel or CSV: template, upload, preview (kept in the session: the rows,
 * never the file), confirm.
 */
class LearnerDetailsController extends Controller
{
    private const PREVIEW = 'learner_details_preview';

    public function show(Request $request): View
    {
        Gate::authorize('create', Learner::class);

        return view('learners.details', ['preview' => $request->session()->get(self::PREVIEW)]);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('create', Learner::class);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            fputcsv($out, ImportLearnerDetails::template(), escape: '');
            fclose($out);
        }, 'teos-learner-details.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function upload(Request $request, ImportLearnerDetails $import): FormSaved
    {
        $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:xlsx,csv']], ['file.extensions' => __('learners.details.wrong_type')]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $preview = $import->preview($this->user($request), (string) $file->getRealPath(), $file->getClientOriginalExtension());

        if ($preview['error'] !== null) {
            throw ValidationException::withMessages(['file' => $preview['error']]);
        }

        $request->session()->put(self::PREVIEW, $preview['rows']);

        return new FormSaved(__('learners.details.check'), route('learners.details'), 'info');
    }

    public function confirm(Request $request, ImportLearnerDetails $import): FormSaved
    {
        $rows = (array) $request->session()->pull(self::PREVIEW, []);
        $saved = $import->save($this->user($request), $rows);

        return new FormSaved(trans_choice('learners.details.saved', $saved, ['count' => $saved]), route('learners.index'));
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PREVIEW);

        return redirect()->route('learners.details');
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
