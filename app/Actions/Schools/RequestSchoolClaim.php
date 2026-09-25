<?php

// app/Actions/Schools/RequestSchoolClaim.php

namespace App\Actions\Schools;

use App\Enums\ClaimPosition;
use App\Enums\ClaimStatus;
use App\Models\SchoolClaim;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A teacher asks to manage their own school. Nothing changes at the school until the super admin approves (0.4).
 */
class RequestSchoolClaim
{
    /**
     * @param  array<string, mixed>  $input  position, note
     *
     * @throws ValidationException
     */
    public function handle(User $teacher, array $input): SchoolClaim
    {
        $school = $teacher->school;

        abort_if($school === null, 404);
        Gate::forUser($teacher)->authorize('create', [SchoolClaim::class, $school]);

        $data = Validator::make($input, [
            'position' => ['required', Rule::enum(ClaimPosition::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ])->validate();

        if (self::pendingFor($teacher) !== null) {
            throw ValidationException::withMessages(['position' => __('schools.claim.already_pending')]);
        }

        return app(CurrentSchool::class)->runFor($school, function () use ($teacher, $data): SchoolClaim {
            $claim = new SchoolClaim([
                'position' => $data['position'],
                'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
            ]);
            $claim->forceFill(['user_id' => $teacher->id, 'status' => ClaimStatus::Pending])->save();

            Audit::record('school.claim_requested', $teacher, $claim, ['position' => $claim->position->value]);

            return $claim;
        });
    }

    /**
     * The teacher's claim decided in the last 7 days, shown once on their home.
     */
    public static function recentDecisionFor(User $teacher): ?SchoolClaim
    {
        return SchoolClaim::acrossSchools()
            ->with('school:id,name')
            ->where('user_id', $teacher->id)
            ->whereIn('status', [ClaimStatus::Approved->value, ClaimStatus::Rejected->value])
            ->where('decided_at', '>=', now()->subDays(7))
            ->latest('decided_at')
            ->first();
    }

    /**
     * The teacher's pending claim, if any (in any school, so the one-pending rule can't be dodged).
     */
    public static function pendingFor(User $teacher): ?SchoolClaim
    {
        return SchoolClaim::acrossSchools()
            ->where('user_id', $teacher->id)
            ->where('status', ClaimStatus::Pending->value)
            ->first();
    }
}
