<?php

// app/Models/SchoolJoinRequest.php

namespace App\Models;

use App\Enums\JoinRequestStatus;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A teacher asking to join a claimed school. School-filtered, so a school admin only sees their own
 * school's requests. Changed only by the join actions.
 *
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property JoinRequestStatus $status
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_reason
 * @property-read User $user
 */
class SchoolJoinRequest extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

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
            'status' => JoinRequestStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === JoinRequestStatus::Pending;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user's most recent request, in any school.
     */
    public static function latestFor(User $user): ?self
    {
        return self::acrossSchools()->with('school:id,name')->where('user_id', $user->id)->latest('id')->first();
    }
}
