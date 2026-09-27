<?php

// app/Models/ExamQuestionMark.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A learner's mark on one exam question. The learner's total goes to the exam's assessment (SaveQuestionMarks).
 *
 * @property int $id
 * @property int $exam_question_id
 * @property int $learner_id
 * @property float $mark
 */
class ExamQuestionMark extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['mark' => 'float'];
    }
}
