<?php

// app/Http/Controllers/LessonNoteController.php

namespace App\Http\Controllers;

use App\Actions\LessonNotes\ManageLessonNotes;
use App\Http\Responses\FormSaved;
use App\Models\LearningArea;
use App\Models\LessonNote;
use App\Models\Strand;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Support\Assessment\AssessmentSubjects;
use App\Support\LessonNotes\LessonNotePreferences;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lesson notes: the library (the teacher's own, and notes colleagues shared), searchable by topic and filtered by
 * learning area and strand; generating notes; one note to read, edit, share, print or generate again.
 */
class LessonNoteController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        $scope = $request->query('scope') === 'shared' ? 'shared' : 'mine';
        $search = trim((string) $request->query('q', ''));
        $areaId = $request->integer('area') ?: null;
        $strandId = $request->integer('strand') ?: null;

        $notes = LessonNote::acrossSchools()
            ->where('school_id', $user->school_id)
            ->when($scope === 'mine', fn (Builder $query) => $query->where('owner_id', $user->id))
            ->when($scope === 'shared', fn (Builder $query) => $query->where('shared', true)->where('status', LessonNote::READY)->where('owner_id', '!=', $user->id))
            ->when($search !== '', fn (Builder $query) => $query->where('topic', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($areaId !== null, fn (Builder $query) => $query->where('learning_area_id', $areaId))
            ->when($strandId !== null, fn (Builder $query) => $query->where('strand_id', $strandId))
            ->with(['learningArea', 'strand', 'subStrand', 'owner'])
            ->latest('updated_at')
            ->paginate((int) config('teos.pagination.per_page'))
            ->withQueryString();

        $areaIds = LessonNote::acrossSchools()->where('school_id', $user->school_id)
            ->where(fn (Builder $query) => $query->where('owner_id', $user->id)->orWhere('shared', true))
            ->whereNotNull('learning_area_id')->distinct()->limit(100)->pluck('learning_area_id');

        return view('lesson-notes.index', [
            'notes' => $notes,
            'scope' => $scope,
            'search' => $search,
            'areaId' => $areaId,
            'strandId' => $strandId,
            'areas' => LearningArea::acrossSchools()->whereKey($areaIds)->orderBy('name')->get()->mapWithKeys(fn (LearningArea $area) => [$area->id => $area->name.' ('.$area->grade->label().')'])->all(),
            'strands' => $areaId ? Strand::query()->withoutGlobalScopes()->where('learning_area_id', $areaId)->orderBy('sort_order')->get()->mapWithKeys(fn (Strand $strand) => [$strand->id => $strand->number.' '.$strand->name])->all() : [],
            'user' => $user,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->user($request);
        $subjects = AssessmentSubjects::options($user);
        $subject = (string) $request->query('subject', '');
        $strands = collect();

        if (isset($subjects[$subject])) {
            $strands = Strand::query()->withoutGlobalScopes()->where('learning_area_id', (int) explode('-', $subject)[1])->with('subStrands')->orderBy('sort_order')->get();
        }

        return view('lesson-notes.create', [
            'subjects' => $subjects,
            'subject' => isset($subjects[$subject]) ? $subject : null,
            'strands' => $strands,
            'preferences' => LessonNotePreferences::for($user),
            'pdfReadable' => AiProvider::current()->driver === 'anthropic',
            'maxFiles' => (int) config('teos.lesson_notes.max_files'),
        ]);
    }

    public function store(Request $request, ManageLessonNotes $manage): FormSaved
    {
        $input = $request->only(['subject', 'sub_strand_id', 'topic', 'preferences']);
        $input['material'] = $request->file('material', []);
        $note = $manage->generate($this->user($request), $input);

        return new FormSaved(__('lesson_notes.generating'), route('lesson-notes.show', $note), 'info');
    }

    public function show(Request $request, int $note): View
    {
        $note = $this->note($note);
        $user = $this->user($request);
        abort_unless($note->visibleTo($user), 404);

        return view('lesson-notes.show', [
            'note' => $note->load(['learningArea', 'strand', 'subStrand', 'schoolClass.stream', 'owner']),
            'isOwner' => $note->owner_id === $user->id,
            'preferences' => LessonNotePreferences::clean($note->preferences),
        ]);
    }

    /**
     * Polled while the notes are written: in_progress until they're in.
     */
    public function status(Request $request, int $note): JsonResponse
    {
        $note = $this->note($note);
        abort_unless($note->visibleTo($this->user($request)), 404);

        return response()->json(['in_progress' => $note->status === LessonNote::GENERATING]);
    }

    public function update(Request $request, int $note, ManageLessonNotes $manage): FormSaved
    {
        $note = $this->note($note);
        $manage->save($this->user($request), $note, $request->only(['topic', 'content', 'shared']));

        return new FormSaved(__('lesson_notes.saved'), route('lesson-notes.show', $note));
    }

    public function again(Request $request, int $note, ManageLessonNotes $manage): FormSaved
    {
        $note = $this->note($note);
        $new = $manage->again($this->user($request), $note, $request->only(['preferences']));

        return new FormSaved(__('lesson_notes.generating'), route('lesson-notes.show', $new), 'info');
    }

    public function destroy(Request $request, int $note, ManageLessonNotes $manage): FormSaved
    {
        $note = $this->note($note);
        $manage->delete($this->user($request), $note);

        return new FormSaved(__('lesson_notes.deleted'), route('lesson-notes.index'));
    }

    public function print(Request $request, int $note): View
    {
        $note = $this->note($note);
        abort_unless($note->visibleTo($this->user($request)) && $note->status === LessonNote::READY, 404);

        return view('lesson-notes.print', ['note' => $note->load(['learningArea', 'strand', 'subStrand', 'owner'])]);
    }

    /**
     * Notes are found across the school's owners (a colleague's shared note); visibleTo decides who sees one.
     */
    private function note(int $id): LessonNote
    {
        return LessonNote::acrossSchools()->findOrFail($id);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
