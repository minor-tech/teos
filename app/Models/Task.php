<?php

// app/Models/Task.php

namespace App\Models;

use App\Enums\TaskRepeat;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A task in a teacher's own planner. user_id is the owner: private to them, a teacher record that
 * moves with them. Changed only by SaveTask / ToggleTask / DeleteTask.
 *
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property string $title
 * @property string|null $note
 * @property Carbon $due_on
 * @property string|null $due_time "HH:MM:SS"
 * @property int|null $school_class_id
 * @property TaskRepeat $repeat
 * @property int|null $previous_id
 * @property Carbon|null $done_at
 * @property-read SchoolClass|null $schoolClass
 * @property-read User|null $user
 */
class Task extends Model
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
            'due_on' => 'date',
            'repeat' => TaskRepeat::class,
            'done_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDone(): bool
    {
        return $this->done_at !== null;
    }

    /**
     * "14:00", or null for a whole-day task.
     */
    public function time(): ?string
    {
        return $this->due_time !== null ? substr($this->due_time, 0, 5) : null;
    }

    public function isOverdue(?Carbon $now = null): bool
    {
        $now ??= now();

        if ($this->isDone()) {
            return false;
        }

        return $this->due_on->lt($now->copy()->startOfDay())
            || ($this->due_on->isSameDay($now) && $this->time() !== null && $this->time() < $now->format('H:i'));
    }
}
