<?php

// app/Actions/Exams/ManageExamAnalyses.php

namespace App\Actions\Exams;

use App\Actions\Assessment\ManageAssessments;
use App\Actions\Assessment\SaveResults;
use App\Enums\AssessmentType;
use App\Enums\Scoring;
use App\Jobs\DraftExamInsights;
use App\Jobs\ReadExamPaper;
use App\Models\Assessment;
use App\Models\ExamAnalysis;
use App\Models\ExamQuestion;
use App\Models\ExamQuestionMark;
use App\Models\SchoolClass;
use App\Models\SubStrand;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiSpend;
use App\Support\Assessment\AssessmentResults;
use App\Support\Assessment\AssessmentSubjects;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Scans\ScanImages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The performance tracker's steps: start an exam (class and learning area the teacher records results for, name,
 * date, the paper and marking scheme to read, or nothing and type the questions); confirm the questions (the exam's
 * assessment is made or updated with the total marks, and the paper photos are deleted); enter marks per question
 * (each learner's total goes to the assessment); set the "below" threshold; ask AI for insights; delete.
 */
class ManageExamAnalyses
{
    public function __construct(private ManageAssessments $assessments, private SaveResults $results) {}

    /**
     * @param  array<string, mixed>  $input  subject, name, assessed_on, paper[] and scheme[] (files)
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function start(User $actor, array $input): ExamAnalysis
    {
        $maxKb = (int) config('teos.exams.max_file_kb');
        $data = Validator::make($input, [
            'subject' => ['required', 'string', 'regex:/^\d+-\d+$/'],
            'name' => ['required', 'string', 'max:100'],
            'assessed_on' => ['required', 'date_format:Y-m-d'],
            'paper' => ['nullable', 'array', 'max:'.(int) config('teos.exams.max_files')],
            'paper.*' => ['file', 'max:'.$maxKb, 'mimes:jpg,jpeg,png,webp,pdf'],
            'scheme' => ['nullable', 'array', 'max:'.(int) config('teos.exams.max_files')],
            'scheme.*' => ['file', 'max:'.$maxKb, 'mimes:jpg,jpeg,png,webp,pdf'],
        ], ['subject.required' => __('assessments.choose_subject')])->validate();

        if (! array_key_exists($data['subject'], AssessmentSubjects::options($actor))) {
            throw ValidationException::withMessages(['subject' => __('assessments.choose_subject')]);
        }
        [$classId, $areaId] = array_map('intval', explode('-', $data['subject']));
        $class = SchoolClass::acrossSchools()->findOrFail($classId);

        $paper = self::files($data['paper'] ?? []);
        $scheme = self::files($data['scheme'] ?? []);
        $all = [...$paper, ...$scheme];
        if (collect($all)->contains(fn (UploadedFile $file) => self::isPdf($file)) && AiProvider::current()->driver !== 'anthropic') {
            throw ValidationException::withMessages(['paper' => __('exams.pdf_not_supported')]);
        }
        if ($paper === [] && $scheme !== []) {
            throw ValidationException::withMessages(['paper' => __('exams.paper_needed')]);
        }
        if ($paper !== [] && (! AiSpend::configured() || ! AiSpend::withinBudget())) {
            throw ValidationException::withMessages(['paper' => __(AiSpend::configured() ? 'scans.errors.over_budget' : 'scans.errors.not_configured')]);
        }

        $analysis = app(CurrentSchool::class)->runFor($class->school_id, function () use ($actor, $class, $areaId, $data, $paper, $scheme): ExamAnalysis {
            $folder = 'exams/'.$class->school_id;
            $analysis = (new ExamAnalysis)->forceFill([
                'school_id' => $class->school_id,
                'owner_id' => $class->owner_id,
                'school_class_id' => $class->id,
                'learning_area_id' => $areaId,
                'name' => trim($data['name']),
                'assessed_on' => $data['assessed_on'],
                'status' => $paper === [] ? ExamAnalysis::REVIEW : ExamAnalysis::EXTRACTING,
                'paper_paths' => $paper === [] ? null : array_map(fn (UploadedFile $file) => self::store($file, $folder), $paper),
                'scheme_paths' => $scheme === [] ? null : array_map(fn (UploadedFile $file) => self::store($file, $folder), $scheme),
                'extracted' => $paper === [] ? ['questions' => []] : null,
                'threshold_percent' => (int) config('teos.exams.default_threshold'),
                'created_by' => $actor->id,
            ]);
            $analysis->save();

            return $analysis;
        });

        Audit::record('exam.started', $actor, $analysis);
        if ($paper !== []) {
            ReadExamPaper::dispatch($analysis->id);
        }

        return $analysis->refresh();
    }

    /**
     * Confirms the questions: number, marks, what it asks, sub-strand. Questions with marks entered keep their row
     * (updated in order). The exam's assessment (type exam, marks out of the total) is made or updated.
     *
     * @param  list<array<string, mixed>>  $rows
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function saveQuestions(User $actor, ExamAnalysis $analysis, array $rows): ExamAnalysis
    {
        self::authorize($actor, $analysis);

        if ($analysis->status === ExamAnalysis::EXTRACTING) {
            throw ValidationException::withMessages(['questions' => __('exams.still_reading')]);
        }

        $valid = Validator::make(['questions' => $rows], [
            'questions' => ['required', 'array', 'max:'.(int) config('teos.exams.max_questions')],
            'questions.*.number' => ['nullable', 'string', 'max:20'],
            'questions.*.marks' => ['nullable', 'numeric', 'min:0.5', 'max:1000'],
            'questions.*.text' => ['nullable', 'string', 'max:300'],
            'questions.*.sub_strand_id' => ['nullable', 'integer'],
        ])->validate()['questions'];

        $subStrands = SubStrand::query()
            ->whereHas('strand', fn ($query) => $query->withoutGlobalScopes()->where('learning_area_id', $analysis->learning_area_id))
            ->pluck('strand_id', 'id');

        $clean = [];
        foreach ($valid as $index => $row) {
            $number = trim((string) ($row['number'] ?? ''));
            if ($number === '') {
                continue;
            }
            if (($row['marks'] ?? null) === null || $row['marks'] === '') {
                throw ValidationException::withMessages(["questions.{$index}.marks" => __('exams.marks_needed')]);
            }
            if (round((float) $row['marks'] * 2) !== (float) $row['marks'] * 2) {
                throw ValidationException::withMessages(["questions.{$index}.marks" => __('exams.marks_halves')]);
            }
            $subStrandId = (int) ($row['sub_strand_id'] ?? 0) ?: null;
            if ($subStrandId !== null && ! isset($subStrands[$subStrandId])) {
                throw ValidationException::withMessages(["questions.{$index}.sub_strand_id" => __('lesson_notes.choose_sub_strand')]);
            }
            $clean[] = ['number' => $number, 'marks' => (float) $row['marks'], 'text' => trim((string) ($row['text'] ?? '')) ?: null, 'sub_strand_id' => $subStrandId, 'strand_id' => $subStrandId ? (int) $subStrands[$subStrandId] : null];
        }
        if ($clean === []) {
            throw ValidationException::withMessages(['questions' => __('exams.questions_needed')]);
        }

        $total = array_sum(array_column($clean, 'marks'));

        DB::transaction(function () use ($actor, $analysis, $clean, $total): void {
            $current = ExamQuestion::query()->where('exam_analysis_id', $analysis->id)->orderBy('sort_order')->orderBy('id')->get()->values();
            foreach ($clean as $index => $row) {
                ($current[$index] ?? new ExamQuestion)->forceFill(['exam_analysis_id' => $analysis->id, 'sort_order' => $index + 1, ...$row])->save();
            }
            foreach ($current->slice(count($clean)) as $extra) {
                $extra->delete();
            }

            $input = ['name' => $analysis->name, 'type' => AssessmentType::Exam->value, 'assessed_on' => $analysis->assessed_on->toDateString(), 'out_of' => (int) ceil($total)];
            $assessment = $analysis->assessment_id ? Assessment::acrossSchools()->find($analysis->assessment_id) : null;
            $assessment = $assessment
                ? $this->assessments->save($actor, $input, $assessment)
                : $this->assessments->save($actor, $input + ['subject' => $analysis->school_class_id.'-'.$analysis->learning_area_id, 'scoring' => Scoring::Marks->value]);

            $analysis->forceFill(['assessment_id' => $assessment->id, 'status' => ExamAnalysis::READY, 'extracted' => null, 'error' => null])->save();
        });

        self::deletePapers($analysis);
        Audit::record('exam.questions_saved', $actor, $analysis, ['questions' => count($clean)]);

        return $analysis->refresh();
    }

    /**
     * Marks per question (learner id => question id => mark, "" = not entered). Each learner's total goes to the
     * exam's assessment; a learner with no question marks left has their total cleared.
     *
     * @param  array<int|string, mixed>  $marks
     * @return int learners with marks
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function saveMarks(User $actor, ExamAnalysis $analysis, array $marks): int
    {
        self::authorize($actor, $analysis);

        $assessment = $analysis->assessment_id ? Assessment::acrossSchools()->find($analysis->assessment_id) : null;
        if ($analysis->status !== ExamAnalysis::READY || $assessment === null) {
            throw ValidationException::withMessages(['marks' => __('exams.questions_first')]);
        }

        $questions = ExamQuestion::query()->where('exam_analysis_id', $analysis->id)->get()->keyBy('id');
        $class = SchoolClass::acrossSchools()->findOrFail($analysis->school_class_id);
        $learnerIds = array_fill_keys(AssessmentResults::learners($assessment, $class)->modelKeys(), true);

        $clean = [];
        $errors = [];
        foreach ($marks as $learnerId => $row) {
            if (! isset($learnerIds[(int) $learnerId]) || ! is_array($row)) {
                continue;
            }
            foreach ($row as $questionId => $value) {
                $question = $questions->get((int) $questionId);
                if ($question === null) {
                    continue;
                }
                $value = is_scalar($value) ? trim(str_replace(',', '.', (string) $value)) : '';
                if ($value === '') {
                    $clean[(int) $learnerId][$question->id] = null;
                } elseif (! is_numeric($value) || (float) $value < 0 || round((float) $value * 2) !== (float) $value * 2) {
                    $errors["marks.{$learnerId}.{$question->id}"] = __('assessments.bad_mark');
                } elseif ((float) $value > $question->marks) {
                    $errors["marks.{$learnerId}.{$question->id}"] = __('assessments.above_out_of', ['out_of' => $question->marks + 0]);
                } else {
                    $clean[(int) $learnerId][$question->id] = (float) $value;
                }
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $totals = [];
        DB::transaction(function () use ($clean, &$totals): void {
            foreach ($clean as $learnerId => $row) {
                $existing = ExamQuestionMark::query()->where('learner_id', $learnerId)->whereIn('exam_question_id', array_keys($row))->get()->keyBy('exam_question_id');
                foreach ($row as $questionId => $mark) {
                    $record = $existing->get($questionId);
                    if ($mark === null) {
                        $record?->delete();

                        continue;
                    }
                    ($record ?? new ExamQuestionMark)->forceFill(['exam_question_id' => $questionId, 'learner_id' => $learnerId, 'mark' => $mark])->save();
                }
            }
        });

        foreach (array_keys($clean) as $learnerId) {
            $sum = ExamQuestionMark::query()->where('learner_id', $learnerId)->whereIn('exam_question_id', $questions->keys())->sum('mark');
            $has = ExamQuestionMark::query()->where('learner_id', $learnerId)->whereIn('exam_question_id', $questions->keys())->exists();
            $totals[$learnerId] = $has ? (string) min((float) $sum, (float) $assessment->out_of) : '';
        }
        $this->results->marks($actor, $assessment, $totals);

        return ExamQuestionMark::query()->whereIn('exam_question_id', $questions->keys())->distinct()->count('learner_id');
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function setThreshold(User $actor, ExamAnalysis $analysis, mixed $threshold): void
    {
        self::authorize($actor, $analysis);

        $value = Validator::make(['threshold' => $threshold], ['threshold' => ['required', 'integer', 'between:1,100']])->validate()['threshold'];
        $analysis->forceFill(['threshold_percent' => (int) $value])->save();
    }

    /**
     * Asks AI for insights (numbers and learner codes only). Learner results follow TEOS_AI_REAL_DATA_ALLOWED.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function draftInsights(User $actor, ExamAnalysis $analysis): void
    {
        self::authorize($actor, $analysis);

        $reason = match (true) {
            $analysis->status !== ExamAnalysis::READY => 'exams.questions_first',
            AiSpend::blockedHere() => 'scans.errors.test_mode',
            ! AiSpend::configured() => 'scans.errors.not_configured',
            ! AiSpend::withinBudget() => 'scans.errors.over_budget',
            default => null,
        };
        if ($reason !== null) {
            throw ValidationException::withMessages(['insights' => __($reason)]);
        }

        $analysis->forceFill(['insights_status' => 'drafting'])->save();
        DraftExamInsights::dispatch($analysis->id);
    }

    /**
     * Deletes the analysis (questions and their marks). The exam's assessment, with the totals, stays.
     *
     * @throws AuthorizationException
     */
    public function delete(User $actor, ExamAnalysis $analysis): void
    {
        self::authorize($actor, $analysis);

        self::deletePapers($analysis);
        Audit::record('exam.deleted', $actor, $analysis, ['name' => $analysis->name]);
        $analysis->delete();
    }

    public static function deletePapers(ExamAnalysis $analysis): void
    {
        $paths = [...($analysis->paper_paths ?? []), ...($analysis->scheme_paths ?? [])];
        if ($paths !== []) {
            ScanImages::deletePaths($paths);
            $analysis->forceFill(['paper_paths' => null, 'scheme_paths' => null, 'papers_deleted_at' => now()])->save();
        }
    }

    /**
     * The user records results for the exam's class and learning area (and may change its assessment).
     */
    public static function allowed(User $user, ExamAnalysis $analysis): bool
    {
        if ($user->school_id !== $analysis->school_id) {
            return false;
        }

        $assessment = $analysis->assessment_id ? Assessment::acrossSchools()->find($analysis->assessment_id) : null;

        return $assessment !== null
            ? Gate::forUser($user)->allows('update', $assessment)
            : array_key_exists($analysis->school_class_id.'-'.$analysis->learning_area_id, AssessmentSubjects::options($user));
    }

    /**
     * @throws AuthorizationException
     */
    private static function authorize(User $actor, ExamAnalysis $analysis): void
    {
        if (! self::allowed($actor, $analysis)) {
            throw new AuthorizationException;
        }
    }

    /**
     * @return list<UploadedFile>
     */
    private static function files(mixed $files): array
    {
        return array_values(array_filter((array) $files, fn ($file) => $file instanceof UploadedFile));
    }

    private static function isPdf(UploadedFile $file): bool
    {
        return strtolower($file->getClientOriginalExtension()) === 'pdf' || $file->getMimeType() === 'application/pdf';
    }

    private static function store(UploadedFile $file, string $folder): string
    {
        return self::isPdf($file)
            ? (string) Storage::disk('local')->putFileAs($folder, $file, uniqid('paper-', true).'.pdf')
            : ScanImages::storeIn($file, $folder);
    }
}
