<?php

// app/Http/Controllers/CurriculumController.php

namespace App\Http\Controllers;

use App\Actions\Curriculum\ManageSchoolCurriculum;
use App\Actions\Curriculum\UploadCurriculum;
use App\Enums\Grade;
use App\Http\Responses\FormSaved;
use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use App\Support\Curriculum\CurriculumSheet;
use App\Support\Curriculum\SimpleXlsx;
use App\Support\SchoolGrades;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The school's own curriculum, shared by its teachers: browse by grade, quick-add learning areas,
 * add strands and sub-strands, or upload the template (preview first, saved only on confirm).
 */
class CurriculumController extends Controller
{
    /** Session key holding an upload waiting for confirmation (the rows, never the file). */
    private const UPLOAD = 'curriculum_upload';

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LearningArea::class);

        $grades = SchoolGrades::for($request->user()?->school);
        $grade = Grade::tryFrom($request->integer('grade', $grades[0]->value)) ?? $grades[0];

        return view('curriculum.index', [
            'grade' => $grade,
            'grades' => in_array($grade, $grades, true) ? $grades : [...$grades, $grade],
            'areas' => LearningArea::query()
                ->where('grade', $grade->value)
                ->withCount('strands')
                ->with('creator:id,name')
                ->orderBy('name')
                ->paginate((int) config('teos.pagination.per_page'))
                ->withQueryString(),
        ]);
    }

    public function store(Request $request, ManageSchoolCurriculum $manage): FormSaved
    {
        [$area, $created] = $manage->addArea($this->user($request), $request->only(['grade', 'name']));

        return $created
            ? new FormSaved(__('curriculum.area_added', ['name' => $area->name]), route('curriculum.index', ['grade' => $area->grade->value]))
            : new FormSaved(__('curriculum.area_exists', ['name' => $area->name]), route('curriculum.index', ['grade' => $area->grade->value]), 'info');
    }

    public function show(Request $request, LearningArea $learningArea): View
    {
        Gate::authorize('viewAny', LearningArea::class);

        $editKey = (string) $request->query('edit', '');
        $editing = $this->item($learningArea, $editKey);

        if ($editing !== null) {
            Gate::authorize('change', [$learningArea, $editing]);
        }

        return view('curriculum.show', [
            'area' => $learningArea->load(['strands.subStrands', 'creator:id,name']),
            'editing' => $editing,
            'editKey' => $editKey,
        ]);
    }

    public function storeItem(Request $request, LearningArea $learningArea, ManageSchoolCurriculum $manage): FormSaved
    {
        $manage->addItem($this->user($request), $learningArea, $request->only(['strand_id', 'number', 'name']));

        return new FormSaved(__('curriculum.saved'), route('curriculum.show', $learningArea));
    }

    public function updateItem(Request $request, LearningArea $learningArea, ManageSchoolCurriculum $manage): FormSaved
    {
        $item = $this->item($learningArea, $request->string('item')->toString())
            ?? throw ValidationException::withMessages(['name' => __('curriculum.item_invalid')]);

        $manage->rename($this->user($request), $learningArea, $item, $request->only($item instanceof LearningArea ? ['name'] : ['name', 'number']));

        return new FormSaved(__('curriculum.saved'), route('curriculum.show', $learningArea));
    }

    public function destroyItem(Request $request, LearningArea $learningArea, ManageSchoolCurriculum $manage): FormSaved
    {
        $item = $this->item($learningArea, $request->string('item')->toString())
            ?? throw ValidationException::withMessages(['item' => __('curriculum.item_invalid')]);

        $manage->delete($this->user($request), $learningArea, $item);

        return $item instanceof LearningArea
            ? new FormSaved(__('curriculum.deleted'), route('curriculum.index', ['grade' => $learningArea->grade->value]))
            : new FormSaved(__('curriculum.deleted'), route('curriculum.show', $learningArea));
    }

    /**
     * The empty template as an Excel file; every column is formatted as text.
     */
    public function template(): BinaryFileResponse
    {
        Gate::authorize('viewAny', LearningArea::class);

        $path = tempnam(sys_get_temp_dir(), 'teos-template-').'.xlsx';
        SimpleXlsx::write($path, [CurriculumSheet::COLUMNS], 'Curriculum');

        return response()->download($path, 'teos-curriculum-template.xlsx')->deleteFileAfterSend();
    }

    public function upload(Request $request, UploadCurriculum $upload): View
    {
        Gate::authorize('create', LearningArea::class);

        $pending = $request->session()->get(self::UPLOAD);

        return view('curriculum.upload', [
            'pending' => $pending,
            'plan' => $pending ? $upload->plan($this->user($request)->school_id, $pending['valid']) : null,
        ]);
    }

    public function storeUpload(Request $request, UploadCurriculum $upload): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'extensions:xlsx,csv'],
        ], [
            'file.extensions' => __('curriculum.upload.wrong_type'),
        ]);

        $file = $request->file('file');
        $result = $upload->read($this->user($request), $file);

        if ($result['error'] !== null) {
            return redirect()->route('curriculum.upload')->withErrors(['file' => $result['error']]);
        }

        $request->session()->put(self::UPLOAD, [
            'file' => $file->getClientOriginalName(),
            'valid' => $result['valid'],
            // Enough to show and fix; the count says how many there were in all.
            'invalid' => array_slice($result['invalid'], 0, 100, true),
            'invalid_count' => count($result['invalid']),
        ]);

        return redirect()->route('curriculum.upload');
    }

    public function confirmUpload(Request $request, UploadCurriculum $upload): FormSaved
    {
        $pending = $request->session()->get(self::UPLOAD)
            ?? throw ValidationException::withMessages(['file' => __('curriculum.upload.expired')]);

        $counts = $upload->save($this->user($request), $pending['valid'], $pending['file']);
        $request->session()->forget(self::UPLOAD);

        return new FormSaved(__('curriculum.upload.saved', $counts), route('curriculum.index'));
    }

    public function cancelUpload(Request $request): FormSaved
    {
        Gate::authorize('create', LearningArea::class);

        $request->session()->forget(self::UPLOAD);

        return new FormSaved(__('curriculum.upload.cancelled'), route('curriculum.upload'), 'info');
    }

    /**
     * "area", "strand-5" or "sub-9": that entry of this learning area, or null.
     */
    private function item(LearningArea $area, string $key): LearningArea|Strand|SubStrand|null
    {
        if ($key === 'area') {
            return $area;
        }

        if (preg_match('/^(strand|sub)-(\d+)$/', $key, $match) !== 1) {
            return null;
        }

        return $match[1] === 'strand'
            ? Strand::query()->where('learning_area_id', $area->id)->find((int) $match[2])
            : SubStrand::query()->whereHas('strand', fn ($query) => $query->where('learning_area_id', $area->id))->find((int) $match[2]);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
