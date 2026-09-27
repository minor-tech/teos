<?php

// app/Http/Controllers/LearnerController.php

namespace App\Http\Controllers;

use App\Actions\Learners\DeleteLearner;
use App\Actions\Learners\SaveLearner;
use App\Enums\Gender;
use App\Enums\Grade;
use App\Enums\LearnerStatus;
use App\Http\Responses\FormSaved;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\LearnerPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Learners. What a user sees follows the school filter: their own learners in teacher mode,
 * the whole school's in a claimed school.
 */
class LearnerController extends Controller
{
    private const FIELDS = ['admission_number', 'first_name', 'middle_name', 'last_name', 'gender', 'status', 'class_id', ...Learner::SENSITIVE];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Learner::class);

        $classId = $request->integer('class') ?: null;
        $search = trim((string) $request->query('q', ''));

        return view('learners.index', [
            'learners' => Learner::query()
                ->with('currentClass.schoolClass.stream')
                ->when($classId, fn (Builder $query) => $query->whereHas('classes', fn (Builder $classes) => $classes->where('school_class_id', $classId)))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                    ->where('admission_number', 'like', $search.'%')
                    ->orWhere('first_name', 'like', $search.'%')
                    ->orWhere('last_name', 'like', $search.'%')))
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->paginate((int) config('teos.pagination.per_page'))
                ->withQueryString(),
            'classes' => $this->classOptions(),
            'classId' => $classId,
            'search' => $search,
            'canCreate' => Gate::allows('create', Learner::class),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Learner::class);

        return view('learners.form', $this->formData($request, null));
    }

    public function store(Request $request, SaveLearner $save): FormSaved
    {
        $learner = $save->handle($this->user($request), $request->only(self::FIELDS));

        return new FormSaved(__('learners.saved', ['name' => $learner->full_name]), route('learners.index', ['class' => $request->integer('class_id')]));
    }

    public function edit(Request $request, Learner $learner): View
    {
        Gate::authorize('update', $learner);

        return view('learners.form', $this->formData($request, $learner->load('currentClass')));
    }

    public function update(Request $request, Learner $learner, SaveLearner $save): FormSaved
    {
        $learner = $save->handle($this->user($request), $request->only(self::FIELDS), $learner);

        return new FormSaved(__('learners.saved', ['name' => $learner->full_name]), route('learners.index', ['class' => $request->integer('class_id')]));
    }

    public function destroy(Request $request, Learner $learner, DeleteLearner $delete): FormSaved
    {
        $delete->handle($this->user($request), $learner);

        return new FormSaved(__('learners.deleted'), route('learners.index'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, ?Learner $learner): array
    {
        $user = $this->user($request);
        $ownerId = $learner?->owner_id ?? $user->id;

        return [
            'learner' => $learner,
            'classes' => $this->classOptions(LearnerPolicy::managesSchoolLearners($user) ? null : $ownerId),
            'selectedClass' => $learner?->currentClass?->school_class_id ?? ($request->integer('class') ?: null),
            'genders' => Gender::options(),
            'statuses' => LearnerStatus::options(),
            'gradeOptions' => Grade::options(),
        ];
    }

    /**
     * Classes the user can see (or only one teacher's), newest year first: id => "Grade 7 East, 2026".
     *
     * @return array<int, string>
     */
    private function classOptions(?int $ownerId = null): array
    {
        return SchoolClass::query()
            ->with('stream')
            ->when($ownerId !== null, fn (Builder $query) => $query->where('owner_id', $ownerId))
            ->orderByDesc('year')
            ->orderBy('grade')
            ->get()
            ->mapWithKeys(fn (SchoolClass $class) => [$class->id => __('learners.class_option', ['name' => $class->name, 'year' => $class->year])])
            ->all();
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
