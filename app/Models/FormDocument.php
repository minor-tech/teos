<?php

// app/Models/FormDocument.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A form prepared for a learner (a certificate, a termly report) or a class (a TLAR week). A draft can be
 * changed; an issued form is locked (issue number and date); a correction is a new version that supersedes it
 * and records who and why. data: auto (the values printed, snapshotted at issue), input, ticks, ai (drafts with
 * whether the teacher approved them). owner_id follows the class's owner (a teacher record).
 * Changed only by the form actions.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property string $form_key
 * @property int|null $learner_id
 * @property int|null $school_class_id
 * @property int|null $term_id
 * @property int $year
 * @property string $status draft | issued | superseded
 * @property int $version
 * @property string|null $issue_number
 * @property Carbon|null $issued_at
 * @property int|null $issued_by
 * @property int|null $prepared_by
 * @property int|null $supersedes_id
 * @property string|null $correction_reason
 * @property array<string, mixed> $data
 * @property-read Learner|null $learner
 * @property-read SchoolClass|null $schoolClass
 */
class FormDocument extends Model
{
    use BelongsToSchool;

    public const DRAFT = 'draft';

    public const ISSUED = 'issued';

    public const SUPERSEDED = 'superseded';

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'version' => 'integer',
            'issued_at' => 'datetime',
            'data' => 'array',
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    public function definition(): FormDefinition
    {
        return FormCatalog::find($this->form_key) ?? throw new \RuntimeException("Unknown form [{$this->form_key}].");
    }

    public function isLocked(): bool
    {
        return $this->status !== self::DRAFT;
    }

    /**
     * @return BelongsTo<Learner, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class)->withoutGlobalScopes();
    }

    /**
     * A value from data: data.auto.x, data.input.x, data.ticks.x (list), data.ai.x.text.
     */
    public function value(string $group, string $key, mixed $default = null): mixed
    {
        return data_get($this->data, $group.'.'.$key, $default);
    }
}
