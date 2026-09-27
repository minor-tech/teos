<?php

// app/Http/Controllers/HomeworkController.php

namespace App\Http\Controllers;

use App\Actions\Records\ManageHomework;
use App\Http\Responses\FormSaved;
use App\Models\Homework;
use App\Models\HomeworkMiss;
use App\Models\User;
use App\Support\Assessment\AssessmentSubjects;
use App\Support\Attendance\ClassRoll;
use App\Support\Records\HomeworkStats;
use App\Support\Records\RecordAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The homework tracker: set homework for a class and learning area, then tick only who did NOT submit.
 * Per-learner and class completion rates come from checked homework.
 */
class HomeworkController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        abort_unless(RecordAccess::canUse($user), 403);

        $subjects = AssessmentSubjects::options($user);
        $classes = RecordAccess::classes($user);
        $class = $classes->firstWhere('id', $request->integer('class')) ?? $classes->first();

        return view('records.homework.index', [
            'classes' => $classes,
            'class' => $class,
            'subjects' => $subjects,
            'homework' => $class
                ? Homework::query()->where('school_class_id', $class->id)->with(['learningArea:id,name'])->withCount('misses')->orderByDesc('due_on')->paginate((int) config('teos.pagination.per_page'))->withQueryString()
                : null,
            'stats' => $class ? HomeworkStats::forClass($class->id, $learners = ClassRoll::learners($class), now()->year) : null,
            'learners' => $learners ?? collect(),
        ]);
    }

    public function store(Request $request, ManageHomework $manage): FormSaved
    {
        $homework = $manage->create($this->user($request), $request->only(['subject', 'title', 'set_on', 'due_on']));

        return new FormSaved(__('records.homework.created'), route('homework.show', $homework));
    }

    public function show(Request $request, Homework $homework): View
    {
        ManageHomework::authorize($this->user($request), $homework);
        $homework->load(['schoolClass.stream', 'learningArea:id,name']);

        return view('records.homework.show', [
            'homework' => $homework,
            'learners' => ClassRoll::learners($homework->schoolClass),
            'missed' => HomeworkMiss::query()->where('homework_id', $homework->id)->pluck('learner_id')->all(),
        ]);
    }

    public function updateMisses(Request $request, Homework $homework, ManageHomework $manage): FormSaved
    {
        $count = $manage->recordMisses($this->user($request), $homework, (array) $request->input('missed', []));

        return new FormSaved(trans_choice('records.homework.saved', $count, ['count' => $count]), route('homework.index', ['class' => $homework->school_class_id]));
    }

    public function destroy(Request $request, Homework $homework, ManageHomework $manage): FormSaved
    {
        $classId = $homework->school_class_id;
        $manage->delete($this->user($request), $homework);

        return new FormSaved(__('records.homework.deleted'), route('homework.index', ['class' => $classId]));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
