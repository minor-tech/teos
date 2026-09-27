<?php

// app/Actions/Forms/SaveTlarWeek.php

namespace App\Actions\Forms;

use App\Actions\Timetable\SaveSchoolDay;
use App\Models\SchoolClass;
use App\Models\TimetableSlot;
use App\Models\TlarEntry;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Forms\FormAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The TLAR's class-secretary columns for one week, when the school keeps them in TEOS: for each timetabled
 * lesson, taught or not, time in and out, assignment given. Only lessons on the timetable, only days up to today.
 * The switch "keep the TLAR in TEOS" follows the school-day rule.
 */
class SaveTlarWeek
{
    /**
     * @param  array<string, mixed>  $input  entries["Y-m-d|lesson"][taught|time_in|time_out|assignment_given]
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(User $actor, SchoolClass $class, array $input): int
    {
        if (! FormAccess::canPrepare($actor, $class)) {
            throw new AuthorizationException;
        }

        if (! $class->school?->tlar_entries_enabled) {
            throw ValidationException::withMessages(['entries' => __('tlar.not_enabled')]);
        }

        $data = Validator::make($input, [
            'entries' => ['nullable', 'array', 'max:80'],
            'entries.*.taught' => ['nullable', 'in:1,0,'],
            'entries.*.time_in' => ['nullable', 'date_format:H:i'],
            'entries.*.time_out' => ['nullable', 'date_format:H:i'],
            'entries.*.assignment_given' => ['nullable', 'in:1,0,'],
        ])->validate();

        $slots = TimetableSlot::acrossSchools()->where('school_class_id', $class->id)->get(['day', 'lesson'])->map(fn ($slot) => $slot->day.'|'.$slot->lesson)->all();
        $saved = 0;

        DB::transaction(function () use ($actor, $class, $data, $slots, &$saved): void {
            app(CurrentSchool::class)->runFor($class->school_id, function () use ($actor, $class, $data, $slots, &$saved): void {
                foreach ($data['entries'] ?? [] as $key => $values) {
                    [$date, $lesson] = array_pad(explode('|', (string) $key, 2), 2, '');
                    $day = Carbon::createFromFormat('Y-m-d', $date);
                    if ($day === false || $day->isAfter(now()->endOfDay()) || ! in_array($day->dayOfWeekIso.'|'.(int) $lesson, $slots, true)) {
                        continue;
                    }

                    $bool = fn (mixed $value) => $value === null || $value === '' ? null : $value === '1';
                    $entry = TlarEntry::query()->where('school_class_id', $class->id)->whereDate('date', $date)->where('lesson', (int) $lesson)->first() ?? new TlarEntry;
                    $entry->forceFill([
                        'school_id' => $class->school_id,
                        'owner_id' => $class->owner_id,
                        'school_class_id' => $class->id,
                        'date' => $date,
                        'lesson' => (int) $lesson,
                        'taught' => $bool($values['taught'] ?? null),
                        'time_in' => ($values['time_in'] ?? '') ?: null,
                        'time_out' => ($values['time_out'] ?? '') ?: null,
                        'assignment_given' => $bool($values['assignment_given'] ?? null),
                        'recorded_by' => $actor->id,
                    ])->save();
                    $saved++;
                }
            });
        });

        Audit::record('tlar.saved', $actor, $class, ['entries' => $saved]);

        return $saved;
    }

    /**
     * @throws AuthorizationException
     */
    public function enable(User $actor, bool $enabled): void
    {
        if (! SaveSchoolDay::allowed($actor)) {
            throw new AuthorizationException;
        }

        $actor->school->forceFill(['tlar_entries_enabled' => $enabled])->save();
        Audit::record('school.tlar_entries', $actor, $actor->school, ['enabled' => $enabled]);
    }
}
