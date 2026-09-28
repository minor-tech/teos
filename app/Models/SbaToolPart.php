<?php

// app/Models/SbaToolPart.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Part I, II, III… of an SBA tool: its marks, its own range table if the tool gives one, and instructions to the teacher.
 *
 * @property int $id
 * @property int $sba_tool_id
 * @property string|null $number "II"
 * @property string $title "Music"
 * @property int $marks
 * @property list<array{level: string, min: int, max: int}>|null $ranges part total => level
 * @property list<string>|null $instructions
 * @property int $sort_order
 */
class SbaToolPart extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['marks' => 'integer', 'ranges' => 'array', 'instructions' => 'array', 'sort_order' => 'integer'];
    }

    /**
     * @return HasMany<SbaToolTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(SbaToolTask::class)->orderBy('sort_order');
    }
}
