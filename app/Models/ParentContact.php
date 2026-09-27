<?php

// app/Models/ParentContact.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A contact with a learner's parent or guardian. A follow-up date makes a planner task for the author.
 * Restricted like behaviour notes (RecordAccess). Changed only by ManageParentContacts.
 *
 * @property int $id
 * @property int $school_id
 * @property int $author_id
 * @property int $learner_id
 * @property int|null $school_class_id
 * @property Carbon $contacted_on
 * @property string|null $guardian_name
 * @property string $channel call | sms | whatsapp | meeting | letter
 * @property string $reason
 * @property string $summary
 * @property string|null $outcome
 * @property Carbon|null $follow_up_on
 * @property int|null $task_id
 * @property-read Learner|null $learner
 * @property-read User|null $author
 */
class ParentContact extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['contacted_on' => 'date', 'follow_up_on' => 'date'];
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
