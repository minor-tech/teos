<?php

// app/Support/Assessment/LevelScale.php

namespace App\Support\Assessment;

use App\Enums\Grade;
use App\Enums\Level;
use App\Models\School;

/**
 * The performance-level scale a grade uses (config('teos.assessment.scales')). PP1 to Grade 6 use
 * the 4-level scale of the KNEC CBA Framework (2021), section 5.2.3: Exceeding Expectation (Level 4),
 * Meeting Expectation (Level 3), Approaching Expectation (Level 2), Below Expectation (Level 1).
 * Grades 7–9 use the school's choice; only the 4-level scale exists so far (an 8-level one needs its
 * official descriptors first). The marks-to-level ranges are separate (LevelMapping, still SAMPLE).
 */
final readonly class LevelScale
{
    /**
     * @param  list<Level>  $levels  highest first
     * @param  array{document: string, section: string, page: int, reference: string|null}  $source
     */
    public function __construct(public string $key, public array $levels, public array $source) {}

    public static function forGrade(Grade $grade, ?School $school = null): self
    {
        $key = (string) config('teos.assessment.bands.'.$grade->band()->value, 'four');

        if ($key === 'school') {
            $key = (string) ($school?->assessment_settings['junior_scale'] ?? 'four');
        }

        return self::named($key);
    }

    public static function named(string $key): self
    {
        /** @var array{source: array{document: string, section: string, page: int, reference: string|null}}|null $scale */
        $scale = config('teos.assessment.scales.'.$key) ?? config('teos.assessment.scales.four');

        return new self(
            key: config('teos.assessment.scales.'.$key) !== null ? $key : 'four',
            levels: Level::cases(),
            source: $scale['source'],
        );
    }

    /**
     * "Level 3", as the framework numbers it.
     */
    public static function number(Level $level): string
    {
        return __('assessments.level_number', ['number' => $level->points()]);
    }

    /**
     * What a keying sheet or badge shows for a level: "3 ME".
     */
    public static function short(Level $level): string
    {
        return $level->points().' '.$level->value;
    }
}
