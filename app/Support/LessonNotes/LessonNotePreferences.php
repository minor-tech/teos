<?php

// app/Support/LessonNotes/LessonNotePreferences.php

namespace App\Support\LessonNotes;

use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * How a teacher likes their lesson notes, remembered per teacher: summary or detailed, language for learners or
 * for the teacher's reference, examples, learner activities, questions with answers, and length.
 */
final class LessonNotePreferences
{
    public const STYLES = ['summary', 'detailed'];

    public const LANGUAGES = ['learners', 'teacher'];

    public const LENGTHS = ['short', 'medium', 'long'];

    /**
     * @return array{style: string, language: string, examples: bool, activities: bool, questions: bool, length: string}
     */
    public static function defaults(): array
    {
        return ['style' => 'detailed', 'language' => 'learners', 'examples' => true, 'activities' => true, 'questions' => true, 'length' => 'medium'];
    }

    /**
     * @return array{style: string, language: string, examples: bool, activities: bool, questions: bool, length: string}
     */
    public static function for(User $user): array
    {
        return self::clean((array) ($user->lesson_note_preferences ?? []));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'preferences.style' => ['required', Rule::in(self::STYLES)],
            'preferences.language' => ['required', Rule::in(self::LANGUAGES)],
            'preferences.examples' => ['nullable', 'boolean'],
            'preferences.activities' => ['nullable', 'boolean'],
            'preferences.questions' => ['nullable', 'boolean'],
            'preferences.length' => ['required', Rule::in(self::LENGTHS)],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{style: string, language: string, examples: bool, activities: bool, questions: bool, length: string}
     */
    public static function clean(array $input): array
    {
        $defaults = self::defaults();

        return [
            'style' => in_array($input['style'] ?? null, self::STYLES, true) ? $input['style'] : $defaults['style'],
            'language' => in_array($input['language'] ?? null, self::LANGUAGES, true) ? $input['language'] : $defaults['language'],
            'examples' => (bool) ($input['examples'] ?? $defaults['examples']),
            'activities' => (bool) ($input['activities'] ?? $defaults['activities']),
            'questions' => (bool) ($input['questions'] ?? $defaults['questions']),
            'length' => in_array($input['length'] ?? null, self::LENGTHS, true) ? $input['length'] : $defaults['length'],
        ];
    }
}
