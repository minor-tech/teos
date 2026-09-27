<?php

// app/Models/CocurricularMember.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A learner's membership of a co-curricular activity, with a role (member, captain, secretary…).
 *
 * @property int $id
 * @property int $activity_id
 * @property int $learner_id
 * @property string $role
 * @property Carbon|null $joined_on
 * @property Carbon|null $left_on
 * @property-read Learner|null $learner
 * @property-read CocurricularActivity|null $activity
 */
class CocurricularMember extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['joined_on' => 'date', 'left_on' => 'date'];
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
