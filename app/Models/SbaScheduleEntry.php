<?php

// app/Models/SbaScheduleEntry.php

namespace App\Models;

use App\Enums\Grade;
use App\Enums\SbaToolType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One SBA tool in KNEC's schedule, published centrally (read from a circular and checked by the super
 * admin, or typed from it). Never invented by TEOS. Changed only by the schedule actions.
 *
 * @property int $id
 * @property int|null $knec_document_id
 * @property string|null $section "12.2"
 * @property int|null $page page of the document it came from
 * @property string $level_label the grade or level as written ("Grade 4", "SNE Intermediate Level")
 * @property list<int> $grades TEOS grades it applies to; none = no TEOS class (SNE levels)
 * @property SbaToolType $tool_type
 * @property list<string> $learning_areas as KNEC names them; none = integrated (the whole class)
 * @property list<string>|null $learner_variants
 * @property Carbon $opens_on
 * @property Carbon $upload_by
 * @property string|null $notes
 * @property int|null $created_by
 * @property-read KnecDocument|null $document
 */
class SbaScheduleEntry extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page' => 'integer',
            'grades' => 'array',
            'tool_type' => SbaToolType::class,
            'learning_areas' => 'array',
            'learner_variants' => 'array',
            'opens_on' => 'date',
            'upload_by' => 'date',
        ];
    }

    /**
     * @return BelongsTo<KnecDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(KnecDocument::class, 'knec_document_id');
    }

    /**
     * @return list<Grade>
     */
    public function gradeList(): array
    {
        return Grade::list($this->grades);
    }

    public function appliesToGrade(Grade $grade): bool
    {
        return in_array($grade->value, array_map('intval', $this->grades ?? []), true);
    }

    /**
     * An integrated assessment for the whole class (no learning areas named).
     */
    public function isWholeClass(): bool
    {
        return ($this->learning_areas ?? []) === [];
    }

    /**
     * The last upload date has passed: history now ("Closed" in lists).
     */
    public function isPast(?Carbon $now = null): bool
    {
        return $this->upload_by->lt(($now ?? now())->copy()->startOfDay());
    }

    /**
     * The school year it belongs to: this year's classes get it.
     */
    public function year(): int
    {
        return $this->opens_on->year;
    }

    /**
     * "Agriculture & Nutrition, Creative Arts & Sports" or "Integrated (the whole class)".
     */
    public function areasText(): string
    {
        return $this->isWholeClass() ? __('knec.schedule.all_areas') : implode(', ', $this->learning_areas);
    }
}
