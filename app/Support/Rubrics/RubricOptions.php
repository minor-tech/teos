<?php

// app/Support/Rubrics/RubricOptions.php

namespace App\Support\Rubrics;

use App\Actions\Rubrics\ManageRubrics;
use App\Models\Rubric;
use App\Models\User;

/**
 * The rubrics a teacher can score an assessment with: the school's ready rubrics (the starters are added the
 * first time they're needed).
 */
final class RubricOptions
{
    /**
     * @return array<int, string> rubric id => name
     */
    public static function ready(User $user): array
    {
        if ($user->school_id === null) {
            return [];
        }

        ManageRubrics::ensureStarters((int) $user->school_id);

        return Rubric::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where('status', 'ready')
            ->whereHas('criteria')
            ->orderBy('name')
            ->limit(100)
            ->pluck('name', 'id')
            ->all();
    }
}
