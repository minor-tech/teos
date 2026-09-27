<?php

// app/Actions/Records/ManageCocurricular.php

namespace App\Actions\Records;

use App\Models\CocurricularAchievement;
use App\Models\CocurricularActivity;
use App\Models\CocurricularMember;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Records\RecordAccess;
use App\Support\Records\RecordOptions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The co-curricular tracker: the school's clubs, sports, societies and events; learners join (from the classes the
 * teacher records for) with a role; achievements with their level. Any teacher of the school keeps them.
 */
class ManageCocurricular
{
    /**
     * @param  array<string, mixed>  $input  name, kind
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createActivity(User $actor, array $input): CocurricularActivity
    {
        self::authorize($actor);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(RecordOptions::ACTIVITY_KINDS)],
        ])->validate();

        $taken = CocurricularActivity::acrossSchools()->where('school_id', $actor->school_id)->whereRaw('lower(name) = ?', [mb_strtolower(trim($data['name']))])->exists();
        if ($taken) {
            throw ValidationException::withMessages(['name' => __('records.cocurricular.taken')]);
        }

        return app(CurrentSchool::class)->runFor((int) $actor->school_id, function () use ($actor, $data): CocurricularActivity {
            $activity = (new CocurricularActivity)->forceFill(['school_id' => $actor->school_id, 'name' => trim($data['name']), 'kind' => $data['kind'], 'created_by' => $actor->id]);
            $activity->save();
            Audit::record('cocurricular.created', $actor, $activity);

            return $activity;
        });
    }

    /**
     * Adds learners of one of the teacher's classes (already members keep their role).
     *
     * @param  array<string, mixed>  $input  class_id, learner_ids[], role
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function addMembers(User $actor, CocurricularActivity $activity, array $input): int
    {
        self::authorize($actor);

        $data = Validator::make($input, [
            'class_id' => ['required', 'integer'],
            'learner_ids' => ['required', 'array', 'max:100'],
            'role' => ['required', Rule::in(RecordOptions::ROLES)],
        ], ['learner_ids.required' => __('records.cocurricular.pick_learners')])->validate();

        $class = RecordAccess::classes($actor)->firstWhere('id', (int) $data['class_id']);
        if ($class === null) {
            throw ValidationException::withMessages(['class_id' => __('records.not_your_class')]);
        }

        $ids = ClassRoll::learners($class)->pluck('id')->intersect(array_map('intval', $data['learner_ids']));
        $added = 0;

        foreach ($ids as $id) {
            if (CocurricularMember::query()->where('activity_id', $activity->id)->where('learner_id', $id)->exists()) {
                continue;
            }
            (new CocurricularMember)->forceFill(['activity_id' => $activity->id, 'learner_id' => $id, 'role' => $data['role'], 'joined_on' => now()->toDateString()])->save();
            $added++;
        }

        return $added;
    }

    /**
     * @throws AuthorizationException
     */
    public function removeMember(User $actor, CocurricularMember $member): void
    {
        self::authorize($actor);
        $member->delete();
    }

    /**
     * @param  array<string, mixed>  $input  learner_id (a member, or empty for the team), title, level, achieved_on
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function addAchievement(User $actor, CocurricularActivity $activity, array $input): CocurricularAchievement
    {
        self::authorize($actor);

        $data = Validator::make($input, [
            'learner_id' => ['nullable', 'integer', Rule::exists('cocurricular_members', 'learner_id')->where('activity_id', $activity->id)],
            'title' => ['required', 'string', 'max:150'],
            'level' => ['required', Rule::in(RecordOptions::LEVELS)],
            'achieved_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ])->validate();

        $achievement = (new CocurricularAchievement)->forceFill([
            'activity_id' => $activity->id,
            'learner_id' => ($data['learner_id'] ?? null) ?: null,
            'title' => trim($data['title']),
            'level' => $data['level'],
            'achieved_on' => $data['achieved_on'],
            'created_by' => $actor->id,
        ]);
        $achievement->save();

        return $achievement;
    }

    /**
     * @throws AuthorizationException
     */
    private static function authorize(User $actor): void
    {
        if (! RecordAccess::canUse($actor)) {
            throw new AuthorizationException;
        }
    }
}
