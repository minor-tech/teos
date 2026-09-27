<?php

// app/Http/Controllers/KnecDocumentController.php

namespace App\Http\Controllers;

use App\Models\KnecDocument;
use App\Models\User;
use App\Support\Knec\KnecFiles;
use App\Support\Knec\KnecLibrary;
use App\Support\TeacherGrades;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The teacher's KNEC documents: the ones for the grades they teach, newest first, each opened in the
 * browser's own PDF viewer or downloaded. Another grade's document answers 404.
 */
class KnecDocumentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        $newSince = KnecLibrary::newSince($user);
        $documents = KnecLibrary::query($user)->paginate((int) config('teos.pagination.per_page'));

        // This visit counts as seen: next time only newer documents are "New".
        $user->forceFill(['knec_documents_seen_at' => now()])->save();

        return view('knec.index', [
            'documents' => $documents,
            'grades' => KnecLibrary::grades($documents->items()),
            'newSince' => $newSince,
            'myGrades' => TeacherGrades::for($user),
        ]);
    }

    public function show(Request $request, KnecDocument $document): View
    {
        abort_unless(KnecLibrary::canSee($this->user($request), $document), 404);

        return view('knec.show', [
            'document' => $document->load('scheduleEntries'),
            'grades' => $document->grades(),
            'page' => max(1, $request->integer('page', 1)),
            'fileUrl' => route('knec-documents.file', $document),
            'backUrl' => route('knec-documents.index'),
        ]);
    }

    public function file(Request $request, KnecDocument $document): StreamedResponse
    {
        abort_unless(KnecLibrary::canSee($this->user($request), $document), 404);

        return KnecFiles::response($document, $request->boolean('download'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
