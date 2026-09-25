<?php

// app/Models/Learner.php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\LearnerStatus;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A learner. owner_id is the teacher who added them: private to them in teacher mode (a teacher
 * record that moves with them), a school learner in a claimed school.
 * Changed only by SaveLearner / DeleteLearner.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property string $admission_number
 * @property string $first_name
 * @property string|null $middle_name
 * @property string $last_name
 * @property Gender $gender
 * @property LearnerStatus $status
 * @property-read string $full_name
 * @property-read LearnerClass|null $currentClass
 */
class Learner extends Model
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
            'gender' => Gender::class,
            'status' => LearnerStatus::class,
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    /**
     * Class history, one row per year.
     *
     * @return HasMany<LearnerClass, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(LearnerClass::class);
    }

    /**
     * The class of the latest year.
     *
     * @return HasOne<LearnerClass, $this>
     */
    public function currentClass(): HasOne
    {
        return $this->hasOne(LearnerClass::class)->ofMany('year', 'max');
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(get: fn (): string => implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }
}
