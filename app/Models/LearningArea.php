<?php

// app/Models/LearningArea.php

namespace App\Models;

use App\Enums\Grade;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A learning area for one grade. Belongs to a school and is shared by everyone there (teachers add
 * it by name or by uploading the template); no owner filter, so colleagues reuse the same list.
 * school_id null = the optional central list kept by the super admin (teos:import-curriculum).
 * created_by (with school admins) may edit or delete it.
 *
 * @property int $id
 * @property int|null $school_id
 * @property Grade $grade
 * @property string $name
 * @property int $sort_order
 * @property int|null $created_by
 * @property-read User|null $creator
 */
class LearningArea extends Model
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
            'sort_order' => 'integer',
        ];
    }

    public function ownerColumn(): ?string
    {
        return null;
    }

    /**
     * Central rows (no school) may be created outside any school context.
     */
    public function allowsNoSchool(): bool
    {
        return true;
    }

    /**
     * The super admin's central list (no school).
     *
     * @return Builder<static>
     */
    public static function central(): Builder
    {
        return static::acrossSchools()->whereNull('school_id');
    }

    /**
     * @return HasMany<Strand, $this>
     */
    public function strands(): HasMany
    {
        return $this->hasMany(Strand::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
