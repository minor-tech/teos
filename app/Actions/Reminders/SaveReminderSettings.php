<?php

// app/Actions/Reminders/SaveReminderSettings.php

namespace App\Actions\Reminders;

use App\Enums\ReminderType;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * A teacher's own reminder choices: which reminders, how early before a lesson, when the attendance
 * reminder and the morning email come, quiet hours, and the email address for the summary.
 */
class SaveReminderSettings
{
    public const LESSON_MINUTES = [5, 10, 15, 20, 30];

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $input): void
    {
        $rules = [
            'next_lesson_minutes' => ['required', 'integer', 'in:'.implode(',', self::LESSON_MINUTES)],
            'attendance_time' => ['required', 'date_format:H:i'],
            'morning_summary_time' => ['required', 'date_format:H:i'],
            'quiet_start' => ['required', 'date_format:H:i'],
            'quiet_end' => ['required', 'date_format:H:i'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
        ];
        foreach (ReminderType::cases() as $type) {
            $rules[$type->value] = ['nullable', 'boolean'];
        }

        $data = Validator::make($input, $rules)->validate();

        $settings = [
            'next_lesson_minutes' => (int) $data['next_lesson_minutes'],
            'attendance_time' => $data['attendance_time'],
            'morning_summary_time' => $data['morning_summary_time'],
            'quiet_start' => $data['quiet_start'],
            'quiet_end' => $data['quiet_end'],
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
        ];
        foreach (ReminderType::cases() as $type) {
            $settings[$type->value] = (bool) ($data[$type->value] ?? false);
        }

        $user->forceFill(['reminder_settings' => $settings])->save();
    }
}
