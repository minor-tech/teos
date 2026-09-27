<?php

// app/Http/Controllers/RubricController.php

namespace App\Http\Controllers;

use App\Actions\Rubrics\ManageRubrics;
use App\Enums\Level;
use App\Enums\Scoring;
use App\Http\Responses\FormSaved;
use App\Models\Assessment;
use App\Models\Rubric;
use App\Models\User;
use App\Support\Assessment\AssessmentResults;
use App\Support\Forms\FormCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Rubrics: the school's library (starter rubrics, built ones, AI drafts), the builder (criteria x the 4 levels),
 * an AI draft from a task description, and the printable rubric, blank or filled for an assessment.
 */
class RubricController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        ManageRubrics::ensureStarters((int) $user->school_id);

        return view('rubrics.index', [
            'rubrics' => Rubric::query()->withCount('criteria')->orderByRaw("case source when 'starter' then 0 else 1 end")->orderBy('name')->paginate((int) config('teos.pagination.per_page')),
            'user' => $user,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->user($request);

        // "Save a copy": start from another rubric of the school.
        $from = $request->filled('from') ? Rubric::query()->with('criteria')->find($request->integer('from')) : null;

        return view('rubrics.form', [
            'rubric' => null,
            'name' => $from ? __('rubrics.copy_name', ['name' => $from->name]) : '',
            'task' => $from?->task ?? '',
            'criteria' => $from ? self::rows($from) : self::blankRows(3),
            'canChange' => true,
            'user' => $user,
        ] + self::options());
    }

    public function store(Request $request, ManageRubrics $manage): FormSaved
    {
        $rubric = $manage->save($this->user($request), $request->only(['name', 'task', 'criteria']));

        return new FormSaved(__('rubrics.saved', ['name' => $rubric->name]), route('rubrics.index'));
    }

    public function draft(Request $request, ManageRubrics $manage): FormSaved
    {
        $rubric = $manage->draftWithAi($this->user($request), $request->only(['task', 'name']));

        return new FormSaved(__('rubrics.drafting'), route('rubrics.edit', $rubric), 'info');
    }

    public function edit(Request $request, Rubric $rubric): View
    {
        $user = $this->user($request);
        $rubric->load('criteria');
        $rows = self::rows($rubric);

        return view('rubrics.form', [
            'rubric' => $rubric,
            'name' => $rubric->name,
            'task' => $rubric->task ?? '',
            'criteria' => $rows === [] ? self::blankRows(3) : $rows,
            'canChange' => ManageRubrics::canChange($user, $rubric),
            'user' => $user,
        ] + self::options());
    }

    /**
     * Polled while the AI drafts: in_progress until the draft is in.
     */
    public function status(Rubric $rubric): JsonResponse
    {
        return response()->json(['in_progress' => $rubric->status === 'drafting']);
    }

    public function update(Request $request, Rubric $rubric, ManageRubrics $manage): FormSaved
    {
        $manage->save($this->user($request), $request->only(['name', 'task', 'criteria']), $rubric);

        return new FormSaved(__('rubrics.saved', ['name' => $rubric->refresh()->name]), route('rubrics.index'));
    }

    public function destroy(Request $request, Rubric $rubric, ManageRubrics $manage): FormSaved
    {
        $manage->delete($this->user($request), $rubric);

        return new FormSaved(__('rubrics.deleted'), route('rubrics.index'));
    }

    /**
     * The rubric on A4: blank (to assess on paper), or filled with each learner's level per criterion for an
     * assessment scored with it (the assessment's own access rules apply).
     */
    public function print(Request $request, Rubric $rubric): View
    {
        $rubric->load('criteria');
        $assessment = null;
        $results = null;

        if ($request->filled('assessment')) {
            $assessment = Assessment::query()->where('rubric_id', $rubric->id)->where('scoring', Scoring::Criteria->value)->findOrFail($request->integer('assessment'));
            Gate::authorize('update', $assessment);
            $assessment->load(['schoolClass.stream', 'learningArea', 'rubric.criteria']);
            $results = AssessmentResults::for($assessment);
        }

        return view('rubrics.print', [
            'rubric' => $rubric,
            'levels' => Level::cases(),
            'competencies' => FormCatalog::competencies(),
            'assessment' => $assessment,
            'results' => $results,
        ]);
    }

    /**
     * @return list<array<string, string>>
     */
    private static function rows(Rubric $rubric): array
    {
        return $rubric->criteria->map(fn ($criterion) => ['name' => $criterion->name, 'competency' => (string) $criterion->competency] + $criterion->descriptors)->values()->all();
    }

    /**
     * @return list<array<string, string>>
     */
    private static function blankRows(int $count): array
    {
        return array_fill(0, $count, ['name' => '', 'competency' => '', 'EE' => '', 'ME' => '', 'AE' => '', 'BE' => '']);
    }

    /**
     * @return array{levels: list<Level>, competencies: array<string, string>, max: int}
     */
    private static function options(): array
    {
        return ['levels' => Level::cases(), 'competencies' => FormCatalog::competencies(), 'max' => ManageRubrics::MAX_CRITERIA];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
