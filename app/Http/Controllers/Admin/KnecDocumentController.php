<?php

// app/Http/Controllers/Admin/KnecDocumentController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Knec\SaveKnecDocument;
use App\Enums\Grade;
use App\Enums\GradeBand;
use App\Enums\KnecDocumentType;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\KnecDocument;
use App\Models\KnecExtraction;
use App\Models\User;
use App\Support\Knec\KnecFiles;
use App\Support\Knec\KnecLibrary;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The super admin's KNEC documents: upload, correct, delete, view; and, on a circular, the SBA
 * schedule entries read from it (with "Extract SBA schedule").
 */
class KnecDocumentController extends Controller
{
    private const FIELDS = ['title', 'issuer', 'reference', 'issued_on', 'type', 'grades', 'source_url', 'file'];

    public function index(): View
    {
        $documents = KnecDocument::query()->withCount('scheduleEntries')->orderByDesc('issued_on')->orderByDesc('id')->paginate((int) config('teos.pagination.per_page'));

        return view('admin.knec-documents.index', ['documents' => $documents, 'grades' => KnecLibrary::grades($documents->items())]);
    }

    public function create(): View
    {
        return view('admin.knec-documents.form', $this->formData(null));
    }

    public function store(Request $request, SaveKnecDocument $save): FormSaved
    {
        $document = $save->save($this->user($request), $request->only(self::FIELDS));

        return new FormSaved(__('knec.admin.saved'), route('admin.knec-documents.show', $document));
    }

    public function show(Request $request, KnecDocument $document): View
    {
        return view('admin.knec-documents.show', [
            'document' => $document->load('scheduleEntries'),
            'grades' => $document->grades(),
            'page' => max(1, $request->integer('page', 1)),
            'fileUrl' => route('admin.knec-documents.file', $document),
            'extractions' => KnecExtraction::query()->where('knec_document_id', $document->id)->latest('id')->limit(5)->get(),
        ]);
    }

    public function edit(KnecDocument $document): View
    {
        return view('admin.knec-documents.form', $this->formData($document));
    }

    public function update(Request $request, KnecDocument $document, SaveKnecDocument $save): FormSaved
    {
        $save->save($this->user($request), $request->only(self::FIELDS), $document);

        return new FormSaved(__('knec.admin.saved'), route('admin.knec-documents.show', $document));
    }

    public function destroy(Request $request, KnecDocument $document, SaveKnecDocument $save): FormSaved
    {
        $save->delete($this->user($request), $document);

        return new FormSaved(__('knec.admin.deleted'), route('admin.knec-documents.index'));
    }

    public function file(Request $request, KnecDocument $document): StreamedResponse
    {
        return KnecFiles::response($document, $request->boolean('download'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?KnecDocument $document): array
    {
        return [
            'document' => $document,
            'types' => KnecDocumentType::options(),
            'bands' => GradeBand::cases(),
            'chosen' => $document ? array_map(fn (Grade $grade) => $grade->value, $document->grades()) : [],
        ];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
