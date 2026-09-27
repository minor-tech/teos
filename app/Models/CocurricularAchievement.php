<?php

// app/Models/CocurricularAchievement.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An achievement in a co-curricular activity (a learner's, or the team's when learner_id is empty), with its level:
 * school, zone, sub-county, county or national.
 *
 * @property int $id
 * @property int $activity_id
 * @property int|null $learner_id
 * @property string $title
 * @property string $level
 * @property Carbon $achieved_on
 * @property int|null $created_by
 * @property-read Learner|null $learner
 * @property-read CocurricularActivity|null $activity
 */
class CocurricularAchievement extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['achieved_on' => 'date'];
    }

    /**
     * @return BelongsTo<Learner, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<CocurricularActivity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(CocurricularActivity::class, 'activity_id')->withoutGlobalScopes();
    }
}
