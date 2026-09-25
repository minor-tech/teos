<?php

// app/Models/AttendanceRegister.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A class's daily register. owner_id is the class's owner (so it moves with a teacher's own class).
 * Changed only by SaveRegister.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $school_class_id
 * @property Carbon $date
 * @property int $marked_by
 * @property Carbon $marked_at
 * @property int|null $updated_by
 * @property-read SchoolClass|null $schoolClass
 * @property-read User|null $markedBy
 */
class AttendanceRegister extends Model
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
            'date' => 'date',
            'marked_at' => 'datetime',
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    /**
     * @return HasMany<AttendanceMark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(AttendanceMark::class);
    }

    /**
     * @return HasMany<AttendanceChange, $this>
     */
    public function changes(): HasMany
    {
        return $this->hasMany(AttendanceChange::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
