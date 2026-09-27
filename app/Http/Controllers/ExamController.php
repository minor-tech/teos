<?php

// app/Http/Controllers/ExamController.php

namespace App\Http\Controllers;

use App\Actions\Exams\ManageExamAnalyses;
use App\Http\Responses\FormSaved;
use App\Models\ExamAnalysis;
use App\Models\ExamQuestionMark;
use App\Models\Learner;
use App\Models\Strand;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Support\Assessment\AssessmentSubjects;
use App\Support\Exams\ExamMetrics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The performance tracker: the teacher's exams, starting one (the paper to read, or type the questions), the
 * questions review, marks per question, and the report (metrics worked out by TEOS, charts with a table
 * alternative, learners below the threshold, AI insights with codes mapped back to names), printable.
 */
class ExamController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        $pairs = AssessmentSubjects::for($user);

        $exams = ExamAnalysis::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where(function (Builder $query) use ($pairs): void {
                $query->whereRaw('1 = 0');
                foreach ($pairs as $pair) {
                    $query->orWhere(fn (Builder $one) => $one->where('school_class_id', $pair->school_class_id)->where('learning_area_id', $pair->learning_area_id));
                }
            })
            ->with(['schoolClass.stream', 'learningArea'])
            ->latest('assessed_on')
            ->latest('id')
            ->paginate((int) config('teos.pagination.per_page'));

        return view('exams.index', ['exams' => $exams, 'hasSubjects' => $pairs->isNotEmpty()]);
    }

    public function create(Request $request): View
    {
        return view('exams.create', [
            'subjects' => AssessmentSubjects::options($this->user($request)),
            'subject' => (string) $request->query('subject', ''),
            'pdfReadable' => AiProvider::current()->driver === 'anthropic',
            'maxFiles' => (int) config('teos.exams.max_files'),
        ]);
    }

    public function store(Request $request, ManageExamAnalyses $manage): FormSaved
    {
        $input = $request->only(['subject', 'name', 'assessed_on']);
        $input['paper'] = $request->file('paper', []);
        $input['scheme'] = $request->file('scheme', []);
        $analysis = $manage->start($this->user($request), $input);

        return new FormSaved(
            $analysis->status === ExamAnalysis::EXTRACTING ? __('exams.reading') : __('exams.type_questions'),
            route('exams.show', $analysis),
            $analysis->status === ExamAnalysis::EXTRACTING ? 'info' : 'success',
        );
    }

    /**
     * Reading the paper (waits and reloads), the questions review, or the report.
     */
    public function show(Request $request, int $exam): View
    {
        $analysis = $this->analysis($request, $exam);
        $analysis->load(['schoolClass.stream', 'learningArea', 'questions.strand', 'questions.subStrand', 'assessment']);

        if ($analysis->status !== ExamAnalysis::READY) {
            $rows = $analysis->status === ExamAnalysis::REVIEW
                ? ($analysis->questions->isNotEmpty()
                    ? $analysis->questions->map(fn ($question) => ['number' => $question->number, 'marks' => $question->marks, 'text' => $question->text, 'sub_strand_id' => $question->sub_strand_id])->all()
                    : (array) ($analysis->extracted['questions'] ?? []))
                : [];

            return view('exams.review', ['analysis' => $analysis, 'rows' => $rows, 'strands' => $this->strands($analysis)]);
        }

        $metrics = ExamMetrics::for($analysis);

        return view('exams.show', [
            'analysis' => $analysis,
            'metrics' => $metrics,
            'names' => $this->names($metrics),
            'charts' => $this->charts($metrics),
        ]);
    }

    /**
     * The questions again (to correct them) once the report exists.
     */
    public function questions(Request $request, int $exam): View
    {
        $analysis = $this->analysis($request, $exam)->load(['schoolClass.stream', 'learningArea', 'questions']);

        return view('exams.review', [
            'analysis' => $analysis,
            'rows' => $analysis->questions->map(fn ($question) => ['number' => $question->number, 'marks' => $question->marks, 'text' => $question->text, 'sub_strand_id' => $question->sub_strand_id])->all(),
            'strands' => $this->strands($analysis),
        ]);
    }

    public function status(Request $request, int $exam): JsonResponse
    {
        $analysis = $this->analysis($request, $exam);

        return response()->json(['in_progress' => $analysis->status === ExamAnalysis::EXTRACTING || $analysis->insights_status === 'drafting']);
    }

    public function saveQuestions(Request $request, int $exam, ManageExamAnalyses $manage): FormSaved
    {
        $analysis = $manage->saveQuestions($this->user($request), $this->analysis($request, $exam), array_values((array) $request->input('questions', [])));

        return new FormSaved(__('exams.questions_saved'), route('exams.marks', $analysis));
    }

    public function marks(Request $request, int $exam): View
    {
        $analysis = $this->analysis($request, $exam)->load(['schoolClass.stream', 'learningArea', 'questions', 'assessment']);
        abort_unless($analysis->status === ExamAnalysis::READY, 404);
        $metrics = ExamMetrics::for($analysis);

        return view('exams.marks', [
            'analysis' => $analysis,
            'codes' => $metrics['codes'],
            'rows' => $metrics['rows'],
            'names' => $this->names($metrics),
            'values' => ExamQuestionMark::query()->whereIn('exam_question_id', $analysis->questions->modelKeys())->get()->groupBy('learner_id')
                ->map(fn ($marks) => $marks->pluck('mark', 'exam_question_id')->all())->all(),
        ]);
    }

    public function saveMarks(Request $request, int $exam, ManageExamAnalyses $manage): FormSaved
    {
        $analysis = $this->analysis($request, $exam);
        $count = $manage->saveMarks($this->user($request), $analysis, (array) $request->input('marks', []));

        return new FormSaved(trans_choice('assessments.marks_saved', $count, ['count' => $count]), route('exams.show', $analysis));
    }

    public function threshold(Request $request, int $exam, ManageExamAnalyses $manage): FormSaved
    {
        $analysis = $this->analysis($request, $exam);
        $manage->setThreshold($this->user($request), $analysis, $request->input('threshold'));

        return new FormSaved(__('exams.threshold_saved'), route('exams.show', $analysis).'#below-title');
    }

    public function insights(Request $request, int $exam, ManageExamAnalyses $manage): FormSaved
    {
        $analysis = $this->analysis($request, $exam);
        $manage->draftInsights($this->user($request), $analysis);

        return new FormSaved(__('exams.insights_drafting'), route('exams.show', $analysis).'#insights-title', 'info');
    }

    public function destroy(Request $request, int $exam, ManageExamAnalyses $manage): FormSaved
    {
        $manage->delete($this->user($request), $this->analysis($request, $exam));

        return new FormSaved(__('exams.deleted'), route('exams.index'));
    }

    public function print(Request $request, int $exam): View
    {
        $analysis = $this->analysis($request, $exam)->load(['schoolClass.stream', 'learningArea', 'questions.strand', 'assessment']);
        abort_unless($analysis->status === ExamAnalysis::READY, 404);
        $metrics = ExamMetrics::for($analysis);

        return view('exams.print', ['analysis' => $analysis, 'metrics' => $metrics, 'names' => $this->names($metrics)]);
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, string> learner code => full name (shown on screen only)
     */
    private function names(array $metrics): array
    {
        $learners = Learner::acrossSchools()->whereKey(array_values($metrics['codes']))->get()->keyBy('id');

        return array_map(fn (int $id) => (string) $learners->get($id)?->full_name, $metrics['codes']);
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, array<string, mixed>>
     */
    private function charts(array $metrics): array
    {
        return [
            'questions' => [
                'type' => 'bars', 'unit' => '%', 'max' => 100,
                'labels' => array_map(fn (array $question) => 'Q'.$question['number'], $metrics['questions']),
                'series' => [['label' => __('exams.facility'), 'data' => array_map(fn (array $question) => $question['facility'] ?? 0, $metrics['questions']), 'tone' => 'primary']],
            ],
            'strands' => [
                'type' => 'bars', 'unit' => '%', 'max' => 100,
                'labels' => array_map(fn (array $strand) => $strand['name'], $metrics['strands']),
                'series' => [['label' => __('exams.strand_score'), 'data' => array_map(fn (array $strand) => $strand['facility'] ?? 0, $metrics['strands']), 'tone' => 'secondary']],
            ],
        ];
    }

    /**
     * @return Collection<int, Strand>
     */
    private function strands(ExamAnalysis $analysis): Collection
    {
        return Strand::query()->withoutGlobalScopes()->where('learning_area_id', $analysis->learning_area_id)->with('subStrands')->orderBy('sort_order')->get()->toBase();
    }

    private function analysis(Request $request, int $id): ExamAnalysis
    {
        $analysis = ExamAnalysis::acrossSchools()->findOrFail($id);
        $user = $this->user($request);
        abort_if($analysis->school_id !== $user->school_id, 404);
        abort_unless(ManageExamAnalyses::allowed($user, $analysis), 403);

        return $analysis;
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
