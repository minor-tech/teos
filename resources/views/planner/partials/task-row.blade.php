{{-- resources/views/planner/partials/task-row.blade.php --}}
{{-- One task: tap the circle to tick it done (or undo), tap the title to change it. The row is the tick's form,
     so a failed save shows its message and "Try again" right above the task. $back: index | week --}}
<x-safe-form
    :action="route('planner.tasks.toggle', $task)"
    :class="'teos-task'.($task->isDone() ? ' is-done' : '').($task->isOverdue() ? ' is-overdue' : '')"
    data-teos-task="{{ $task->id }}"
>
    <input type="hidden" name="back" value="{{ $back ?? 'index' }}">
    <button
        type="submit"
        class="teos-task-check"
        aria-label="{{ $task->isDone() ? __('planner.mark_undone', ['title' => $task->title]) : __('planner.mark_done', ['title' => $task->title]) }}"
    >@if ($task->isDone())<x-icon name="check" :size="16" />@endif</button>
    <a href="{{ route('planner.tasks.edit', $task) }}" class="teos-task-body">
        <span class="teos-task-title">{{ $task->title }}</span>
        <span class="small text-muted">
            {{ implode(' · ', array_filter([
                $task->time(),
                $task->schoolClass?->name,
                $task->repeat !== \App\Enums\TaskRepeat::None ? $task->repeat->label() : null,
            ])) }}
        </span>
    </a>
</x-safe-form>
