<?php

// app/Actions/Knec/LinkLearningAreas.php

namespace App\Actions\Knec;

use App\Enums\Grade;
use App\Enums\Permission;
use App\Models\LearningArea;
use App\Models\LearningAreaLink;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Knec\LearningAreaMatcher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * A teacher answers "which of your learning areas is KNEC's <name>?" for names TEOS couldn't match:
 * one of the school's learning areas in that grade, or "we don't teach it" (none). The answer is kept
 * for the whole school, so nobody is asked again.
 */
class LinkLearningAreas
{
    /**
     * @param  array<string, mixed>  $links  "grade|key" => learning area id, "none", or "" (not answered yet)
     * @return int links saved
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $actor, array $links): int
    {
        if ($actor->school_id === null || ! $actor->checkPermissionTo(Permission::AssessmentsManage->value)) {
            throw new AuthorizationException;
        }

        $saved = 0;

        app(CurrentSchool::class)->runFor((int) $actor->school_id, function () use ($actor, $links, &$saved): void {
            foreach ($links as $gradeKey => $choice) {
                $choice = (string) $choice;
                if ($choice === '') {
                    continue;
                }

                [$gradeValue, $nameKey] = array_pad(explode('|', (string) $gradeKey, 2), 2, '');
                $grade = Grade::tryFrom((int) $gradeValue);
                $nameKey = LearningAreaMatcher::key($nameKey);

                if ($grade === null || $nameKey === '' || ! is_numeric($gradeValue)) {
                    throw ValidationException::withMessages(['links' => __('sba.links.invalid')]);
                }

                $areaId = null;
                if ($choice !== 'none') {
                    $area = LearningArea::query()->whereKey((int) $choice)->where('grade', $grade->value)->first();
                    if ($area === null) {
                        throw ValidationException::withMessages(["links.{$gradeKey}" => __('sba.links.invalid')]);
                    }
                    $areaId = $area->id;
                }

                $link = LearningAreaLink::query()->where('grade', $grade->value)->where('name_key', $nameKey)->first() ?? new LearningAreaLink;
                $link->forceFill([
                    'school_id' => $actor->school_id,
                    'grade' => $grade->value,
                    'name_key' => $nameKey,
                    'learning_area_id' => $areaId,
                    'created_by' => $link->created_by ?? $actor->id,
                ])->save();
                $saved++;
            }
        });

        app(LearningAreaMatcher::class)->forget((int) $actor->school_id);

        if ($saved > 0) {
            Audit::record('learning_area_links.saved', $actor, null, ['count' => $saved]);
        }

        return $saved;
    }
}
