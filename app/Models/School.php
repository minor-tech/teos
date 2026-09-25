<?php

// app/Models/School.php

namespace App\Models;

use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Support\SchoolName;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

/**
 * status and plan are deliberately not fillable: only super admin actions change them.
 *
 * @property int $id
 * @property string $name
 * @property string $county
 * @property string|null $sub_county
 * @property SchoolType $type
 * @property SchoolStatus $status
 * @property SchoolPlan $plan
 * @property string|null $knec_code
 * @property string $name_normalized Filled on save, for search and duplicate checks
 * @property int|null $created_by The user who added the school (set by CompleteSignup, never by a request)
 */
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'county',
        'sub_county',
        'type',
        'knec_code',
    ];

    /** @var array<string, string> */
    protected $attributes = [
        'status' => 'teacher_mode',
        'plan' => 'none',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SchoolType::class,
            'status' => SchoolStatus::class,
            'plan' => SchoolPlan::class,
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    protected static function booted(): void
    {
        static::saving(function (School $school): void {
            $school->name_normalized = SchoolName::normalise($school->name);

            if (! in_array($school->county, config('teos.counties'), true)) {
                throw new InvalidArgumentException("[{$school->county}] is not a Kenyan county.");
            }
        });
    }
}
