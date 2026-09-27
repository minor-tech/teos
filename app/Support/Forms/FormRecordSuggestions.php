<?php

// app/Support/Forms/FormRecordSuggestions.php

namespace App\Support\Forms;

use App\Models\Learner;
use App\Models\SchoolClass;

/**
 * Suggestions from the classroom records (behaviour, co-curricular, homework). Filled in when those records
 * exist (Sprint F3); until then nothing is suggested from them.
 */
final class FormRecordSuggestions
{
    /**
     * @return array<string, list<string>> "competencies" / "values" => options
     */
    public static function for(Learner $learner, SchoolClass $class): array
    {
        return [];
    }
}
