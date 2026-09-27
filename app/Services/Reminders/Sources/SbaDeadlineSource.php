<?php

// app/Services/Reminders/Sources/SbaDeadlineSource.php

namespace App\Services\Reminders\Sources;

use App\Enums\ReminderType;
use App\Models\SbaScheduleEntry;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Reminders\Reminder;
use App\Services\Reminders\ReminderSource;
use App\Support\Assessment\SbaTracker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * KNEC SBA reminders at 07:00, following the schedule: on the day the tools open ("Grade 4 East Science &
 * Technology: KNEC SBA tools open today"), then 14, 7, 3 and 1 days before the last upload date ("… 3 days
 * left to upload SBA scores to KNEC · 12 learners still missing a score"). Only to the teacher of that class
 * and learning area (the class teacher, or the owner, for an integrated assessment), and only while there is
 * work left: nothing once it is marked uploaded to KNEC.
 */
class SbaDeadlineSource implements ReminderSource
{
    /** When the reminder goes out on the day. */
    public const AT = '07:00';

    public function due(Carbon $now): iterable
    {
        $at = $now->copy()->setTimeFromTimeString(self::AT);
        if ($now->lt($at) || $now->gt($at->copy()->addMinutes((int) config('teos.reminders.grace_minutes')))) {
            return;
        }

        $today = $now->toDateString();
        $daysBefore = array_map('intval', (array) config('teos.knec.reminder_days_before'));

        $entries = SbaScheduleEntry::query()
            ->with('document:id,title,reference,issuer,type')
            ->where(function (Builder $query) use ($now, $today, $daysBefore): void {
                $query->whereDate('opens_on', $today);
                foreach ($daysBefore as $days) {
                    $query->orWhereDate('upload_by', $now->copy()->addDays($days)->toDateString());
                }
            })
            ->get();

        if ($entries->isEmpty()) {
            return;
        }

        $pairs = TeachingAssignment::acrossSchools()
            ->whereHas('schoolClass', fn (Builder $query) => $query->withoutGlobalScopes()->where('year', $now->year))
            ->with(['schoolClass' => fn ($query) => $query->withoutGlobalScopes()->with('stream'), 'learningArea' => fn ($query) => $query->withoutGlobalScopes()])
            ->get();

        // Whole-class (integrated) entries go to the class teacher, or the class's owner when it has none.
        $cards = SbaTracker::cards($pairs, $entries, $now, fn (SchoolClass $class) => $class->class_teacher_id ?? $class->owner_id);

        $users = User::query()
            ->where('is_active', true)
            ->whereIn('id', array_values(array_unique(array_filter(array_map(fn (array $card) => $card['recipient_id'], $cards)))))
            ->get()
            ->keyBy('id');

        foreach ($cards as $card) {
            $user = $users->get($card['recipient_id']);
            if ($user === null || ! $card['status']->workLeft()) {
                continue;
            }

            $entry = $card['entry'];
            $opensToday = $entry->opens_on->toDateString() === $today;
            $subject = $card['class']->name.' '.($card['area']?->name ?? $entry->tool_type->label());
            $missing = $card['missing']->count();

            yield new Reminder(
                user: $user,
                type: ReminderType::SbaDeadline,
                key: 'sba:'.$card['key'].':'.$today,
                title: $opensToday
                    ? __('sba.reminder.opens', ['subject' => $subject, 'tool' => $entry->tool_type->label()])
                    : trans_choice('sba.reminder.due', $card['upload_in'], ['subject' => $subject, 'count' => $card['upload_in']]),
                lines: array_values(array_filter([
                    $opensToday ? __('sba.upload_by', ['date' => $entry->upload_by->translatedFormat('j M Y')]) : trans_choice('sba.reminder.missing', $missing, ['count' => $missing]),
                    $entry->document?->citation(),
                ])),
                url: route('sba.show', array_filter(['entry' => $entry->id, 'class' => $card['class']->id, 'area' => $card['area']?->id])),
            );
        }
    }
}
