<?php

// app/Models/AttendanceMark.php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One learner's status in one register. Reached only through its register (which carries the school).
 *
 * @property int $id
 * @property int $attendance_register_id
 * @property int $learner_id
 * @property AttendanceStatus $status
 */
class AttendanceMark extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => AttendanceStatus::class];
    }

    /**
     * @return BelongsTo<AttendanceRegister, $this>
     */
    public function register(): BelongsTo
    {
        return $this->belongsTo(AttendanceRegister::class, 'attendance_register_id');
    }
}
