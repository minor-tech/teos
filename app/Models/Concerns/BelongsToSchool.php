<?php

// app/Models/Concerns/BelongsToSchool.php

namespace App\Models\Concerns;

use App\Exceptions\SchoolContextException;
use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For every school-owned model (learners, classes, marks, ...).
 *
 * - Queries only see the current school's rows (SchoolScope), and only the user's own rows
 *   when "own records only" is set; ownerColumn() names the owner column.
 * - school_id is filled from the current school on create.
 * - Saving for a different school than the current one throws.
 * - Super admin code must opt out on purpose with acrossSchools().
 *
 * Never make school_id fillable on these models.
 *
 * @mixin Model
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function (Model $model): void {
            static::guardSchoolId($model);
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('school_id')) {
                static::guardSchoolId($model);
            }
        });
    }

    /**
     * Query every school's rows. Only for super admin code; the call makes the bypass explicit.
     *
     * @return Builder<static>
     */
    public static function acrossSchools(): Builder
    {
        return static::query()->withoutGlobalScope(SchoolScope::class);
    }

    /**
     * The column holding the user who owns a record, for "own records only".
     * Override in a model whose owner column has another name, or return null for a shared
     * school setting (grades, streams, learning areas) that the whole school sees even in teacher mode.
     */
    public function ownerColumn(): ?string
    {
        return 'user_id';
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    protected static function guardSchoolId(Model $model): void
    {
        $current = app(CurrentSchool::class)->id();
        $given = $model->getAttribute('school_id');

        if ($given === null) {
            if ($current === null) {
                // A few models also keep platform-wide rows (school_id null), created only outside
                // any school context: the super admin's central curriculum, for example.
                if (method_exists($model, 'allowsNoSchool') && $model->allowsNoSchool()) {
                    return;
                }

                throw SchoolContextException::missing($model);
            }

            $model->setAttribute('school_id', $current);

            return;
        }

        if ($current !== null && (int) $given !== $current) {
            throw SchoolContextException::mismatch($model, (int) $given, $current);
        }
    }
}
