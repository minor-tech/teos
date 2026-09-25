<?php

// app/Models/SchoolClass.php

namespace App\Models;

use App\Enums\Grade;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A class: grade + optional stream + year ("Grade 7 East, 2026"). Called SchoolClass because
 * "Class" is reserved in PHP. owner_id is the teacher who made it: private to them in teacher mode
 * (a teacher record that moves with them), a school class in a claimed school.
 * Changed only by SaveClass / DeleteClass.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $year
 * @property Grade $grade
 * @property int|null $stream_id
 * @property int|null $class_teacher_id
 * @property-read string $name
 * @property-read Stream|null $stream
 * @property-read User|null $classTeacher
 */
class SchoolClass extends Model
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
            'year' => 'integer',
            'grade' => Grade::class,
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    /**
     * @return BelongsTo<Stream, $this>
     */
    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'class_teacher_id');
    }

    /**
     * Learners placed in this class (one row per learner for the class's year).
     *
     * @return HasMany<LearnerClass, $this>
     */
    public function learnerClasses(): HasMany
    {
        return $this->hasMany(LearnerClass::class);
    }

    /**
     * Who teaches which learning area in this class.
     *
     * @return HasMany<TeachingAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * "Grade 7 East" or "Grade 8" (single stream). Needs the stream relation loaded.
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::make(get: fn (): string => trim($this->grade->label().' '.($this->stream?->name ?? '')));
    }
}
