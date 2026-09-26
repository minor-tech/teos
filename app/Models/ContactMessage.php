<?php

// app/Models/ContactMessage.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A message from the public contact page. Platform-wide (not school-owned); only the super admin reads them.
 *
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property string|null $school
 * @property string $message
 * @property string|null $ip_address
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 */
class ContactMessage extends Model
{
    /** Filled only through SaveContactMessage, never from a request directly. */
    protected $fillable = [];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
