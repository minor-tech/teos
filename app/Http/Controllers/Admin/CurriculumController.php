<?php

// app/Http/Controllers/Admin/CurriculumController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Curriculum\ManageCurriculum;
use App\Enums\Grade;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The optional central curriculum (no school) on the console: browse by grade, add and correct entries.
 * Bulk loading is done with `php artisan teos:import-curriculum`.
 */
class CurriculumController extends Controller
{
    public function index(Request $request): View
    {
        $grade = Grade::tryFrom($request->integer('grade', Grade::Seven->value)) ?? Grade::Seven;

        return view('admin.curriculum.index', [
            'grade' => $grade,
            'grades' => Grade::cases(),
            'areas' => LearningArea::central()
                ->where('grade', $grade->value)
                ->withCount('strands')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request, ManageCurriculum $manage): FormSaved
    {
        $area = $manage->addArea($this->actor($request), $request->only(['grade', 'name']));

        return new FormSaved(__('curriculum.saved'), route('admin.curriculum.show', $area));
    }

    public function show(Request $request, int $area): View
    {
        $area = $this->central($area)->load('strands.subStrands');
        $editKey = (string) $request->query('edit', '');

        return view('admin.curriculum.show', [
            'area' => $area,
            'editing' => $this->editing($area, $editKey),
            'editKey' => $editKey,
        ]);
    }

    public function storeItem(Request $request, int $area, ManageCurriculum $manage): FormSaved
    {
        $area = $this->central($area);
        $manage->addItem($this->actor($request), $area, $request->only(['strand_id', 'number', 'name']));

        return new FormSaved(__('curriculum.saved'), route('admin.curriculum.show', $area));
    }

    public function updateItem(Request $request, int $area, ManageCurriculum $manage): FormSaved
    {
        $area = $this->central($area);
        $item = $this->editing($area, $request->string('item')->toString())
            ?? throw ValidationException::withMessages(['name' => __('curriculum.item_invalid')]);

        $manage->rename($this->actor($request), $item, $request->only($item instanceof LearningArea ? ['name'] : ['name', 'number']));

        return new FormSaved(__('curriculum.saved'), route('admin.curriculum.show', $area));
    }

    /**
     * "area", "strand-5" or "sub-9": the entry of this learning area to rename, or null.
     */
    private function editing(LearningArea $area, string $key): LearningArea|Strand|SubStrand|null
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

    private function central(int $id): LearningArea
    {
        return LearningArea::central()->findOrFail($id);
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
