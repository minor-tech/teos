<?php

// app/Models/AssessmentMark.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A learner's mark in a marks assessment. Reached only through its assessment (which carries the school).
 *
 * @property int $id
 * @property int $assessment_id
 * @property int $learner_id
 * @property string|null $mark decimal as text ("45.50")
 * @property bool $absent
 * @property int|null $updated_by
 */
class AssessmentMark extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['absent' => 'boolean'];
    }
}
