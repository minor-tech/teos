<?php

// app/Models/LegalAcceptance.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One user's acceptance of one version of the terms or privacy notice.
 * Written only by App\Actions\Legal\RecordAcceptance.
 *
 * @property int $id
 * @property int $user_id
 * @property string $document
 * @property string $version
 * @property Carbon $accepted_at
 * @property string|null $ip_address
 */
class LegalAcceptance extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
