<?php

// app/Models/AssessmentLevel.php

namespace App\Models;

use App\Enums\Level;
use Illuminate\Database\Eloquent\Model;

/**
 * A learner's level for one sub-strand in a rubric assessment. Reached only through its assessment.
 *
 * @property int $id
 * @property int $assessment_id
 * @property int $learner_id
 * @property int $sub_strand_id
 * @property Level $level
 * @property int|null $updated_by
 */
class AssessmentLevel extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['level' => Level::class];
    }
}
