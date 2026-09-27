<?php

// app/Models/Homework.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Homework for a class and learning area. Only the learners who did NOT submit are recorded (misses); everyone
 * else counts as submitted once the teacher has checked it. owner_id follows the class's owner (a teacher record).
 * Changed only by ManageHomework.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $school_class_id
 * @property int $learning_area_id
 * @property string $title
 * @property Carbon $set_on
 * @property Carbon $due_on
 * @property bool $checked whether submissions were checked (misses recorded)
 * @property int|null $created_by
 * @property-read SchoolClass|null $schoolClass
 * @property-read LearningArea|null $learningArea
 */
class Homework extends Model
{
    use BelongsToSchool;

    protected $table = 'homework';

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['set_on' => 'date', 'due_on' => 'date', 'checked' => 'boolean'];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    /**
     * @return HasMany<HomeworkMiss, $this>
     */
    public function misses(): HasMany
    {
        return $this->hasMany(HomeworkMiss::class);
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
