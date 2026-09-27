<?php

// app/Models/KnecExtraction.php

namespace App\Models;

use App\Enums\ScanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The AI's reading of a circular's SBA schedule, waiting for the super admin's review (same states as
 * a scan). Changed only by the extraction actions and the ExtractSbaSchedule job.
 *
 * @property int $id
 * @property int $knec_document_id
 * @property ScanStatus $status
 * @property string $source "pdf" or "photos"
 * @property int|null $first_page page number of the first photo
 * @property list<string>|null $images photo paths until read
 * @property array{rows: list<array<string, mixed>>, note: string}|null $result
 * @property string|null $error
 * @property string|null $provider
 * @property string|null $model
 * @property int|null $requested_by
 * @property Carbon|null $read_at
 * @property Carbon|null $saved_at
 * @property Carbon $created_at
 * @property-read KnecDocument $document
 */
class KnecExtraction extends Model
{
    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ScanStatus::class,
            'first_page' => 'integer',
            'images' => 'array',
            'result' => 'array',
            'read_at' => 'datetime',
            'saved_at' => 'datetime',
            'images_deleted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<KnecDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(KnecDocument::class, 'knec_document_id');
    }
}
