<?php

// app/Models/LearningAreaLink.php

namespace App\Models;

use App\Enums\Grade;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A school's own learning area for a name KNEC uses, in one grade, set once by a teacher (shared by the
 * school). learning_area_id null = the school doesn't teach it. Changed only by LinkLearningAreas.
 *
 * @property int $id
 * @property int $school_id
 * @property Grade $grade
 * @property string $name_key App\Support\Knec\LearningAreaMatcher::key() of KNEC's name
 * @property int|null $learning_area_id
 * @property int|null $created_by
 */
class LearningAreaLink extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => Grade::class,
        ];
    }

    public function ownerColumn(): ?string
    {
        return null;
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class)->withoutGlobalScopes();
    }
}
