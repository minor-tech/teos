<?php

// app/Events/SchoolPlanChanged.php

namespace App\Events;

use App\Enums\SchoolPlan;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Recorded in the audit log (Batch 4).
 */
class SchoolPlanChanged
{
    use Dispatchable;

    public function __construct(
        public User $actor,
        public School $school,
        public SchoolPlan $from,
        public SchoolPlan $to,
    ) {}
}
