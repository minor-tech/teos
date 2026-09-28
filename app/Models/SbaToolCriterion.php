<?php

// app/Models/SbaToolCriterion.php

namespace App\Models;

use App\Enums\SbaCriterionMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One scoring item of an SBA tool, numbered straight through the tool like the score sheet's columns.
 *
 * bands: list of {level, min, max, descriptor}; for a checklist, the level bands its total is read with (optional).
 * items: checklist {skill, descriptor, marks, number} or points {points, descriptor}.
 *
 * @property int $id
 * @property int $sba_tool_id
 * @property int $sba_tool_task_id
 * @property int $number
 * @property string $name
 * @property int $max_marks
 * @property SbaCriterionMethod $method
 * @property list<array{level: string, min: int, max: int, descriptor: string|null}>|null $bands
 * @property list<array<string, mixed>>|null $items
 * @property int|null $page
 * @property int $sort_order
 */
class SbaToolCriterion extends Model
{
    protected $table = 'sba_tool_criteria';

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'max_marks' => 'integer',
            'method' => SbaCriterionMethod::class,
            'bands' => 'array',
            'items' => 'array',
            'page' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SbaToolTask, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(SbaToolTask::class, 'sba_tool_task_id');
    }

    /**
     * The criterion as plain data (see App\Support\Sba\ToolData), for scoring.
     *
     * @return array<string, mixed>
     */
    public function toData(): array
    {
        return [
            'number' => $this->number,
            'name' => $this->name,
            'max_marks' => $this->max_marks,
            'method' => $this->method->value,
            'bands' => $this->bands,
            'items' => $this->items,
        ];
    }
}
