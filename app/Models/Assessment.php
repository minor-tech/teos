<?php

// app/Models/Assessment.php

namespace App\Models;

use App\Enums\AssessmentType;
use App\Enums\Scoring;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An assessment for one class and learning area. owner_id is the class's owner (a teacher record
 * that moves with a teacher's own class). Changed only by the assessment actions.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $created_by
 * @property int $school_class_id
 * @property int $learning_area_id
 * @property int|null $term_id
 * @property int|null $sba_schedule_entry_id the KNEC SBA schedule entry these are the scores for
 * @property int|null $sba_tool_id the published KNEC SBA tool it is run from (scored with sba_scores)
 * @property string $name
 * @property AssessmentType $type
 * @property Scoring $scoring
 * @property int|null $out_of
 * @property int|null $rubric_id the library rubric it is scored with (scoring "criteria")
 * @property Carbon $assessed_on
 * @property-read SchoolClass|null $schoolClass
 * @property-read LearningArea|null $learningArea
 */
class Assessment extends Model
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
            'type' => AssessmentType::class,
            'scoring' => Scoring::class,
            'out_of' => 'integer',
            'rubric_id' => 'integer',
            'sba_tool_id' => 'integer',
            'assessed_on' => 'date',
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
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
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return BelongsToMany<SubStrand, $this>
     */
    public function subStrands(): BelongsToMany
    {
        return $this->belongsToMany(SubStrand::class, 'assessment_sub_strands')->orderBy('sub_strands.sort_order')->orderBy('sub_strands.id');
    }

    /**
     * @return BelongsTo<Rubric, $this>
     */
    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<SbaTool, $this>
     */
    public function sbaTool(): BelongsTo
    {
        return $this->belongsTo(SbaTool::class);
    }

    /**
     * @return HasMany<SbaScore, $this>
     */
    public function sbaScores(): HasMany
    {
        return $this->hasMany(SbaScore::class);
    }

    /**
     * @return HasMany<AssessmentCriterionLevel, $this>
     */
    public function criterionLevels(): HasMany
    {
        return $this->hasMany(AssessmentCriterionLevel::class);
    }

    /**
     * @return HasMany<AssessmentMark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(AssessmentMark::class);
    }

    /**
     * @return HasMany<AssessmentLevel, $this>
     */
    public function levels(): HasMany
    {
        return $this->hasMany(AssessmentLevel::class);
    }

    /**
     * "Grade 7 East · Mathematics". Needs schoolClass.stream and learningArea loaded.
     */
    public function subject(): string
    {
        return __('timetable.slot', ['class' => $this->schoolClass?->name ?? '?', 'area' => $this->learningArea?->name ?? '?']);
    }
}
