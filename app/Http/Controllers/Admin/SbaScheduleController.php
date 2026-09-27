<?php

// app/Http/Controllers/Admin/SbaScheduleController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Knec\ManageScheduleEntries;
use App\Enums\GradeBand;
use App\Enums\KnecDocumentType;
use App\Enums\SbaToolType;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\KnecDocument;
use App\Models\SbaScheduleEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The super admin's list of KNEC SBA schedule entries (newest last-upload date first), and the form to
 * add one by hand from a circular or correct one.
 */
class SbaScheduleController extends Controller
{
    private const FIELDS = ['knec_document_id', 'section', 'page', 'level_label', 'grades', 'tool_type', 'learning_areas', 'learner_variants', 'opens_on', 'upload_by', 'notes'];

    public function index(): View
    {
        return view('admin.sba-schedule.index', [
            'entries' => SbaScheduleEntry::query()->with('document:id,title,reference')->orderByDesc('upload_by')->orderBy('section')->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.sba-schedule.form', $this->formData(null, $request->integer('document') ?: null));
    }

    public function store(Request $request, ManageScheduleEntries $manage): FormSaved
    {
        $manage->save($this->user($request), $request->only(self::FIELDS));

        return new FormSaved(__('knec.schedule.saved'), route('admin.sba-schedule.index'));
    }

    public function edit(SbaScheduleEntry $entry): View
    {
        return view('admin.sba-schedule.form', $this->formData($entry, $entry->knec_document_id));
    }

    public function update(Request $request, SbaScheduleEntry $entry, ManageScheduleEntries $manage): FormSaved
    {
        $manage->save($this->user($request), $request->only(self::FIELDS), $entry);

        return new FormSaved(__('knec.schedule.saved'), route('admin.sba-schedule.index'));
    }

    public function destroy(Request $request, SbaScheduleEntry $entry, ManageScheduleEntries $manage): FormSaved
    {
        $manage->delete($this->user($request), $entry);

        return new FormSaved(__('knec.schedule.deleted'), route('admin.sba-schedule.index'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?SbaScheduleEntry $entry, ?int $documentId): array
    {
        return [
            'entry' => $entry,
            'documentId' => $documentId,
            'documents' => KnecDocument::query()->where('type', KnecDocumentType::Circular->value)->orderByDesc('issued_on')->limit(50)->get(['id', 'title', 'reference'])
                ->mapWithKeys(fn (KnecDocument $document) => [$document->id => $document->reference ?? $document->title])->all(),
            'bands' => GradeBand::cases(),
            'tools' => SbaToolType::options(),
        ];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
