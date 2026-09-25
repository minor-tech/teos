<?php

// app/Models/SubStrand.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A sub-strand, numbered as KICD writes it ("1.1").
 *
 * @property int $id
 * @property int $strand_id
 * @property string $number
 * @property string $name
 * @property int $sort_order
 * @property int|null $created_by
 */
class SubStrand extends Model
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
     * @return BelongsTo<Strand, $this>
     */
    public function strand(): BelongsTo
    {
        return $this->belongsTo(Strand::class);
    }
}
