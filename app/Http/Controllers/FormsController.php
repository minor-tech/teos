<?php

// app/Http/Controllers/FormsController.php

namespace App\Http\Controllers;

use App\Actions\Forms\ApproveReport;
use App\Actions\Forms\CorrectForm;
use App\Actions\Forms\DraftForms;
use App\Actions\Forms\IssueForm;
use App\Actions\Forms\PrepareClassForms;
use App\Actions\Forms\PrepareForm;
use App\Actions\Timetable\SaveSchoolDay;
use App\Http\Responses\FormSaved;
use App\Models\FormDocument;
use App\Models\FormTemplate;
use App\Models\Learner;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Audit;
use App\Support\Forms\FormAccess;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormDefinition;
use App\Support\Forms\FormRender;
use App\Support\Forms\ReportAreas;
use App\Support\TeacherGrades;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Forms area: the forms for the teacher's grades (each labelled "Official template" or "TEOS template"),
 * a form's classes and learners with where each stands, preparing a whole class, one learner's form (auto values,
 * entries, ticks, AI drafts to approve), issuing and correcting, and printing one learner or the whole class.
 */
class FormsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(FormAccess::canUse($user = $this->user($request)), 403);

        $grades = TeacherGrades::for($user);
        $forms = array_values(array_filter(FormCatalog::all(), fn (FormDefinition $definition) => $definition->grades === null || array_intersect(array_map(fn ($grade) => $grade->value, $definition->grades), array_map(fn ($grade) => $grade->value, $grades)) !== []));

        $counts = FormDocument::query()
            ->where('year', now()->year)
            ->toBase()
            ->selectRaw('form_key, status, count(*) as total')
            ->groupBy('form_key', 'status')
            ->get()
            ->groupBy('form_key');

        return view('forms.index', [
            'forms' => $forms,
            'counts' => $counts,
            'school' => $user->school,
            'canEditHead' => SaveSchoolDay::allowed($user),
        ]);
    }

    public function updateHead(Request $request): FormSaved
    {
        $user = $this->user($request);
        abort_unless(SaveSchoolDay::allowed($user), 403);
        $data = $request->validate(['head_name' => ['nullable', 'string', 'max:120']]);

        $school = $user->school;
        $school->forceFill(['head_name' => trim((string) ($data['head_name'] ?? '')) ?: null])->save();
        Audit::record('school.head_updated', $user, $school);

        return new FormSaved(__('forms.head.saved'), route('forms.index'));
    }

    /**
     * A learner form: the classes it applies to that the teacher prepares, and the chosen class's learners.
     */
    public function show(Request $request, string $form): View|RedirectResponse
    {
        $user = $this->user($request);
        $definition = $this->definition($form);
        abort_unless(FormAccess::canUse($user), 403);

        if ($definition->subject === FormDefinition::CLASS_WEEK) {
            return redirect()->route('forms.tlar');
        }

        $classes = SchoolClass::query()->with('stream')->where('year', now()->year)->get()
            ->filter(fn (SchoolClass $class) => FormAccess::canPrepare($user, $class) && ($definition->grades === null || $definition->appliesTo($class->grade)))
            ->sortBy(fn (SchoolClass $class) => sprintf('%03d-%s', $class->grade->value + 10, $class->name))
            ->values();

        $class = $classes->firstWhere('id', $request->integer('class')) ?? $classes->first();
        $term = $definition->key === FormCatalog::TERMLY_REPORT ? $this->term($request) : null;
        $learners = $class ? ClassRoll::learners($class) : collect();
        $documents = $class
            ? FormDocument::query()->where('form_key', $definition->key)->where('school_class_id', $class->id)->where('term_id', $term?->id)->where('status', '!=', FormDocument::SUPERSEDED)->get()->keyBy('learner_id')
            : collect();

        return view('forms.show', [
            'definition' => $definition,
            'classes' => $classes,
            'class' => $class,
            'term' => $term,
            'terms' => $definition->key === FormCatalog::TERMLY_REPORT ? ReportAreas::terms() : collect(),
            'reportProgress' => $class !== null && $definition->key === FormCatalog::TERMLY_REPORT ? ReportAreas::progress($documents, $class) : null,
            'learners' => $learners,
            'documents' => $documents,
            'templateLabel' => FormRender::templateLabel($definition->key),
            'canIssue' => $class !== null && FormAccess::canIssue($user, $class),
        ]);
    }

    public function prepareClass(Request $request, string $form, SchoolClass $class, PrepareClassForms $prepare): FormSaved
    {
        $definition = $this->definition($form);
        $term = $definition->key === FormCatalog::TERMLY_REPORT ? $this->term($request) : null;
        $made = $prepare->handle($this->user($request), $definition, $class, $term);

        return new FormSaved(trans_choice('forms.prepared', $made, ['count' => $made]), route('forms.show', array_filter(['form' => $form, 'class' => $class->id, 'term' => $term?->id])));
    }

    public function prepareLearner(Request $request, string $form, SchoolClass $class, Learner $learner, PrepareForm $prepare): FormSaved
    {
        $definition = $this->definition($form);
        abort_unless(ClassRoll::learners($class)->contains('id', $learner->id), 404);
        $term = $definition->key === FormCatalog::TERMLY_REPORT ? $this->term($request) : null;
        $document = $prepare->start($this->user($request), $definition, $learner, $class, $term, PrepareClassForms::suggestions($definition, $learner, $class));

        return new FormSaved(__('forms.opened'), route('forms.document', $document));
    }

    public function document(Request $request, FormDocument $document): View
    {
        [$class, $learner, $term] = $this->context($request, $document);

        return view('forms.document', [
            'render' => FormRender::for($document, School::query()->findOrFail($document->school_id), $learner, $class, $term),
            'document' => $document,
            'definition' => $document->definition(),
            'learner' => $learner,
            'class' => $class,
            'term' => $term,
            'templateLabel' => FormRender::templateLabel($document->form_key),
            'canIssue' => FormAccess::canIssue($this->user($request), $class),
            'versions' => FormDocument::query()->where('form_key', $document->form_key)->where('learner_id', $document->learner_id)->where('year', $document->year)->where('term_id', $document->term_id)->orderByDesc('version')->get(),
        ]);
    }

    public function update(Request $request, FormDocument $document, PrepareForm $prepare): FormSaved
    {
        $this->context($request, $document);
        $prepare->save($this->user($request), $document, $request->only(['input', 'ticks', 'ai', 'areas']));

        return new FormSaved(__('forms.saved'), route('forms.document', $document));
    }

    public function draft(Request $request, FormDocument $document, DraftForms $draft): FormSaved
    {
        $this->context($request, $document);
        $draft->one($this->user($request), $document);

        return new FormSaved(__('forms.drafting'), route('forms.document', $document), 'info');
    }

    public function draftClass(Request $request, string $form, SchoolClass $class, DraftForms $draft): FormSaved
    {
        $definition = $this->definition($form);
        $term = $definition->key === FormCatalog::TERMLY_REPORT ? $this->term($request) : null;
        $count = $draft->class($this->user($request), $definition, $class, $term);

        return new FormSaved(trans_choice('forms.drafting_class', $count, ['count' => $count]), route('forms.show', array_filter(['form' => $form, 'class' => $class->id, 'term' => $term?->id])), 'info');
    }

    /**
     * The class teacher approves a termly report; the head then issues it.
     */
    public function approve(Request $request, FormDocument $document, ApproveReport $approve): FormSaved
    {
        $this->context($request, $document);
        $approve->handle($this->user($request), $document);

        return new FormSaved(__('forms.report.approved'), route('forms.document', $document));
    }

    public function issue(Request $request, FormDocument $document, IssueForm $issue): FormSaved
    {
        $this->context($request, $document);
        $issued = $issue->issue($this->user($request), $document);

        return new FormSaved(__('forms.issued', ['number' => $issued->issue_number]), route('forms.document', $issued));
    }

    public function correct(Request $request, FormDocument $document, CorrectForm $correct): FormSaved
    {
        $this->context($request, $document);
        $correction = $correct->handle($this->user($request), $document, $request->only('reason'));

        return new FormSaved(__('forms.correction_started'), route('forms.document', $correction));
    }

    public function print(Request $request, FormDocument $document): View
    {
        [$class, $learner, $term] = $this->context($request, $document);

        return view('forms.print', [
            'renders' => [FormRender::for($document, School::query()->findOrFail($document->school_id), $learner, $class, $term)],
            'backUrl' => route('forms.document', $document),
            'title' => $document->definition()->name(),
        ]);
    }

    public function printClass(Request $request, string $form, SchoolClass $class): View
    {
        $definition = $this->definition($form);
        abort_unless(FormAccess::canPrepare($this->user($request), $class), 403);
        $term = $definition->key === FormCatalog::TERMLY_REPORT ? $this->term($request) : null;
        $school = School::query()->findOrFail($class->school_id);
        $class->load('stream');
        $learners = ClassRoll::learners($class)->keyBy('id');

        $documents = FormDocument::query()->where('form_key', $definition->key)->where('school_class_id', $class->id)->where('term_id', $term?->id)
            ->where('status', '!=', FormDocument::SUPERSEDED)->orderBy('learner_id')->get()
            ->filter(fn (FormDocument $document) => $learners->has($document->learner_id));

        if ($documents->isEmpty()) {
            throw ValidationException::withMessages(['form' => __('forms.nothing_to_print')]);
        }

        return view('forms.print', [
            'renders' => $documents->map(fn (FormDocument $document) => FormRender::for($document, $school, $learners->get($document->learner_id), $class, $term))->values()->all(),
            'backUrl' => route('forms.show', array_filter(['form' => $form, 'class' => $class->id, 'term' => $term?->id])),
            'title' => $definition->name().' · '.$class->name,
        ]);
    }

    /**
     * A page image of an official template (the print background). Blank templates hold no learner data.
     */
    public function templatePage(Request $request, FormTemplate $template, int $page): StreamedResponse
    {
        abort_unless(FormAccess::canUse($this->user($request)) || $this->user($request)->isSuperAdmin(), 403);
        $path = ($template->page_images ?? [])[$page - 1] ?? null;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    /**
     * The document's class, learner and term, after checking the user prepares forms for that class.
     *
     * @return array{0: SchoolClass, 1: Learner|null, 2: Term|null}
     */
    private function context(Request $request, FormDocument $document): array
    {
        $class = SchoolClass::acrossSchools()->with('stream')->findOrFail($document->school_class_id);
        abort_unless(FormAccess::canPrepare($this->user($request), $class), 403);

        return [
            $class,
            $document->learner_id ? Learner::acrossSchools()->find($document->learner_id) : null,
            $document->term_id ? Term::query()->find($document->term_id) : null,
        ];
    }

    private function term(Request $request): ?Term
    {
        return ReportAreas::term($request->filled('term') ? $request->integer('term') : null);
    }

    private function definition(string $form): FormDefinition
    {
        return FormCatalog::find($form) ?? abort(404);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
