<?php

// app/Models/BehaviourEntry.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A behaviour note about a learner (positive or a concern). Restricted: seen only by its author, the learner's
 * class teacher and school admins (RecordAccess). author_id is the owner (a teacher record).
 * Changed only by ManageBehaviour.
 *
 * @property int $id
 * @property int $school_id
 * @property int $author_id
 * @property int $learner_id
 * @property int|null $school_class_id
 * @property string $kind positive | concern
 * @property string $category
 * @property string $note
 * @property string|null $action_taken
 * @property string|null $value a national value key (forms.values)
 * @property Carbon $happened_on
 * @property-read Learner|null $learner
 * @property-read User|null $author
 */
class BehaviourEntry extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['happened_on' => 'date'];
    }

    public function ownerColumn(): ?string
    {
        return 'author_id';
    }

    /**
     * @return BelongsTo<Learner, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
