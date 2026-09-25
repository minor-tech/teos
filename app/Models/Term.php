<?php

// app/Models/Term.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One term (1–3) of an academic year, with an optional half-term break.
 *
 * @property int $id
 * @property int $academic_year_id
 * @property int $number
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property Carbon|null $half_term_starts_on
 * @property Carbon|null $half_term_ends_on
 * @property-read AcademicYear $academicYear
 */
class Term extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'half_term_starts_on' => 'date',
            'half_term_ends_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function isHalfTerm(Carbon $day): bool
    {
        return $this->half_term_starts_on !== null
            && $this->half_term_ends_on !== null
            && $day->betweenIncluded($this->half_term_starts_on, $this->half_term_ends_on);
    }
}
