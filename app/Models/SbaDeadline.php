<?php

// app/Models/SbaDeadline.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A KNEC SBA deadline, published centrally by the super admin (never invented by TEOS).
 * grade/learning_area null = applies to every grade / learning area.
 *
 * @property int $id
 * @property string $title
 * @property int|null $grade
 * @property string|null $learning_area
 * @property Carbon $due_on
 * @property int $required_assessments SBA assessments each learner needs a score in by the deadline
 * @property string|null $notes
 * @property int|null $created_by
 */
class SbaDeadline extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'due_on' => 'date',
            'required_assessments' => 'integer',
        ];
    }

    public function appliesTo(int $grade, string $learningArea): bool
    {
        return ($this->grade === null || $this->grade === $grade)
            && ($this->learning_area === null || mb_strtolower(trim($this->learning_area)) === mb_strtolower(trim($learningArea)));
    }
}
