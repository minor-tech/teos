<?php

// app/Actions/Assessment/SaveAssessmentSettings.php

namespace App\Actions\Assessment;

use App\Enums\Level;
use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * A school's marks-to-level mapping and whether positions are shown. Same rule as the school day:
 * a claimed school's admin; in a teacher-mode school or workspace, any confirmed teacher there.
 */
class SaveAssessmentSettings
{
    public static function allowed(User $user): bool
    {
        $school = $user->school;

        if ($school === null || $user->awaiting_approval || ! $user->checkPermissionTo(Permission::AssessmentsManage->value)) {
            return false;
        }

        return $school->status === SchoolStatus::Claimed ? $user->hasRole(Role::SchoolAdmin->value) : true;
    }

    /**
     * @param  array<string, mixed>  $input  levels[EE|ME|AE] (lowest percentage), show_positions
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $actor, array $input): void
    {
        if (! self::allowed($actor)) {
            throw new AuthorizationException;
        }

        $data = Validator::make($input, [
            'levels.EE' => ['required', 'integer', 'between:1,100'],
            'levels.ME' => ['required', 'integer', 'between:1,100', 'lt:levels.EE'],
            'levels.AE' => ['required', 'integer', 'between:1,100', 'lt:levels.ME'],
            'show_positions' => ['nullable', 'boolean'],
        ], [
            'levels.ME.lt' => __('assessments.settings.order'),
            'levels.AE.lt' => __('assessments.settings.order'),
        ])->validate();

        $settings = [
            'levels' => [
                Level::Exceeding->value => (int) $data['levels']['EE'],
                Level::Meeting->value => (int) $data['levels']['ME'],
                Level::Approaching->value => (int) $data['levels']['AE'],
                Level::Below->value => 0,
            ],
            'show_positions' => (bool) ($data['show_positions'] ?? false),
        ];

        $school = $actor->school;
        $before = $school->assessment_settings;
        $school->forceFill(['assessment_settings' => $settings])->save();

        Audit::record('assessment_settings.updated', $actor, $school, ['before' => $before, 'after' => $settings]);
    }
}
