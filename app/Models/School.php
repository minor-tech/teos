<?php

// app/Models/School.php

namespace App\Models;

use App\Enums\Role;
use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Models\Scopes\SchoolScope;
use App\Support\SchoolName;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
 * @property SchoolType|null $type Null for a personal workspace
 * @property SchoolStatus $status
 * @property SchoolPlan $plan
 * @property string|null $knec_code
 * @property bool $tlar_entries_enabled The school fills the TLAR's class-secretary columns in TEOS
 * @property string|null $head_name Head of institution, printed on certificates and reports
 * @property string $name_normalized Filled on save, for search and duplicate checks
 * @property int|null $created_by The user who added the school (set by CompleteSignup, never by a request)
 * @property int|null $merged_into_id Set when this duplicate was merged into another school
 * @property bool $is_personal A private workspace for one teacher (never searchable or claimable)
 * @property array<string, mixed>|null $assessment_settings Levels mapping and positions (App\Support\Assessment\LevelMapping); null = SAMPLE
 * @property list<int>|null $grades Grades the school uses (App\Support\SchoolGrades); null = Grades 7–9
 * @property array<string, mixed>|null $school_day Lesson times and school days (App\Support\Timetable\SchoolDay); null = defaults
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
        'is_personal' => false,
        'grades' => null,
        'head_name' => null,
        'tlar_entries_enabled' => false,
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
            'is_personal' => 'boolean',
            'school_day' => 'array',
            'assessment_settings' => 'array',
            'grades' => 'array',
            'tlar_entries_enabled' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * All of this school's claims. School itself is not school-filtered, so this relation
     * bypasses the claim filter on purpose; only super admin code uses it.
     *
     * @return HasMany<SchoolClaim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(SchoolClaim::class)->withoutGlobalScope(SchoolScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(School::class, 'merged_into_id')->withTrashed();
    }

    public function hasSchoolAdmin(): bool
    {
        return $this->users()->whereHas('roles', fn ($query) => $query->where('name', Role::SchoolAdmin->value))->exists();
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
