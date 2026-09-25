<?php

// app/Models/Strand.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A strand of a learning area, numbered as KICD writes it ("1.0").
 *
 * @property int $id
 * @property int $learning_area_id
 * @property string $number
 * @property string $name
 * @property int $sort_order
 * @property int|null $created_by
 */
class Strand extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class);
    }

    /**
     * @return HasMany<SubStrand, $this>
     */
    public function subStrands(): HasMany
    {
        return $this->hasMany(SubStrand::class)->orderBy('sort_order')->orderBy('id');
    }
}
