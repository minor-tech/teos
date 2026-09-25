<?php

// app/Services/Reminders/Sources/TaskDueSource.php

namespace App\Services\Reminders\Sources;

use App\Enums\ReminderType;
use App\Models\Task;
use App\Services\Reminders\Reminder;
use App\Services\Reminders\ReminderSource;
use Illuminate\Support\Carbon;

/**
 * Planner tasks due: at the task's time, or at 07:00 on the day for a task without a time.
 * Every day, not only school days: a teacher plans their own time.
 */
class TaskDueSource implements ReminderSource
{
    /** When a task without a time is announced. */
    public const WHOLE_DAY_AT = '07:00';

    public function due(Carbon $now): iterable
    {
        $grace = (int) config('teos.reminders.grace_minutes');
        $from = $now->copy()->subMinutes($grace)->format('H:i:s');
        $to = $now->format('H:i:s');
        $wholeDay = $now->copy()->setTimeFromTimeString(self::WHOLE_DAY_AT);
        $wholeDayDue = $now->gte($wholeDay) && $now->lte($wholeDay->copy()->addMinutes($grace));

        $tasks = Task::acrossSchools()
            ->whereDate('due_on', $now->toDateString())
            ->whereNull('done_at')
            ->where(fn ($query) => $query
                ->whereBetween('due_time', [$from, $to])
                ->when($wholeDayDue, fn ($query) => $query->orWhereNull('due_time')))
            ->with(['user', 'schoolClass.stream'])
            ->get();

        foreach ($tasks as $task) {
            if ($task->user === null) {
                continue;
            }

            yield new Reminder(
                user: $task->user,
                type: ReminderType::TaskDue,
                key: 'task:'.$task->id.':'.$task->due_on->toDateString(),
                title: $task->time() !== null
                    ? __('reminders.task_due_at', ['title' => $task->title, 'time' => $task->time()])
                    : __('reminders.task_due_today', ['title' => $task->title]),
                lines: array_values(array_filter([$task->schoolClass?->name, $task->note])),
                url: route('planner.index'),
            );
        }
    }
}
