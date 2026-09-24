<?php

// app/Models/User.php

namespace App\Models;

use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Users are not school-filtered (the signed-in user loads before the school is known);
 * access to other users is controlled by policies.
 *
 * school_id, is_active and must_change_password are deliberately not fillable.
 *
 * @property int $id
 * @property int|null $school_id
 * @property string $name
 * @property string $phone Stored as +2547XXXXXXXX / +2541XXXXXXXX
 * @property-read string|null $phone_display 07XXXXXXXX / 01XXXXXXXX
 * @property string|null $email
 * @property bool $is_active
 * @property bool $must_change_password
 * @property Carbon|null $password_changed_at
 * @property-read School|null $school
 */
#[Fillable(['name', 'phone', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (blank($user->getAttribute('phone'))) {
                throw new InvalidArgumentException('Every user needs a phone number.');
            }
        });
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Always stored in international form; invalid numbers are rejected.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: function (?string $value): ?string {
                if (blank($value)) {
                    return null;
                }

                return PhoneNumber::normalise($value)
                    ?? throw new InvalidArgumentException('Not a valid Kenyan mobile number.');
            },
        );
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function phoneDisplay(): Attribute
    {
        return Attribute::make(get: fn (): ?string => PhoneNumber::display($this->phone));
    }

    /**
     * Stored lowercase; an empty email is stored as null.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => blank($value) ? null : mb_strtolower(trim($value)),
        );
    }
}
