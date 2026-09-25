<?php

// app/Http/Controllers/PlannerController.php

namespace App\Http\Controllers;

use App\Actions\Planner\ManageTasks;
use App\Enums\TaskRepeat;
use App\Http\Responses\FormSaved;
use App\Models\Task;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Support\Planner\TeacherClasses;
use App\Support\Timetable\MyTimetable;
use App\Support\Timetable\SchoolDay;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * "My planner": tasks (quick add on top, open tasks by when they're due, recently done), and a week
 * view with the timetable's lessons beside each day's tasks.
 */
class PlannerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('create', Task::class);

        $user = $this->user($request);

        return view('planner.index', [
            'open' => Task::query()
                ->where('user_id', $user->id)
                ->whereNull('done_at')
                ->with('schoolClass.stream')
                ->orderBy('due_on')
                ->orderByRaw('due_time is null')
                ->orderBy('due_time')
                ->orderBy('id')
                ->paginate((int) config('teos.pagination.per_page')),
            'done' => Task::query()
                ->where('user_id', $user->id)
                ->where('done_at', '>=', now()->subDays(7))
                ->with('schoolClass.stream')
                ->latest('done_at')
                ->limit(10)
                ->get(),
            'classes' => TeacherClasses::options($user),
            'repeats' => TaskRepeat::options(),
        ]);
    }

    public function week(Request $request): View
    {
        Gate::authorize('create', Task::class);

        $user = $this->user($request);
        $start = rescue(fn () => Carbon::parse((string) $request->query('week', 'today')), now(), false)->startOfWeek();
        $end = $start->copy()->addDays(6);

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereDate('due_on', '>=', $start->toDateString())
            ->whereDate('due_on', '<=', $end->toDateString())
            ->with('schoolClass.stream')
            ->orderByRaw('due_time is null')
            ->orderBy('due_time')
            ->get()
            ->groupBy(fn (Task $task) => $task->due_on->toDateString());

        $settings = SchoolDay::settings($user->school);
        $lessonTimes = SchoolDay::lessonTimes($settings);
        $grid = Gate::allows('create', TimetableSlot::class) ? MyTimetable::grid($user) : [];

        $days = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $lessons = in_array($date->dayOfWeekIso, $settings['days'], true) ? ($grid[$date->dayOfWeekIso] ?? []) : [];
            $days[] = [
                'date' => $date->copy(),
                'lessons' => array_map(fn (TimetableSlot $slot) => ['time' => $lessonTimes[$slot->lesson]['starts'] ?? '', 'slot' => $slot], array_values($lessons)),
                'tasks' => $tasks->get($date->toDateString(), collect()),
            ];
        }

        return view('planner.week', [
            'days' => $days,
            'start' => $start,
            'previous' => $start->copy()->subWeek()->toDateString(),
            'next' => $start->copy()->addWeek()->toDateString(),
        ]);
    }

    public function store(Request $request, ManageTasks $tasks): FormSaved
    {
        $task = $tasks->save($this->user($request), $request->only(['title', 'note', 'due_on', 'due_time', 'school_class_id', 'repeat']));

        return new FormSaved(__('planner.added', ['title' => $task->title]), route('planner.index'));
    }

    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        return view('planner.edit', [
            'task' => $task,
            'classes' => TeacherClasses::options($this->user($request)),
            'repeats' => TaskRepeat::options(),
        ]);
    }

    public function update(Request $request, Task $task, ManageTasks $tasks): FormSaved
    {
        $tasks->save($this->user($request), $request->only(['title', 'note', 'due_on', 'due_time', 'school_class_id', 'repeat']), $task);

        return new FormSaved(__('planner.saved'), route('planner.index'));
    }

    public function toggle(Request $request, Task $task, ManageTasks $tasks): FormSaved
    {
        $next = $tasks->toggle($this->user($request), $task);
        $task->refresh();

        $message = $task->isDone()
            ? ($next ? __('planner.done_next', ['date' => $next->due_on->translatedFormat('D j M')]) : __('planner.done'))
            : __('planner.undone');

        return new FormSaved($message, $request->input('back') === 'week' ? route('planner.week', ['week' => $task->due_on->toDateString()]) : route('planner.index'));
    }

    public function destroy(Request $request, Task $task, ManageTasks $tasks): FormSaved
    {
        $tasks->delete($this->user($request), $task);

        return new FormSaved(__('planner.deleted'), route('planner.index'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
