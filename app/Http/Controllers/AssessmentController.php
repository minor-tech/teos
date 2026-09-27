<?php

// app/Http/Controllers/AssessmentController.php

namespace App\Http\Controllers;

use App\Actions\Assessment\ManageAssessments;
use App\Actions\Assessment\SaveAssessmentSettings;
use App\Actions\Assessment\SaveResults;
use App\Actions\Scans\UploadMarkList;
use App\Enums\AssessmentType;
use App\Enums\Level;
use App\Enums\Scoring;
use App\Http\Responses\FormSaved;
use App\Models\Assessment;
use App\Models\SbaScheduleEntry;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Support\Assessment\AssessmentResults;
use App\Support\Assessment\AssessmentSubjects;
use App\Support\Assessment\LevelMapping;
use App\Support\Rubrics\RubricOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Assessments: the list, creating one in seconds, entering results (marks grid or rubric grid, one
 * sub-strand at a time), the worked-out results, and the school's levels and positions settings.
 */
class AssessmentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);
        $subjects = AssessmentSubjects::for($user);
        $subject = (string) $request->query('subject', '');

        $assessments = Assessment::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where(function (Builder $query) use ($subjects): void {
                $query->whereRaw('1 = 0');
                foreach ($subjects as $pair) {
                    $query->orWhere(fn (Builder $one) => $one->where('school_class_id', $pair->school_class_id)->where('learning_area_id', $pair->learning_area_id));
                }
            })
            ->when(preg_match('/^(\d+)-(\d+)$/', $subject, $match) === 1, fn (Builder $query) => $query->where('school_class_id', (int) $match[1])->where('learning_area_id', (int) $match[2]))
            ->with(['schoolClass.stream', 'learningArea'])
            ->withCount(['marks as entered_marks' => fn (Builder $query) => $query->where(fn (Builder $entered) => $entered->whereNotNull('mark')->orWhere('absent', true))])
            ->latest('assessed_on')
            ->latest('id')
            ->paginate((int) config('teos.pagination.per_page'))
            ->withQueryString();

        return view('assessments.index', [
            'assessments' => $assessments,
            'subjects' => AssessmentSubjects::options($user),
            'subject' => $subject,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);
        $subjects = AssessmentSubjects::options($user);
        $subject = (string) $request->query('subject', '');
        $strands = collect();

        // Made from an SBA tracker card: the KNEC schedule entry it is for (an integrated one: any learning area of the class).
        $entry = $request->filled('entry') ? SbaScheduleEntry::query()->find($request->integer('entry')) : null;
        if ($entry !== null && $entry->isWholeClass() && $request->filled('class')) {
            $subjects = array_filter($subjects, fn (string $key) => str_starts_with($key, $request->integer('class').'-'), ARRAY_FILTER_USE_KEY);
        }

        if (isset($subjects[$subject])) {
            $strands = Strand::query()
                ->where('learning_area_id', (int) explode('-', $subject)[1])
                ->with('subStrands')
                ->orderBy('sort_order')
                ->get();
        }

        return view('assessments.create', [
            'subjects' => $subjects,
            'subject' => isset($subjects[$subject]) ? $subject : null,
            'strands' => $strands,
            'types' => AssessmentType::options(),
            'entry' => $entry,
            'rubrics' => RubricOptions::ready($user),
        ]);
    }

    public function store(Request $request, ManageAssessments $manage): FormSaved
    {
        $assessment = $manage->save($this->user($request), $request->only(['subject', 'name', 'type', 'assessed_on', 'scoring', 'out_of', 'sub_strand_ids', 'rubric_id', 'sba_schedule_entry_id']));

        return new FormSaved(__('assessments.created', ['name' => $assessment->name]), route('assessments.show', $assessment));
    }

    /**
     * The entry grid: every learner with a mark box, or EE/ME/AE/BE for one part at a time (a sub-strand, or a
     * criterion of the library rubric the assessment is scored with).
     */
    public function show(Request $request, Assessment $assessment): View
    {
        Gate::authorize('update', $assessment);

        $assessment->load(['schoolClass.stream', 'learningArea', 'subStrands.strand', 'rubric.criteria']);
        $class = SchoolClass::acrossSchools()->findOrFail($assessment->school_class_id);
        $learners = AssessmentResults::learners($assessment, $class);
        $parts = AssessmentResults::parts($assessment);
        $part = null;
        $values = [];
        $grid = [];

        if ($assessment->scoring === Scoring::Marks) {
            $values = $assessment->marks()->get()->keyBy('learner_id');
        } else {
            $part = $parts->firstWhere('id', $request->integer('sub')) ?? $parts->first();
            $grid = AssessmentResults::partLevels($assessment);
            foreach ($grid as $learnerId => $levels) {
                if ($part !== null && isset($levels[$part['id']])) {
                    $values[$learnerId] = $levels[$part['id']];
                }
            }
        }

        $done = [];
        foreach ($grid as $levels) {
            foreach (array_keys($levels) as $partId) {
                $done[$partId] = ($done[$partId] ?? 0) + 1;
            }
        }

        return view('assessments.show', [
            'assessment' => $assessment,
            'learners' => $learners,
            'values' => $values,
            'parts' => $parts,
            'part' => $part,
            'levels' => Level::cases(),
            'done' => $done,
            // Every level entered so far, for the whole-class grid on larger screens: learner id => part id => level.
            'grid' => $grid,
        ]);
    }

    public function saveMarks(Request $request, Assessment $assessment, SaveResults $save): FormSaved
    {
        $count = $save->marks($this->user($request), $assessment, (array) $request->input('marks', []), (array) $request->input('absent', []));

        return new FormSaved(trans_choice('assessments.marks_saved', $count, ['count' => $count]), route('assessments.results', $assessment));
    }

    public function saveLevels(Request $request, Assessment $assessment, SaveResults $save): FormSaved
    {
        $subStrandId = $request->integer('sub_strand_id');
        $count = $save->levels($this->user($request), $assessment, $subStrandId, (array) $request->input('levels', []));

        // On to the next sub-strand, or the results after the last one.
        $ids = $assessment->subStrands()->pluck('sub_strands.id')->all();
        $next = $ids[array_search($subStrandId, $ids, true) + 1] ?? null;

        return new FormSaved(
            trans_choice('assessments.levels_saved', $count, ['count' => $count]),
            $next ? route('assessments.show', [$assessment, 'sub' => $next]) : route('assessments.results', $assessment),
        );
    }

    public function saveCriterion(Request $request, Assessment $assessment, SaveResults $save): FormSaved
    {
        $criterionId = $request->integer('criterion_id');
        $count = $save->criterion($this->user($request), $assessment, $criterionId, (array) $request->input('levels', []));

        // On to the next criterion, or the results after the last one.
        $ids = $assessment->rubric?->criteria()->pluck('id')->all() ?? [];
        $position = array_search($criterionId, $ids, true);
        $next = $position === false ? null : ($ids[$position + 1] ?? null);

        return new FormSaved(
            trans_choice('assessments.levels_saved', $count, ['count' => $count]),
            $next ? route('assessments.show', [$assessment, 'sub' => $next]) : route('assessments.results', $assessment),
        );
    }

    public function results(Request $request, Assessment $assessment): View
    {
        Gate::authorize('update', $assessment);

        return view('assessments.results', [
            'assessment' => $assessment->load(['schoolClass.stream', 'learningArea', 'subStrands', 'rubric.criteria']),
            'results' => AssessmentResults::for($assessment),
        ]);
    }

    public function edit(Request $request, Assessment $assessment): View
    {
        Gate::authorize('update', $assessment);

        $assessment->load(['schoolClass.stream', 'learningArea', 'subStrands', 'rubric']);

        return view('assessments.edit', [
            'assessment' => $assessment,
            'types' => AssessmentType::options(),
            'strands' => Strand::query()->where('learning_area_id', $assessment->learning_area_id)->with('subStrands')->orderBy('sort_order')->get(),
            'hasResults' => $assessment->marks()->exists() || $assessment->levels()->exists() || $assessment->criterionLevels()->exists(),
            'rubrics' => RubricOptions::ready($this->user($request)),
        ]);
    }

    public function update(Request $request, Assessment $assessment, ManageAssessments $manage): FormSaved
    {
        $manage->save($this->user($request), $request->only(['name', 'type', 'assessed_on', 'out_of', 'sub_strand_ids', 'rubric_id']), $assessment);

        return new FormSaved(__('assessments.saved'), route('assessments.show', $assessment));
    }

    public function destroy(Request $request, Assessment $assessment, ManageAssessments $manage): FormSaved
    {
        $manage->delete($this->user($request), $assessment);

        return new FormSaved(__('assessments.deleted'), route('assessments.index'));
    }

    /**
     * Fill the marks from paper: photograph a mark sheet or script covers, or upload a mark list.
     */
    public function fill(Request $request, Assessment $assessment): View
    {
        Gate::authorize('update', $assessment);

        return view('assessments.fill', [
            'assessment' => $assessment->load(['schoolClass.stream', 'learningArea']),
            'pdfReadable' => AiProvider::current()->driver === 'anthropic',
        ]);
    }

    public function upload(Request $request, Assessment $assessment, UploadMarkList $upload): FormSaved
    {
        $scan = $upload->handle($this->user($request), ['assessment_id' => $assessment->id, 'file' => $request->file('file')]);

        return new FormSaved(__('assessments.upload.read'), route('scans.show', $scan), 'info');
    }

    public function settings(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        $user = $this->user($request);

        return view('assessments.settings', [
            'mapping' => LevelMapping::for($user->school),
            'canEdit' => SaveAssessmentSettings::allowed($user),
        ]);
    }

    public function updateSettings(Request $request, SaveAssessmentSettings $save): FormSaved
    {
        $save->handle($this->user($request), $request->only(['levels', 'show_positions']));

        return new FormSaved(__('assessments.settings.saved'), route('assessments.settings'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
