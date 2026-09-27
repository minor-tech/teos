<?php

// app/Enums/Scoring.php

namespace App\Enums;

/**
 * How an assessment is scored: a mark out of X per learner, or a rubric level per sub-strand.
 */
enum Scoring: string
{
    case Marks = 'marks';
    case Rubric = 'rubric';
    // A rubric from the Rubrics library: a level per learner per criterion (Phase F).
    case Criteria = 'criteria';

    public function label(): string
    {
        return __('assessments.scoring.'.$this->value);
    }
}
