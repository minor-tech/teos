<?php

// app/Models/ExamAnalysis.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An exam in the performance tracker: the questions (read from the paper by AI and confirmed by the teacher, or
 * typed), marks per question, the linked assessment (the totals), the teacher's "below" threshold, and AI insights
 * written from the metrics and learner codes. owner_id is the class's owner (a teacher record). Changed only by
 * ManageExamAnalyses and its jobs.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $school_class_id
 * @property int $learning_area_id
 * @property int|null $assessment_id
 * @property string $name
 * @property Carbon $assessed_on
 * @property string $status extracting | review | ready | failed
 * @property list<string>|null $paper_paths
 * @property list<string>|null $scheme_paths
 * @property Carbon|null $papers_deleted_at
 * @property array<string, mixed>|null $extracted questions read by AI, waiting for review
 * @property int $threshold_percent
 * @property array<string, mixed>|null $insights
 * @property string|null $insights_status drafting | ready | failed
 * @property string|null $error
 * @property int|null $created_by
 * @property-read SchoolClass|null $schoolClass
 * @property-read LearningArea|null $learningArea
 * @property-read Assessment|null $assessment
 * @property-read Collection<int, ExamQuestion> $questions
 */
class ExamAnalysis extends Model
{
    use BelongsToSchool;

    public const EXTRACTING = 'extracting';

    public const REVIEW = 'review';

    public const READY = 'ready';

    public const FAILED = 'failed';

    /** @var list<string> */
    protected $fillable = [];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => self::EXTRACTING, 'threshold_percent' => 50];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assessed_on' => 'date',
            'paper_paths' => 'array',
            'scheme_paths' => 'array',
            'papers_deleted_at' => 'datetime',
            'extracted' => 'array',
            'threshold_percent' => 'integer',
            'insights' => 'array',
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
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class)->withoutGlobalScopes();
    }

    /**
     * @return HasMany<ExamQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function totalMarks(): float
    {
        return (float) $this->questions->sum('marks');
    }
}
