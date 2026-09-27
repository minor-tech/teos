<?php

// app/Models/TlarEntry.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One timetabled lesson's entry in the Teacher Lesson Attendance Register: taught or not, time in and out,
 * assignment given. Only kept when the school chooses to fill the TLAR in TEOS. Changed only by SaveTlarWeek.
 *
 * @property int $id
 * @property int $school_id
 * @property int $owner_id
 * @property int $school_class_id
 * @property Carbon $date
 * @property int $lesson
 * @property bool|null $taught
 * @property string|null $time_in
 * @property string|null $time_out
 * @property bool|null $assignment_given
 * @property int|null $recorded_by
 */
class TlarEntry extends Model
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
            'date' => 'date',
            'lesson' => 'integer',
            'taught' => 'boolean',
            'assignment_given' => 'boolean',
        ];
    }

    public function ownerColumn(): ?string
    {
        return 'owner_id';
    }
}
