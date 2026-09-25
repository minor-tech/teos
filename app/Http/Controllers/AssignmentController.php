<?php

// app/Http/Controllers/AssignmentController.php

namespace App\Http\Controllers;

use App\Actions\Assignments\RemoveAssignment;
use App\Actions\Assignments\SaveAssignments;
use App\Http\Responses\FormSaved;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use App\Support\SchoolTeachers;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * "What I teach": which learning areas each teacher teaches in each class.
 * Managers (own-records teachers, claimed-school admins) see every class they manage;
 * confirmed teachers in a claimed school see only the classes they teach, read-only.
 */
class AssignmentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TeachingAssignment::class);

        $user = $this->user($request);
        $canManage = Gate::allows('create', TeachingAssignment::class);
        $onlyMine = ! $canManage;

        $mine = fn (Builder|HasMany $query) => $query->when($onlyMine, fn ($query) => $query->where('teacher_id', $user->id));

        return view('assignments.index', [
            'classes' => SchoolClass::query()
                ->when($onlyMine, fn (Builder $query) => $query->whereHas('assignments', $mine))
                ->with([
                    'stream',
                    'assignments' => fn (HasMany $query) => $mine($query)->with(['learningArea', 'teacher:id,name']),
                ])
                ->orderByDesc('year')
                ->orderBy('grade')
                ->paginate((int) config('teos.pagination.per_page')),
            'canManage' => $canManage,
            'schoolMode' => SchoolClassPolicy::managesSchoolClasses($user),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', TeachingAssignment::class);

        $user = $this->user($request);
        $schoolMode = SchoolClassPolicy::managesSchoolClasses($user);
        $classes = SchoolClass::query()
            ->with('stream')
            ->when(! $schoolMode, fn (Builder $query) => $query->where('owner_id', $user->id))
            ->orderByDesc('year')
            ->orderBy('grade')
            ->get();

        $class = $classes->firstWhere('id', $request->integer('class'));
        $teachers = $schoolMode ? SchoolTeachers::options($user->school_id) : [];
        $teacherId = $schoolMode ? ($request->integer('teacher') ?: null) : $user->id;
        $teacherId = $teacherId !== null && ($schoolMode ? isset($teachers[$teacherId]) : true) ? $teacherId : null;

        $areas = $class ? LearningArea::query()->where('grade', $class->grade->value)->orderBy('sort_order')->orderBy('name')->get() : collect();
        $current = $class
            ? TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->with('teacher:id,name')->get()->keyBy('learning_area_id')
            : collect();

        return view('assignments.form', [
            'classOptions' => $classes->mapWithKeys(fn (SchoolClass $option) => [$option->id => __('learners.class_option', ['name' => $option->name, 'year' => $option->year])])->all(),
            'class' => $class,
            'schoolMode' => $schoolMode,
            'teachers' => $teachers,
            'teacherId' => $teacherId,
            'areas' => $areas,
            'current' => $current,
        ]);
    }

    public function store(Request $request, SaveAssignments $save): FormSaved
    {
        $save->handle($this->user($request), $request->only(['class_id', 'teacher_id', 'learning_area_ids']));

        return new FormSaved(__('assignments.saved'), route('assignments.index'));
    }

    public function destroy(Request $request, TeachingAssignment $assignment, RemoveAssignment $remove): FormSaved
    {
        $remove->handle($this->user($request), $assignment);

        return new FormSaved(__('assignments.removed'), route('assignments.index'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
