<?php

// app/Models/TeachingAssignment.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A teacher teaches a learning area in a class. One teacher per learning area per class.
 * owner_id is the class's owner (the teacher in teacher mode, a school admin in a claimed school).
 * Changed only by SaveAssignments / RemoveAssignment.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $teacher_id
 * @property int $school_class_id
 * @property int $learning_area_id
 * @property-read User|null $teacher
 * @property-read SchoolClass|null $schoolClass
 * @property-read LearningArea|null $learningArea
 */
class TeachingAssignment extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class);
    }
}
