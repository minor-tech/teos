<?php

// app/Models/LessonNote.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lesson notes a teacher generated with AI from their curriculum (and optional material) and edits. A teacher
 * record, private to its owner unless shared with colleagues in the same school. "AI-drafted" until the teacher
 * saves an edit. Changed only by ManageLessonNotes and the GenerateLessonNotes job.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int|null $school_class_id
 * @property int|null $learning_area_id
 * @property int|null $strand_id
 * @property int|null $sub_strand_id
 * @property string $topic
 * @property array<string, mixed> $preferences
 * @property string|null $content sanitised HTML (LessonNoteHtml)
 * @property string $status generating | ready | failed
 * @property bool $ai_drafted
 * @property bool $from_material
 * @property list<string>|null $material_paths private files, deleted after 7 days at most
 * @property list<string>|null $material_names
 * @property Carbon|null $materials_deleted_at
 * @property bool $shared
 * @property string|null $error
 * @property Carbon $updated_at
 * @property-read User|null $owner
 * @property-read LearningArea|null $learningArea
 * @property-read Strand|null $strand
 * @property-read SubStrand|null $subStrand
 * @property-read SchoolClass|null $schoolClass
 */
class LessonNote extends Model
{
    use BelongsToSchool;

    public const GENERATING = 'generating';

    public const READY = 'ready';

    public const FAILED = 'failed';

    /** @var list<string> */
    protected $fillable = [];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => self::GENERATING, 'ai_drafted' => true, 'from_material' => false, 'shared' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'preferences' => 'array',
            'ai_drafted' => 'boolean',
            'from_material' => 'boolean',
            'material_paths' => 'array',
            'material_names' => 'array',
            'materials_deleted_at' => 'datetime',
            'shared' => 'boolean',
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<Strand, $this>
     */
    public function strand(): BelongsTo
    {
        return $this->belongsTo(Strand::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<SubStrand, $this>
     */
    public function subStrand(): BelongsTo
    {
        return $this->belongsTo(SubStrand::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class)->withoutGlobalScopes();
    }

    /**
     * The owner sees and changes it; colleagues in the same school see it (read only) once it is shared.
     */
    public function visibleTo(User $user): bool
    {
        return $user->school_id === $this->school_id && ($this->owner_id === $user->id || ($this->shared && $this->status === self::READY));
    }
}
