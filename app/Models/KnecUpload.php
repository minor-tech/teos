<?php

// app/Models/KnecUpload.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A class + learning area's SBA scores marked "uploaded to KNEC" by the teacher, for one deadline
 * (null when none was published). owner_id is the class's owner, so it moves with a teacher.
 * Changed only by MarkKnecUpload.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $school_class_id
 * @property int|null $learning_area_id null for an integrated assessment (the whole class)
 * @property int|null $sba_deadline_id replaced by sba_schedule_entry_id
 * @property int|null $sba_schedule_entry_id
 * @property Carbon $uploaded_on
 * @property int|null $uploaded_by
 */
class KnecUpload extends Model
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
            'uploaded_on' => 'date',
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }
}
