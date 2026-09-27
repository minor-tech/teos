<?php

// app/Support/Forms/FormRecordFacts.php

namespace App\Support\Forms;

use App\Models\Learner;
use App\Models\SchoolClass;

/**
 * Facts from the classroom records for AI drafts (co-curricular, behaviour by category, homework completion).
 * Filled in by Sprint F3; never names or personal details.
 */
final class FormRecordFacts
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Learner $learner, SchoolClass $class, int $year): array
    {
        return [];
    }
}
