<?php

// app/Models/PasswordResetCode.php

namespace App\Models;

use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A password reset in progress, changed only by the App\Actions\Auth reset actions.
 *
 * @property string $id
 * @property int|null $user_id Empty when the number has no usable account (no SMS is sent).
 * @property string $phone
 * @property-read string|null $phone_display
 * @property string|null $otp_hash
 * @property Carbon|null $otp_expires_at
 * @property int $otp_attempts
 * @property Carbon|null $otp_sent_at
 * @property int $otp_sends
 * @property Carbon|null $verified_at
 * @property Carbon $expires_at
 * @property-read User|null $user
 */
class PasswordResetCode extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = [];

    /** @var list<string> */
    protected $hidden = ['otp_hash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'otp_expires_at' => 'datetime',
            'otp_attempts' => 'integer',
            'otp_sent_at' => 'datetime',
            'otp_sends' => 'integer',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function phoneDisplay(): Attribute
    {
        return Attribute::make(get: fn (): ?string => PhoneNumber::display($this->phone));
    }
}
