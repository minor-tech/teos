<?php

// app/Models/Scan.php

namespace App\Models;

use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A teacher's photos being read by AI. user_id is the teacher: only they see their scans.
 * Changed only by the scan actions (StartScan, ReadScan, SaveScan...).
 *
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property ScanKind $kind
 * @property ScanStatus $status
 * @property array<string, mixed>|null $context what the scan is for (class_id, date...)
 * @property int $pages
 * @property list<string>|null $images storage paths; null once deleted
 * @property array<string, mixed>|null $result what the AI read (rows), until saved
 * @property string|null $error
 * @property string|null $provider who read it (nvidia, gemini, anthropic; "file" for an uploaded mark list)
 * @property string|null $model
 * @property int|null $fields_read values read, for the accuracy log
 * @property int|null $fields_corrected values the teacher changed before saving
 * @property Carbon|null $read_at
 * @property Carbon|null $images_deleted_at
 * @property Carbon $created_at
 */
class Scan extends Model
{
    use BelongsToSchool;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ScanKind::class,
            'status' => ScanStatus::class,
            'context' => 'array',
            'pages' => 'integer',
            'images' => 'array',
            'result' => 'array',
            'read_at' => 'datetime',
            'images_deleted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contextValue(string $key): mixed
    {
        return $this->context[$key] ?? null;
    }

    public function hasImages(): bool
    {
        return $this->images !== null && $this->images !== [];
    }
}
