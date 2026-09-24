<?php

// app/Enums/SchoolPlan.php

namespace App\Enums;

/**
 * The school's own plan. Teacher plans belong to teachers, not schools.
 * More values arrive with billing (Sprints 3.3 and 4.5).
 */
enum SchoolPlan: string
{
    case None = 'none';
    case School = 'school';

    public function label(): string
    {
        return __('schools.plan.'.$this->value);
    }
}
