<?php

// app/Http/Controllers/LearnerImportController.php

namespace App\Http\Controllers;

use App\Actions\Learners\ImportLearners;
use App\Enums\Gender;
use App\Http\Responses\FormSaved;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Curriculum\SimpleXlsx;
use App\Support\Learners\LearnerSheet;
use App\Support\Learners\ManagedClasses;
use App\Support\Learners\PastedLearners;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A class list without retyping: paste it or upload the school's spreadsheet, check the rows on the
 * review screen, save. What was read waits in the session (rows only, never the file) until saved.
 */
class LearnerImportController extends Controller
{
    /** Session key for the list waiting for review. */
    private const DRAFT = 'learner_import';

    public function start(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Learner::class);

        if ($request->session()->has(self::DRAFT) && ! $request->boolean('new')) {
            return redirect()->route($request->session()->has(self::DRAFT.'.sheet') ? 'learners.import.columns' : 'learners.import.review');
        }

        $user = $this->user($request);

        return view('learners.import.start', [
            'classes' => ManagedClasses::options($user),
            'classId' => $request->integer('class') ?: null,
            'tab' => in_array($request->query('via'), ['paste', 'excel'], true) ? $request->query('via') : 'paste',
        ]);
    }

    public function paste(Request $request): FormSaved
    {
        Gate::authorize('create', Learner::class);

        $data = $request->validate([
            'class_id' => ['required', 'integer'],
            'list' => ['required', 'string', 'max:30000'],
            'surname_first' => ['nullable', 'boolean'],
        ], ['list.required' => __('learners.import.paste_empty')]);

        $class = $this->classOrFail($request, $data['class_id']);
        $read = PastedLearners::parse($data['list']);

        if ($read === []) {
            throw ValidationException::withMessages(['list' => __('learners.import.paste_empty')]);
        }

        $request->session()->put(self::DRAFT, [
            'class_id' => $class->id,
            'source' => 'paste',
            'file' => null,
            'read' => $read,
            'surname_first' => (bool) ($data['surname_first'] ?? false),
            'full_names' => true,
        ]);

        return new FormSaved(__('learners.import.read_ok'), route('learners.import.review'), 'info');
    }

    public function upload(Request $request): FormSaved
    {
        Gate::authorize('create', Learner::class);

        $request->validate([
            'class_id' => ['required', 'integer'],
            'file' => ['required', 'file', 'max:2048', 'extensions:xlsx,csv'],
        ], ['file.extensions' => __('learners.import.wrong_type')]);

        $class = $this->classOrFail($request, $request->input('class_id'));
        $file = $request->file('file');
        $sheet = LearnerSheet::read((string) $file->getRealPath(), $file->getClientOriginalExtension());

        if ($sheet['error'] !== null) {
            throw ValidationException::withMessages(['file' => $sheet['error']]);
        }

        $detected = LearnerSheet::detect($sheet['rows']);
        $draft = [
            'class_id' => $class->id,
            'source' => 'excel',
            'file' => $file->getClientOriginalName(),
            'surname_first' => false,
        ];

        if (! $detected['confident']) {
            $request->session()->put(self::DRAFT, [...$draft, 'sheet' => ['rows' => $sheet['rows'], ...$detected]]);

            return new FormSaved(__('learners.import.check_columns'), route('learners.import.columns'), 'info');
        }

        $request->session()->put(self::DRAFT, [
            ...$draft,
            'read' => LearnerSheet::learnerRows($sheet['rows'], $detected['header_line'], $detected['mapping']),
            'full_names' => $detected['mapping']['first_name'] === null,
        ]);

        return new FormSaved(__('learners.import.read_ok'), route('learners.import.review'), 'info');
    }

    public function columns(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Learner::class);

        $draft = $request->session()->get(self::DRAFT);

        if (! isset($draft['sheet'])) {
            return redirect()->route('learners.import');
        }

        $sheet = $draft['sheet'];

        return view('learners.import.columns', [
            'file' => $draft['file'],
            'options' => LearnerSheet::columnOptions($sheet['rows'], $sheet['header_line']),
            'mapping' => $sheet['mapping'],
            'sample' => array_slice(LearnerSheet::learnerRows($sheet['rows'], $sheet['header_line'], $sheet['mapping']), 0, 3),
            'hasHeader' => $sheet['header_line'] !== null,
        ]);
    }

    public function storeColumns(Request $request): FormSaved
    {
        Gate::authorize('create', Learner::class);

        $draft = $request->session()->get(self::DRAFT);

        if (! isset($draft['sheet'])) {
            throw ValidationException::withMessages(['admission_number' => __('learners.import.expired')]);
        }

        $rules = ['header' => ['nullable', 'boolean'], 'surname_first' => ['nullable', 'boolean']];
        foreach (LearnerSheet::FIELDS as $field) {
            $rules[$field] = ['nullable', 'integer', 'min:0', 'max:200'];
        }
        $data = $request->validate($rules);

        $mapping = [];
        foreach (LearnerSheet::FIELDS as $field) {
            $mapping[$field] = isset($data[$field]) ? (int) $data[$field] : null;
        }

        if ($mapping['admission_number'] === null) {
            throw ValidationException::withMessages(['admission_number' => __('learners.import.need_admission_column')]);
        }

        if ($mapping['full_name'] === null && ($mapping['first_name'] === null || $mapping['last_name'] === null)) {
            throw ValidationException::withMessages(['full_name' => __('learners.import.need_name_columns')]);
        }

        $sheet = $draft['sheet'];
        $headerLine = ($data['header'] ?? false) ? ($sheet['header_line'] ?? array_key_first($sheet['rows'])) : null;
        unset($draft['sheet']);

        $request->session()->put(self::DRAFT, [
            ...$draft,
            'read' => LearnerSheet::learnerRows($sheet['rows'], $headerLine, $mapping),
            'full_names' => $mapping['first_name'] === null,
            'surname_first' => (bool) ($data['surname_first'] ?? false),
        ]);

        return new FormSaved(__('learners.import.read_ok'), route('learners.import.review'), 'info');
    }

    public function review(Request $request, ImportLearners $import): View|RedirectResponse
    {
        Gate::authorize('create', Learner::class);

        $draft = $request->session()->get(self::DRAFT);

        if (! isset($draft['read'])) {
            return redirect()->route('learners.import');
        }

        $user = $this->user($request);
        $class = ManagedClasses::find($user, $draft['class_id']);

        if ($class === null) {
            $request->session()->forget(self::DRAFT);

            return redirect()->route('learners.import');
        }

        $rows = $import->review($user, $import->draft($draft['read'], (bool) $draft['surname_first']));

        return view('learners.import.review', [
            'draft' => $draft,
            'class' => $class,
            'rows' => $rows,
            'columns' => self::reviewColumns(),
            'toSave' => count(array_filter($rows, fn (array $row) => $row['skip'] === null)),
            'skipped' => count(array_filter($rows, fn (array $row) => $row['skip'] !== null)),
            'withProblems' => count(array_filter($rows, fn (array $row) => $row['problems'] !== [])),
        ]);
    }

    public function swapNames(Request $request): RedirectResponse
    {
        Gate::authorize('create', Learner::class);

        if ($request->session()->has(self::DRAFT.'.read')) {
            $request->session()->put(self::DRAFT.'.surname_first', ! $request->session()->get(self::DRAFT.'.surname_first'));
        }

        return redirect()->route('learners.import.review');
    }

    public function confirm(Request $request, ImportLearners $import): FormSaved
    {
        $draft = $request->session()->get(self::DRAFT)
            ?? throw ValidationException::withMessages(['rows' => __('learners.import.expired')]);

        $result = $import->save($this->user($request), [
            'class_id' => $draft['class_id'],
            'rows' => $request->input('rows'),
        ], $draft['source']);

        $request->session()->forget(self::DRAFT);

        $message = trans_choice('learners.import.saved', $result['added'], ['count' => $result['added']]);
        if ($result['skipped'] !== []) {
            $message .= ' '.trans_choice('learners.import.saved_skipped', count($result['skipped']), ['count' => count($result['skipped'])]);
        }

        return new FormSaved($message, route('learners.index', ['class' => $draft['class_id']]));
    }

    public function cancel(Request $request): FormSaved
    {
        Gate::authorize('create', Learner::class);

        $request->session()->forget(self::DRAFT);

        return new FormSaved(__('learners.import.cancelled'), route('learners.import', ['new' => 1]), 'info');
    }

    public function template(): BinaryFileResponse
    {
        Gate::authorize('create', Learner::class);

        $path = tempnam(sys_get_temp_dir(), 'teos').'.xlsx';
        SimpleXlsx::write($path, [[
            __('learners.admission_number'),
            __('learners.import.template_first'),
            __('learners.import.template_middle'),
            __('learners.import.template_last'),
            __('learners.gender_label'),
        ]], __('learners.title'));

        return response()->download($path, 'teos-learners-template.xlsx')->deleteFileAfterSend();
    }

    /**
     * The review grid's columns for learners.
     *
     * @return list<array<string, mixed>>
     */
    public static function reviewColumns(): array
    {
        return [
            ['key' => 'admission_number', 'label' => __('learners.import.col_admission'), 'span' => 3, 'wide' => 2, 'maxlength' => 30],
            ['key' => 'gender', 'label' => __('learners.gender_label'), 'type' => 'select', 'options' => Gender::options(), 'span' => 3, 'wide' => 2],
            ['key' => 'first_name', 'label' => __('learners.import.col_first'), 'span' => 2, 'wide' => 3, 'maxlength' => 60],
            ['key' => 'middle_name', 'label' => __('learners.import.col_middle'), 'span' => 2, 'wide' => 2, 'maxlength' => 60],
            ['key' => 'last_name', 'label' => __('learners.import.col_last'), 'span' => 2, 'wide' => 3, 'maxlength' => 60],
        ];
    }

    private function classOrFail(Request $request, mixed $classId): SchoolClass
    {
        return ManagedClasses::find($this->user($request), $classId)
            ?? throw ValidationException::withMessages(['class_id' => __('learners.class_invalid')]);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
