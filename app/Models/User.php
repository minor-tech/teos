<?php

// app/Models/User.php

namespace App\Models;

use App\Enums\Role;
use App\Support\PhoneNumber;
use App\Support\Reminders\ReminderSettings;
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
use Spatie\Permission\Traits\HasRoles;

/**
 * Users are not school-filtered (the signed-in user loads before the school is known);
 * access to other users is controlled by policies.
 *
 * school_id, is_active and must_change_password are deliberately not fillable.
 * Only the super admin has no school; every other user belongs to one (see hasValidSchool()).
 *
 * @property int $id
 * @property int|null $school_id
 * @property string $name
 * @property string $phone Stored as +2547XXXXXXXX / +2541XXXXXXXX
 * @property-read string|null $phone_display 07XXXXXXXX / 01XXXXXXXX
 * @property string|null $email
 * @property bool $is_active
 * @property bool $awaiting_approval Waiting for a school admin to approve them (claimed schools)
 * @property bool $must_change_password
 * @property Carbon|null $password_changed_at
 * @property array<string, mixed>|null $reminder_settings See App\Support\Reminders\ReminderSettings; null = defaults
 * @property array<string, mixed>|null $lesson_note_preferences See LessonNotePreferences (lesson notes); null = defaults
 * @property list<int>|null $grades Grades the teacher chose (App\Support\TeacherGrades); null = none chosen
 * @property Carbon|null $knec_documents_seen_at Last visit to the KNEC documents (the "New" badge)
 * @property-read School|null $school
 */
#[Fillable(['name', 'phone', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Same defaults as the database, so a user created in this request has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'awaiting_approval' => false,
        'grades' => null,
        'knec_documents_seen_at' => null,
    ];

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
            'awaiting_approval' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'reminder_settings' => 'array',
            'lesson_note_preferences' => 'array',
            'grades' => 'array',
            'knec_documents_seen_at' => 'datetime',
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
     * Email notifications (the morning summary) go to the address in the reminder settings, else the account's.
     */
    public function routeNotificationForMail(): ?string
    {
        return ReminderSettings::for($this)->email();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin->value);
    }

    /**
     * The school rule: the super admin has no school; everyone else has exactly one.
     */
    public function hasValidSchool(): bool
    {
        return $this->isSuperAdmin() ? $this->school_id === null : $this->school_id !== null;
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
