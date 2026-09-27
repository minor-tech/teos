<?php

// app/Models/AttendanceBook.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A register, like the paper book: one class and one learning area, kept by the teacher who teaches
 * it. No learning area = the class teacher's "Class register" (the daily roll). Made on the first save
 * (App\Actions\Attendance\SaveRegister); its marked days are AttendanceRegister rows. owner_id is the
 * class's owner, so it moves with a teacher's own class.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $school_class_id
 * @property int|null $learning_area_id
 * @property-read SchoolClass|null $schoolClass
 * @property-read LearningArea|null $learningArea
 */
class AttendanceBook extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    public function isClassRegister(): bool
    {
        return $this->learning_area_id === null;
    }

    /**
     * The register for a class and learning area (null = the Class register), if it has been started.
     */
    public static function lookup(SchoolClass $class, ?LearningArea $area): ?self
    {
        return self::acrossSchools()
            ->where('school_class_id', $class->id)
            ->when($area, fn ($query) => $query->where('learning_area_id', $area->id), fn ($query) => $query->whereNull('learning_area_id'))
            ->first();
    }

    /**
     * @return HasMany<AttendanceRegister, $this>
     */
    public function days(): HasMany
    {
        return $this->hasMany(AttendanceRegister::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class)->withoutGlobalScopes();
    }
}
