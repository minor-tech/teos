<?php

// app/Models/AssessmentCriterionLevel.php

namespace App\Models;

use App\Enums\Level;
use Illuminate\Database\Eloquent\Model;

/**
 * A learner's level on one rubric criterion in an assessment scored with a rubric. Changed only by SaveResults.
 *
 * @property int $id
 * @property int $assessment_id
 * @property int $learner_id
 * @property int $rubric_criterion_id
 * @property Level $level
 * @property int|null $updated_by
 */
class AssessmentCriterionLevel extends Model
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
