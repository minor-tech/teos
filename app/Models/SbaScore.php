<?php

// app/Models/SbaScore.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One learner's score on one criterion of the SBA tool an assessment is run from. Belongs to the assessment's
 * school through the assessment, like assessment marks. Changed only by the SBA scoring action.
 *
 * @property int $id
 * @property int $assessment_id
 * @property int $learner_id
 * @property int $sba_tool_criterion_id
 * @property int $marks
 * @property string|null $level the band chosen (bands method), or the level a checklist total falls in
 * @property list<int>|null $checked positions of the checklist items observed
 * @property bool $not_done the learner didn't do it: marks 0, shown as "not done"
 * @property int|null $updated_by
 */
class SbaScore extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['marks' => 'integer', 'checked' => 'array', 'not_done' => 'boolean'];
    }
}
