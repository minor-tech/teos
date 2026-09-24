<?php

// app/Actions/Schools/ChangeSchoolPlan.php

namespace App\Actions\Schools;

use App\Enums\SchoolPlan;
use App\Events\SchoolPlanChanged;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The only way a school's plan changes. Super admin only (billing will use its own path later).
 */
class ChangeSchoolPlan
{
    public function handle(User $actor, School $school, SchoolPlan $plan): School
    {
        Gate::forUser($actor)->authorize('changePlan', $school);

        $from = $school->plan;

        if ($from === $plan) {
            return $school;
        }

        $school->forceFill(['plan' => $plan])->save();

        SchoolPlanChanged::dispatch($actor, $school, $from, $plan);

        return $school;
    }
}
