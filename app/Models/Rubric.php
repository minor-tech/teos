<?php

// app/Models/Rubric.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A school's rubric: criteria x the 4 KNEC performance levels, a descriptor in every cell. Starter rubrics are
 * TEOS templates aligned to the KNEC CBA Framework; AI-drafted ones stay drafts until reviewed. Only "ready"
 * rubrics score assessments. A school record. Changed only by ManageRubrics.
 *
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property string|null $task
 * @property string $source starter | custom | ai
 * @property string|null $starter_key
 * @property string $status drafting | draft | ready
 * @property string|null $error
 * @property int|null $created_by
 * @property-read Collection<int, RubricCriterion> $criteria
 */
class Rubric extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    public function ownerColumn(): ?string
    {
        return null;
    }

    /**
     * @return HasMany<RubricCriterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(RubricCriterion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }
}
