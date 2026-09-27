<?php

// app/Models/Learner.php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\Grade;
use App\Enums\LearnerStatus;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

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
 * @property string|null $upi Unique Personal Identifier (sensitive: never sent to AI)
 * @property Carbon|null $date_of_birth
 * @property string|null $birth_certificate_number
 * @property string|null $assessment_number KNEC assessment number
 * @property string|null $kpsea_index_number
 * @property Carbon|null $admitted_on
 * @property Grade|null $admitted_grade
 * @property Carbon|null $left_on
 * @property Grade|null $left_grade
 * @property string|null $guardian_name
 * @property string|null $guardian_phone
 * @property-read string $full_name
 * @property-read LearnerClass|null $currentClass
 */
class Learner extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    /** The learner record fields that are sensitive: teachers and school admins only, never sent to AI. */
    public const SENSITIVE = [
        'upi', 'date_of_birth', 'birth_certificate_number', 'assessment_number', 'kpsea_index_number',
        'admitted_on', 'admitted_grade', 'left_on', 'left_grade', 'guardian_name', 'guardian_phone',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'upi' => null, 'date_of_birth' => null, 'birth_certificate_number' => null, 'assessment_number' => null,
        'kpsea_index_number' => null, 'admitted_on' => null, 'admitted_grade' => null, 'left_on' => null,
        'left_grade' => null, 'guardian_name' => null, 'guardian_phone' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'status' => LearnerStatus::class,
            'date_of_birth' => 'date',
            'admitted_on' => 'date',
            'left_on' => 'date',
            'admitted_grade' => Grade::class,
            'left_grade' => Grade::class,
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
