<?php

// app/Models/SbaToolTask.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A task of an SBA tool, as the tool words it: what is expected, materials, options with numbered steps, and
 * whether learners work alone or in groups (and the group size).
 *
 * @property int $id
 * @property int $sba_tool_id
 * @property int $sba_tool_part_id
 * @property string|null $number "9"
 * @property string $title
 * @property int|null $marks
 * @property string|null $expectation
 * @property list<string>|null $materials
 * @property list<array{title: string, steps: list<string>}>|null $options "choose only ONE option"
 * @property string $grouping individual or group
 * @property int|null $group_min
 * @property int|null $group_max
 * @property list<string>|null $instructions
 * @property int $sort_order
 */
class SbaToolTask extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'marks' => 'integer',
            'materials' => 'array',
            'options' => 'array',
            'group_min' => 'integer',
            'group_max' => 'integer',
            'instructions' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SbaToolPart, $this>
     */
    public function part(): BelongsTo
    {
        return $this->belongsTo(SbaToolPart::class, 'sba_tool_part_id');
    }

    /**
     * @return HasMany<SbaToolCriterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(SbaToolCriterion::class)->orderBy('number');
    }

    public function isGroupWork(): bool
    {
        return $this->grouping === 'group';
    }
}
