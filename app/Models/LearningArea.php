<?php

// app/Models/LearningArea.php

namespace App\Models;

use App\Enums\Grade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A learning area for one grade (national list, not school-owned). Loaded by teos:import-curriculum,
 * corrected on the console. Changed only by ImportCurriculum / ManageCurriculum.
 *
 * @property int $id
 * @property Grade $grade
 * @property string $name
 * @property int $sort_order
 */
class LearningArea extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => Grade::class,
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Strand, $this>
     */
    public function strands(): HasMany
    {
        return $this->hasMany(Strand::class)->orderBy('sort_order')->orderBy('id');
    }
}
