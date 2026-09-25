<?php

// app/Http/Controllers/ClassController.php

namespace App\Http\Controllers;

use App\Actions\Classes\DeleteClass;
use App\Actions\Classes\SaveClass;
use App\Enums\Grade;
use App\Enums\Role;
use App\Http\Responses\FormSaved;
use App\Models\SchoolClass;
use App\Models\Stream;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use App\Support\SchoolCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Classes. What a user sees follows the school filter: their own classes in teacher mode,
 * the whole school's in a claimed school.
 */
class ClassController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SchoolClass::class);

        return view('classes.index', [
            'classes' => SchoolClass::query()
                ->with(['stream', 'classTeacher:id,name'])
                ->withCount('learnerClasses')
                ->orderByDesc('year')
                ->orderBy('grade')
                ->paginate((int) config('teos.pagination.per_page')),
            'canCreate' => Gate::allows('create', SchoolClass::class),
        ]);
    }

    public function create(Request $request, SchoolCalendar $calendar): View
    {
        Gate::authorize('create', SchoolClass::class);

        return view('classes.form', $this->formData($request, $calendar, null));
    }

    public function store(Request $request, SaveClass $save): FormSaved
    {
        $class = $save->handle($this->user($request), $request->only(['grade', 'stream', 'year', 'class_teacher_id']));

        return new FormSaved(__('classes.saved', ['name' => $class->name]), route('classes.index'));
    }

    public function edit(Request $request, SchoolClass $class, SchoolCalendar $calendar): View
    {
        Gate::authorize('update', $class);

        return view('classes.form', $this->formData($request, $calendar, $class->load('stream')));
    }

    public function update(Request $request, SchoolClass $class, SaveClass $save): FormSaved
    {
        $class = $save->handle($this->user($request), $request->only(['grade', 'stream', 'year', 'class_teacher_id']), $class);

        return new FormSaved(__('classes.saved', ['name' => $class->name]), route('classes.index'));
    }

    public function destroy(Request $request, SchoolClass $class, DeleteClass $delete): FormSaved
    {
        $delete->handle($this->user($request), $class);

        return new FormSaved(__('classes.deleted'), route('classes.index'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, SchoolCalendar $calendar, ?SchoolClass $class): array
    {
        $user = $this->user($request);
        $schoolMode = SchoolClassPolicy::managesSchoolClasses($user);

        return [
            'class' => $class,
            'grades' => Grade::options(),
            'streams' => Stream::query()->orderBy('name')->pluck('name')->all(),
            'defaultYear' => $calendar->currentYear()?->year ?? now()->year,
            'schoolMode' => $schoolMode,
            'teachers' => $schoolMode
                ? User::query()
                    ->where('school_id', $user->school_id)
                    ->where('is_active', true)
                    ->where('awaiting_approval', false)
                    ->whereHas('roles', fn ($query) => $query->whereIn('name', [Role::Teacher->value, Role::SchoolAdmin->value]))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all()
                : [],
        ];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
