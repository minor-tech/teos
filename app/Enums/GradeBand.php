<?php

// app/Enums/GradeBand.php

namespace App\Enums;

/**
 * The CBE levels of schooling. The performance-level scale is chosen per band (App\Support\Assessment\LevelScale).
 */
enum GradeBand: string
{
    case PrePrimary = 'pre_primary';
    case LowerPrimary = 'lower_primary';
    case UpperPrimary = 'upper_primary';
    case JuniorSchool = 'junior_school';

    public function label(): string
    {
        return __('classes.bands.'.$this->value);
    }

    /**
     * @return list<Grade>
     */
    public function grades(): array
    {
        return array_values(array_filter(Grade::cases(), fn (Grade $grade) => $grade->band() === $this));
    }
}
