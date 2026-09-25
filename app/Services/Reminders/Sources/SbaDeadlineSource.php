<?php

// app/Services/Reminders/Sources/SbaDeadlineSource.php

namespace App\Services\Reminders\Sources;

use App\Enums\ReminderType;
use App\Models\SbaDeadline;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Reminders\Reminder;
use App\Services\Reminders\ReminderSource;
use App\Support\Assessment\SbaTracker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * "Grade 7 East Mathematics: 12 learners missing an SBA score (due 14 Oct)", at 07:00, seven days
 * and two days before a KNEC deadline. Only to the teacher of that class and learning area (or the
 * class owner when nobody is set), and only when learners are still missing a score and it isn't marked uploaded to KNEC.
 */
class SbaDeadlineSource implements ReminderSource
{
    /** When the reminder goes out on the day. */
    public const AT = '07:00';

    /** @var list<int> days before the deadline */
    public const DAYS_BEFORE = [7, 2];

    public function due(Carbon $now): iterable
    {
        $at = $now->copy()->setTimeFromTimeString(self::AT);
        if ($now->lt($at) || $now->gt($at->copy()->addMinutes((int) config('teos.reminders.grace_minutes')))) {
            return;
        }

        $deadlines = SbaDeadline::query()
            ->where(function (Builder $query) use ($now): void {
                foreach (self::DAYS_BEFORE as $days) {
                    $query->orWhereDate('due_on', $now->copy()->addDays($days)->toDateString());
                }
            })
            ->get();

        if ($deadlines->isEmpty()) {
            return;
        }

        // All of them, soonest first, so each subject is checked against the deadline that applies next.
        $upcoming = SbaTracker::deadlines($now);

        $assignments = TeachingAssignment::acrossSchools()
            ->whereHas('schoolClass', fn (Builder $query) => $query->withoutGlobalScopes()->where('year', $now->year))
            ->with(['schoolClass' => fn ($query) => $query->withoutGlobalScopes()->with('stream'), 'learningArea' => fn ($query) => $query->withoutGlobalScopes()])
            ->get();

        $users = User::query()
            ->where('is_active', true)
            ->whereIn('id', $assignments->map(fn (TeachingAssignment $pair) => $pair->teacher_id ?? $pair->owner_id)->filter()->unique())
            ->get()
            ->keyBy('id');

        foreach ($assignments as $pair) {
            $user = $users->get($pair->teacher_id ?? $pair->owner_id);
            if ($user === null || $pair->schoolClass === null || $pair->learningArea === null) {
                continue;
            }

            $subject = SbaTracker::subject($pair->schoolClass, $pair->learningArea, $upcoming);
            $deadline = $subject['deadline'];

            if ($deadline === null || ! $deadlines->contains('id', $deadline->id) || ! $subject['needs_attention']) {
                continue;
            }

            yield new Reminder(
                user: $user,
                type: ReminderType::SbaDeadline,
                key: 'sba:'.$deadline->id.':'.$pair->school_class_id.':'.$pair->learning_area_id.':'.$now->toDateString(),
                title: trans_choice('sba.reminder', $subject['missing_count'], [
                    'count' => $subject['missing_count'],
                    'subject' => $pair->schoolClass->name.' '.$pair->learningArea->name,
                    'date' => $deadline->due_on->translatedFormat('j M'),
                ]),
                lines: [$deadline->title],
                url: route('sba.show', [$pair->school_class_id, $pair->learning_area_id]),
            );
        }
    }
}
