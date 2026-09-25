<?php

// app/Models/TimetableSlot.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One lesson in a teacher's own timetable: on this day, in this lesson, this class and learning area.
 * teacher_id is the owner: a teacher record that moves with them. Changed only by SaveTimetableDay.
 *
 * @property int $id
 * @property int $school_id
 * @property int $teacher_id
 * @property int $day 1 = Monday ... 6 = Saturday
 * @property int $lesson
 * @property int $school_class_id
 * @property int $learning_area_id
 * @property-read SchoolClass|null $schoolClass
 * @property-read LearningArea|null $learningArea
 */
class TimetableSlot extends Model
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
            'day' => 'integer',
            'lesson' => 'integer',
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'teacher_id';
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
        return $this->belongsTo(SchoolClass::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class)->withoutGlobalScopes();
    }

    /**
     * "Grade 7 East · Mathematics". Needs schoolClass.stream and learningArea loaded.
     */
    public function label(): string
    {
        return __('timetable.slot', ['class' => $this->schoolClass?->name ?? '?', 'area' => $this->learningArea?->name ?? '?']);
    }
}
