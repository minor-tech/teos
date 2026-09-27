<?php

// app/Models/SbaEvidence.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A photo of learners' work or a scored sheet kept as evidence for an SBA assessment (circular
 * KNEC/GEN/TD/CIR/CBA/2024/001, section 10.0). On the private disk, seen only through TEOS by whoever
 * may see the assessment; never auto-deleted. Changed only by ManageEvidence.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $assessment_id
 * @property int|null $learner_id
 * @property string $path
 * @property int $size
 * @property string|null $caption
 * @property int|null $uploaded_by
 * @property Carbon $created_at
 * @property-read Learner|null $learner
 */
class SbaEvidence extends Model
{
    use BelongsToSchool;

    protected $table = 'sba_evidence';

    /** @var list<string> */
    protected $fillable = [];

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }

    /**
     * @return BelongsTo<Learner, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class)->withoutGlobalScopes();
    }
}
