<?php

// app/Http/Controllers/SbaController.php

namespace App\Http\Controllers;

use App\Actions\Assessment\LinkSbaAssessment;
use App\Actions\Assessment\MarkKnecUpload;
use App\Actions\Knec\LinkLearningAreas;
use App\Enums\Grade;
use App\Enums\SbaStatus;
use App\Http\Responses\FormSaved;
use App\Models\Assessment;
use App\Models\LearningArea;
use App\Models\SbaScheduleEntry;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Assessment\KeyingSheet;
use App\Support\Assessment\SbaTracker;
use App\Support\Knec\UnmatchedNames;
use App\Support\TeacherGrades;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The SBA tracker, following KNEC's circular: a card per schedule entry that applies to a class and learning
 * area the teacher teaches, with its status, countdowns and learners missing a score; the detail of one card
 * (link the SBA assessment, keying sheet, CSV, "uploaded to KNEC"); and the once-only question "which of your
 * learning areas is KNEC's …?" for names TEOS couldn't match.
 */
class SbaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);
        $all = SbaTracker::forUser($user);
        $status = SbaStatus::tryFrom((string) $request->query('status'));
        $grade = $request->filled('grade') ? Grade::tryFrom($request->integer('grade')) : null;

        $cards = array_values(array_filter($all, fn (array $card) => ($status === null || $card['status'] === $status) && ($grade === null || $card['class']->grade === $grade)));

        $allGrades = $request->query('grades') === 'all';
        $history = SbaTracker::history($user, allGrades: $allGrades);

        return view('sba.index', [
            'past' => $request->query('view') === 'past',
            'cards' => $cards,
            'counts' => array_count_values(array_map(fn (array $card) => $card['status']->value, $all)),
            'total' => count($all),
            'status' => $status,
            'grade' => $grade,
            'grades' => collect($all)->map(fn (array $card) => $card['class']->grade)->unique()->sortBy(fn (Grade $item) => $item->value)->values()->all(),
            'unmatched' => count(UnmatchedNames::for($user)),
            'history' => $history->groupBy(fn ($entry) => $entry->opens_on->year),
            'historyCount' => SbaScheduleEntry::query()->whereYear('opens_on', '<', now()->year)->count(),
            'allGrades' => $allGrades,
            'teacherGrades' => TeacherGrades::for($user),
        ]);
    }

    public function show(Request $request, SbaScheduleEntry $entry, SchoolClass $class): View
    {
        [$card, $area] = $this->card($request, $entry, $class);

        return view('sba.show', [
            'card' => $card,
            'areaId' => $area?->id,
            // SBA assessments of this class (and learning area) not yet linked to the entry, to link one.
            'linkable' => Assessment::query()
                ->where('school_class_id', $class->id)
                ->when($area !== null, fn ($query) => $query->where('learning_area_id', $area->id))
                ->where('type', 'sba')
                ->where(fn ($query) => $query->whereNull('sba_schedule_entry_id')->orWhere('sba_schedule_entry_id', '!=', $entry->id))
                ->orderByDesc('assessed_on')
                ->limit(20)
                ->pluck('name', 'id')
                ->all(),
        ]);
    }

    public function keyingSheet(Request $request, SbaScheduleEntry $entry, SchoolClass $class): View
    {
        [$card] = $this->card($request, $entry, $class);

        return view('sba.keying-sheet', [
            'card' => $card,
            'sheet' => KeyingSheet::for($card),
            'school' => $this->user($request)->school,
        ]);
    }

    public function export(Request $request, SbaScheduleEntry $entry, SchoolClass $class): StreamedResponse
    {
        [$card, $area] = $this->card($request, $entry, $class);
        $sheet = KeyingSheet::for($card);
        $name = 'sba-'.str($class->name.' '.($area?->name ?? $entry->tool_type->label()))->slug().'.csv';

        return response()->streamDownload(function () use ($sheet): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // Excel reads the names correctly with this mark.
            fputcsv($out, [__('learners.admission_number'), __('sba.keying.name'), ...$sheet['assessments']->map(fn (Assessment $assessment) => $assessment->name)->all()], escape: '');

            foreach ($sheet['learners'] as $learner) {
                fputcsv($out, [
                    $learner->admission_number,
                    $learner->full_name,
                    ...$sheet['assessments']->map(fn (Assessment $assessment) => KeyingSheet::text($sheet['cells'][$learner->id][$assessment->id], $sheet['numbered']))->all(),
                ], escape: '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function markUploaded(Request $request, SbaScheduleEntry $entry, SchoolClass $class, MarkKnecUpload $mark): FormSaved
    {
        [, $area] = $this->card($request, $entry, $class);
        $mark->mark($this->user($request), $entry, $class, $area, $request->only('uploaded_on'));

        return new FormSaved(__('sba.upload.saved'), $this->showUrl($entry, $class, $area));
    }

    public function unmarkUploaded(Request $request, SbaScheduleEntry $entry, SchoolClass $class, MarkKnecUpload $mark): FormSaved
    {
        [, $area] = $this->card($request, $entry, $class);
        $mark->unmark($this->user($request), $entry, $class, $area);

        return new FormSaved(__('sba.upload.removed'), $this->showUrl($entry, $class, $area));
    }

    public function link(Request $request, SbaScheduleEntry $entry, SchoolClass $class, LinkSbaAssessment $link): FormSaved
    {
        [, $area] = $this->card($request, $entry, $class);
        $assessment = Assessment::query()->find($request->integer('assessment_id'));
        abort_if($assessment === null, 404);

        $link->link($this->user($request), $entry, $class, $area, $assessment, ! $request->boolean('unlink'));

        return new FormSaved(__($request->boolean('unlink') ? 'sba.linking.removed' : 'sba.linking.saved'), $this->showUrl($entry, $class, $area));
    }

    public function links(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        return view('sba.links', ['unmatched' => UnmatchedNames::for($this->user($request))]);
    }

    public function saveLinks(Request $request, LinkLearningAreas $link): FormSaved
    {
        Gate::authorize('viewAny', Assessment::class);
        $saved = $link->handle($this->user($request), (array) $request->input('links', []));

        return new FormSaved(trans_choice('sba.links.saved', $saved, ['count' => $saved]), route('sba.index'));
    }

    /**
     * The card for this entry, class and learning area (?area=, or area in the form; none for an integrated
     * entry), after checking the user may work on it. Another school's class or area answers 404; one they
     * don't teach 403; an entry that doesn't apply 404.
     *
     * @return array{0: array<string, mixed>, 1: LearningArea|null}
     */
    private function card(Request $request, SbaScheduleEntry $entry, SchoolClass $class): array
    {
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);
        $area = $request->filled('area') ? LearningArea::query()->find($request->integer('area')) : null;
        abort_if($request->filled('area') && ($area === null || $area->school_id !== $user->school_id), 404);
        abort_unless(SbaTracker::canWork($user, $class, $area), 403);

        $card = SbaTracker::card($entry->loadMissing('document'), $class->load('stream'), $area);
        abort_if($card === null, 404);

        return [$card, $area];
    }

    private function showUrl(SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area): string
    {
        return route('sba.show', array_filter(['entry' => $entry->id, 'class' => $class->id, 'area' => $area?->id]));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
