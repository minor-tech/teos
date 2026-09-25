<?php

// app/Models/PendingSignup.php

namespace App\Models;

use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A signup in progress, created and changed only by the App\Actions\Signup actions.
 *
 * @property string $id
 * @property string $name
 * @property string $phone Stored as +2547XXXXXXXX / +2541XXXXXXXX
 * @property-read string|null $phone_display
 * @property string|null $tsc_number
 * @property string $password Hashed
 * @property string|null $otp_hash
 * @property Carbon|null $otp_expires_at
 * @property int $otp_attempts
 * @property Carbon|null $otp_sent_at
 * @property int $otp_sends
 * @property Carbon|null $phone_verified_at
 * @property string|null $terms_version
 * @property string|null $privacy_version
 * @property Carbon|null $legal_accepted_at
 * @property Carbon $expires_at
 */
class PendingSignup extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = [];

    /** @var list<string> */
    protected $hidden = ['password', 'otp_hash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'otp_expires_at' => 'datetime',
            'otp_attempts' => 'integer',
            'otp_sent_at' => 'datetime',
            'otp_sends' => 'integer',
            'phone_verified_at' => 'datetime',
            'legal_accepted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isVerified(): bool
    {
        return $this->phone_verified_at !== null;
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function phoneDisplay(): Attribute
    {
        return Attribute::make(get: fn (): ?string => PhoneNumber::display($this->phone));
    }
}
