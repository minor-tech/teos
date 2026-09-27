<?php

// app/Models/KnecDocument.php

namespace App\Models;

use App\Enums\Grade;
use App\Enums\KnecDocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * An official KNEC document (PDF on the private disk), uploaded by the super admin for every school.
 * Holds no learner data. Changed only by SaveKnecDocument.
 *
 * @property int $id
 * @property string $title
 * @property string $issuer
 * @property string|null $reference
 * @property Carbon $issued_on
 * @property KnecDocumentType $type
 * @property string|null $source_url
 * @property string $file_path
 * @property string $file_name
 * @property int $file_size bytes
 * @property int|null $pages
 * @property int|null $uploaded_by
 * @property Carbon $created_at
 * @property-read Collection<int, SbaScheduleEntry> $scheduleEntries
 */
class KnecDocument extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'type' => KnecDocumentType::class,
            'file_size' => 'integer',
            'pages' => 'integer',
        ];
    }

    /**
     * @return HasMany<SbaScheduleEntry, $this>
     */
    public function scheduleEntries(): HasMany
    {
        return $this->hasMany(SbaScheduleEntry::class)->orderBy('section')->orderBy('opens_on')->orderBy('id');
    }

    /**
     * The grades it applies to (none = every grade).
     *
     * @return list<Grade>
     */
    public function grades(): array
    {
        return Grade::list(DB::table('knec_document_grades')->where('knec_document_id', $this->id)->pluck('grade'));
    }

    /**
     * @param  list<int>  $grades
     */
    public function syncGrades(array $grades): void
    {
        DB::table('knec_document_grades')->where('knec_document_id', $this->id)->delete();
        DB::table('knec_document_grades')->insert(array_map(fn (int $grade) => ['knec_document_id' => $this->id, 'grade' => $grade], array_values(array_unique($grades))));
    }

    /**
     * Documents for any of these grades, or for every grade.
     *
     * @param  Builder<static>  $query
     * @param  list<Grade>  $grades
     */
    public function scopeForGrades(Builder $query, array $grades): void
    {
        $values = array_map(fn (Grade $grade) => $grade->value, $grades);

        $query->where(fn (Builder $inner) => $inner
            ->whereNotExists(fn ($any) => $any->selectRaw('1')->from('knec_document_grades')->whereColumn('knec_document_grades.knec_document_id', 'knec_documents.id'))
            ->orWhereExists(fn ($some) => $some->selectRaw('1')->from('knec_document_grades')->whereColumn('knec_document_grades.knec_document_id', 'knec_documents.id')->whereIn('grade', $values)));
    }

    public function isCircular(): bool
    {
        return $this->type === KnecDocumentType::Circular;
    }

    /**
     * "KNEC circular KNEC/GEN/TD/CIR/CBA/2024/001": how a source is cited on cards and lists.
     */
    public function citation(): string
    {
        return trim($this->issuer.' '.mb_strtolower($this->type->label()).' '.($this->reference ?? $this->title));
    }
}
