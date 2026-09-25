<?php

// app/Models/SchoolClaim.php

namespace App\Models;

use App\Enums\ClaimPosition;
use App\Enums\ClaimStatus;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A teacher asking to manage their school. Visible only to that teacher and the super admin.
 * status, user_id and the decision fields are set only by actions, never by a request.
 *
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property ClaimPosition $position
 * @property string|null $note
 * @property ClaimStatus $status
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_reason
 * @property-read User $user
 */
class SchoolClaim extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = ['position', 'note'];

    /** @var array<string, string> */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => ClaimPosition::class,
            'status' => ClaimStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === ClaimStatus::Pending;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
