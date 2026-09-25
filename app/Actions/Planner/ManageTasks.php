<?php

// app/Actions/Planner/ManageTasks.php

namespace App\Actions\Planner;

use App\Enums\TaskRepeat;
use App\Models\Task;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\Planner\TeacherClasses;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Planner tasks: add or change one (only a title is needed; it's due today unless a date is given),
 * tick it done (a repeating task then makes its next one), untick it, delete it.
 */
class ManageTasks
{
    /**
     * @param  array<string, mixed>  $input  title, note, due_on, due_time, school_class_id, repeat
     *
     * @throws ValidationException
     */
    public function save(User $teacher, array $input, ?Task $existing = null): Task
    {
        $existing === null
            ? Gate::forUser($teacher)->authorize('create', Task::class)
            : Gate::forUser($teacher)->authorize('update', $existing);

        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:1000'],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before:2100-01-01'],
            'due_time' => ['nullable', 'date_format:H:i'],
            'school_class_id' => ['nullable', 'integer'],
            'repeat' => ['nullable', Rule::enum(TaskRepeat::class)],
        ], ['title.required' => __('planner.title_required')])->validate();

        $classId = isset($data['school_class_id']) ? (int) $data['school_class_id'] : null;

        if ($classId !== null && ! TeacherClasses::query($teacher)->whereKey($classId)->exists()) {
            throw ValidationException::withMessages(['school_class_id' => __('planner.class_invalid')]);
        }

        $task = $existing ?? new Task;
        $task->forceFill([
            'school_id' => $teacher->school_id,
            'user_id' => $teacher->id,
            'title' => trim($data['title']),
            'note' => trim((string) ($data['note'] ?? '')) ?: null,
            'due_on' => $data['due_on'] ?? $existing?->due_on->toDateString() ?? now()->toDateString(),
            'due_time' => $data['due_time'] ?? null,
            'school_class_id' => $classId,
            'repeat' => $data['repeat'] ?? TaskRepeat::None->value,
        ]);

        app(CurrentSchool::class)->runFor($teacher->school_id, fn () => $task->save());

        return $task;
    }

    /**
     * Done <-> not done. Ticking a repeating task makes the next one; unticking takes it away
     * again if it hasn't been touched.
     *
     * @return Task|null the next task made by a repeat
     */
    public function toggle(User $teacher, Task $task): ?Task
    {
        Gate::forUser($teacher)->authorize('update', $task);

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor($teacher->school_id, function () use ($task): ?Task {
            if ($task->isDone()) {
                $task->forceFill(['done_at' => null])->save();
                Task::acrossSchools()->where('previous_id', $task->id)->whereNull('done_at')->delete();

                return null;
            }

            $task->forceFill(['done_at' => now()])->save();
            $nextDate = $task->repeat->after($task->due_on);

            if ($nextDate === null || Task::acrossSchools()->where('previous_id', $task->id)->exists()) {
                return null;
            }

            $next = $task->replicate(['done_at', 'previous_id']);
            $next->forceFill(['due_on' => $nextDate->toDateString(), 'previous_id' => $task->id, 'done_at' => null])->save();

            return $next;
        }));
    }

    public function delete(User $teacher, Task $task): void
    {
        Gate::forUser($teacher)->authorize('delete', $task);

        $task->delete();
    }
}
