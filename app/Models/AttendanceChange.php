<?php

// app/Models/AttendanceChange.php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A mark changed after the register was first saved: from what, to what, by whom, when.
 * Written once by SaveRegister, never changed.
 *
 * @property int $id
 * @property int $attendance_register_id
 * @property int $learner_id
 * @property AttendanceStatus|null $from_status
 * @property AttendanceStatus $to_status
 * @property int $user_id
 * @property Carbon $created_at
 * @property-read User|null $user
 * @property-read Learner|null $learner
 */
class AttendanceChange extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => AttendanceStatus::class,
            'to_status' => AttendanceStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Learner, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class)->withoutGlobalScopes();
    }
}
