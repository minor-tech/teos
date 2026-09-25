<?php

// app/Enums/AssessmentType.php

namespace App\Enums;

/**
 * What kind of assessment it is. SBA ones feed the SBA tracker and the KNEC keying sheet.
 */
enum AssessmentType: string
{
    case Exam = 'exam';
    case Cat = 'cat';
    case Sba = 'sba';
    case Project = 'project';

    public function label(): string
    {
        return __('assessments.types.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(array_map(fn (self $type) => $type->value, self::cases()), array_map(fn (self $type) => $type->label(), self::cases()));
    }
}
