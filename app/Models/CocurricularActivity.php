<?php

// app/Models/CocurricularActivity.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A club, sport, society or event of the school, with members and achievements. A school record: every teacher
 * of the school sees it. Changed only by ManageCocurricular.
 *
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property string $kind club | sport | society | event
 * @property int|null $created_by
 */
class CocurricularActivity extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    public function ownerColumn(): ?string
    {
        return null;
    }

    /**
     * @return HasMany<CocurricularMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(CocurricularMember::class, 'activity_id');
    }

    /**
     * @return HasMany<CocurricularAchievement, $this>
     */
    public function achievements(): HasMany
    {
        return $this->hasMany(CocurricularAchievement::class, 'activity_id');
    }
}
