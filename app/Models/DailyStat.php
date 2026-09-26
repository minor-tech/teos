<?php

// app/Models/DailyStat.php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One teacher's Today numbers on one day (App\Actions\Today\RecordDailyStats), kept so the number cards
 * can show a real trend. Private to the teacher.
 *
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property Carbon $date
 * @property int $scans
 * @property int $sba
 * @property int $tasks
 */
class DailyStat extends Model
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
            'scans' => 'integer',
            'sba' => 'integer',
            'tasks' => 'integer',
        ];
    }
}
