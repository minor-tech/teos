<?php

// app/Events/SchoolStatusChanged.php

namespace App\Events;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Recorded in the audit log (Batch 4).
 */
class SchoolStatusChanged
{
    use Dispatchable;

    public function __construct(
        public User $actor,
        public School $school,
        public SchoolStatus $from,
        public SchoolStatus $to,
        public ?string $reason = null,
    ) {}
}
