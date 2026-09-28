<?php

// app/Enums/SbaCriterionMethod.php

namespace App\Enums;

/**
 * How a criterion of a KNEC SBA tool is scored, as the tool itself does it.
 *
 * Bands: a descriptor and a mark range for each level (Execution skill: EE 7–8, ME 5–6, AE 3–4, BE 1–2).
 * Checklist: listed skills worth marks each; the score is the sum of the skills observed.
 * Points: a descriptor for each point value (2 = relevant problem, 1 = not relevant, 0 = none).
 */
enum SbaCriterionMethod: string
{
    case Bands = 'bands';
    case Checklist = 'checklist';
    case Points = 'points';

    public function label(): string
    {
        return __('sba_tools.methods.'.$this->value);
    }
}
