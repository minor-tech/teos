<?php

// app/Enums/KnecDocumentType.php

namespace App\Enums;

/**
 * What a KNEC document is. Only circulars carry an SBA schedule to extract.
 */
enum KnecDocumentType: string
{
    case Framework = 'framework';
    case Circular = 'circular';
    case AssessmentTool = 'assessment_tool';
    case Guideline = 'guideline';
    case Other = 'other';

    public function label(): string
    {
        return __('knec.types.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(array_map(fn (self $type) => $type->value, self::cases()), array_map(fn (self $type) => $type->label(), self::cases()));
    }
}
