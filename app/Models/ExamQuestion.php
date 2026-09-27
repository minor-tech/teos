<?php

// app/Models/ExamQuestion.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One question of an exam in the performance tracker: its number ("1", "4b"), marks, a short description and the
 * strand/sub-strand of the teacher's curriculum it tests.
 *
 * @property int $id
 * @property int $exam_analysis_id
 * @property int $sort_order
 * @property string $number
 * @property float $marks
 * @property string|null $text
 * @property int|null $strand_id
 * @property int|null $sub_strand_id
 * @property-read Strand|null $strand
 * @property-read SubStrand|null $subStrand
 */
class ExamQuestion extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['marks' => 'float', 'sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<Strand, $this>
     */
    public function strand(): BelongsTo
    {
        return $this->belongsTo(Strand::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<SubStrand, $this>
     */
    public function subStrand(): BelongsTo
    {
        return $this->belongsTo(SubStrand::class)->withoutGlobalScopes();
    }
}
