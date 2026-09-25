<?php

// app/Models/SupportSession.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One support session: the super admin signed in as a user to help them.
 * Written only by the support actions.
 *
 * @property int $id
 * @property int $super_admin_id
 * @property int $user_id
 * @property string $reason
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property string|null $ended_by exit, timeout or signed_out
 * @property string|null $ip_address
 * @property-read User $superAdmin
 * @property-read User $user
 */
class SupportSession extends Model
{
    public const ENDED_BY_EXIT = 'exit';

    public const ENDED_BY_TIMEOUT = 'timeout';

    public const ENDED_BY_SIGN_OUT = 'signed_out';

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'super_admin_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
