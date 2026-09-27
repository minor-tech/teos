<?php

// app/Actions/Rubrics/ManageRubrics.php

namespace App\Actions\Rubrics;

use App\Actions\Assessment\SaveAssessmentSettings;
use App\Enums\Level;
use App\Enums\Permission;
use App\Jobs\DraftRubric;
use App\Models\Assessment;
use App\Models\Rubric;
use App\Models\RubricCriterion;
use App\Models\User;
use App\Services\Ai\AiSpend;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Forms\FormCatalog;
use App\Support\Rubrics\StarterRubrics;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The school's rubrics: the starter rubrics (added the first time a school opens Rubrics), rubrics built or
 * changed by its teachers (criteria x the 4 levels, a descriptor in every cell), and AI drafts from a task
 * description (no learner data), which stay drafts until a teacher reviews and saves them.
 */
class ManageRubrics
{
    public const MAX_CRITERIA = 12;

    /**
     * Adds the starter rubrics a school doesn't have yet (by starter key).
     */
    public static function ensureStarters(int $schoolId): void
    {
        $have = Rubric::acrossSchools()->where('school_id', $schoolId)->whereNotNull('starter_key')->pluck('starter_key')->all();

        app(CurrentSchool::class)->runFor($schoolId, function () use ($schoolId, $have): void {
            foreach (StarterRubrics::all() as $key => $starter) {
                if (in_array($key, $have, true) || Rubric::acrossSchools()->where('school_id', $schoolId)->where('name', $starter['name'])->exists()) {
                    continue;
                }

                DB::transaction(function () use ($schoolId, $key, $starter): void {
                    $rubric = (new Rubric)->forceFill(['school_id' => $schoolId, 'name' => $starter['name'], 'task' => $starter['task'], 'source' => 'starter', 'starter_key' => $key, 'status' => 'ready']);
                    $rubric->save();
                    foreach ($starter['criteria'] as $index => $criterion) {
                        (new RubricCriterion)->forceFill(['rubric_id' => $rubric->id, 'sort_order' => $index + 1, 'name' => $criterion['name'], 'competency' => $criterion['competency'], 'descriptors' => $criterion['descriptors']])->save();
                    }
                });
            }
        });
    }

    /**
     * @param  array<string, mixed>  $input  name, task, criteria[i][name|competency|EE|ME|AE|BE]
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(User $actor, array $input, ?Rubric $existing = null): Rubric
    {
        self::authorize($actor);
        if ($existing !== null && ! self::canChange($actor, $existing)) {
            throw new AuthorizationException;
        }

        $levels = array_map(fn (Level $level) => $level->value, Level::cases());
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'task' => ['nullable', 'string', 'max:500'],
            'criteria' => ['required', 'array', 'max:'.self::MAX_CRITERIA],
            'criteria.*.name' => ['nullable', 'string', 'max:150'],
            'criteria.*.competency' => ['nullable', Rule::in(array_keys(FormCatalog::competencies()))],
        ];
        foreach ($levels as $level) {
            $rules['criteria.*.'.$level] = ['nullable', 'string', 'max:300'];
        }
        $data = Validator::make($input, $rules)->validate();

        $rows = [];
        foreach ($data['criteria'] as $index => $criterion) {
            if (trim((string) ($criterion['name'] ?? '')) === '') {
                continue;
            }
            foreach ($levels as $level) {
                if (trim((string) ($criterion[$level] ?? '')) === '') {
                    throw ValidationException::withMessages(["criteria.{$index}.{$level}" => __('rubrics.descriptor_needed')]);
                }
            }
            $rows[] = $criterion;
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['criteria' => __('rubrics.criteria_needed')]);
        }

        $name = trim($data['name']);
        $taken = Rubric::acrossSchools()->where('school_id', $actor->school_id)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->when($existing, fn ($query) => $query->whereKeyNot($existing->id))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['name' => __('rubrics.name_taken')]);
        }

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor((int) $actor->school_id, function () use ($actor, $existing, $data, $rows, $name, $levels): Rubric {
            $rubric = $existing ?? new Rubric;
            $rubric->forceFill([
                'school_id' => $actor->school_id,
                'name' => $name,
                'task' => trim((string) ($data['task'] ?? '')) ?: null,
                'source' => $existing?->source ?? 'custom',
                'status' => 'ready',
                'error' => null,
                'created_by' => $existing?->created_by ?? $actor->id,
            ])->save();

            // Criteria already scored in an assessment keep their row (their name and descriptors are updated in order).
            $current = RubricCriterion::query()->where('rubric_id', $rubric->id)->orderBy('sort_order')->orderBy('id')->get()->values();
            foreach ($rows as $index => $row) {
                $criterion = $current[$index] ?? new RubricCriterion;
                $criterion->forceFill([
                    'rubric_id' => $rubric->id,
                    'sort_order' => $index + 1,
                    'name' => trim($row['name']),
                    'competency' => ($row['competency'] ?? '') ?: null,
                    'descriptors' => array_combine($levels, array_map(fn (string $level) => trim((string) $row[$level]), $levels)),
                ])->save();
            }
            foreach ($current->slice(count($rows)) as $extra) {
                if (! DB::table('assessment_criterion_levels')->where('rubric_criterion_id', $extra->id)->exists()) {
                    $extra->delete();
                }
            }

            Audit::record($existing ? 'rubric.updated' : 'rubric.created', $actor, $rubric);

            return $rubric;
        }));
    }

    /**
     * Starts an AI draft from a task description; the rubric is a draft until a teacher reviews and saves it.
     *
     * @param  array<string, mixed>  $input  task, name
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function draftWithAi(User $actor, array $input): Rubric
    {
        self::authorize($actor);

        $data = Validator::make($input, [
            'task' => ['required', 'string', 'min:10', 'max:500'],
            'name' => ['nullable', 'string', 'max:120'],
        ])->validate();

        if (! AiSpend::configured() || ! AiSpend::withinBudget()) {
            throw ValidationException::withMessages(['task' => __(AiSpend::configured() ? 'scans.errors.over_budget' : 'scans.errors.not_configured')]);
        }

        $name = trim((string) ($data['name'] ?? '')) ?: mb_substr(__('rubrics.ai_name', ['task' => trim($data['task'])]), 0, 110);
        if (Rubric::acrossSchools()->where('school_id', $actor->school_id)->where('name', $name)->exists()) {
            $name = mb_substr($name, 0, 100).' ('.now()->format('His').')';
        }

        $rubric = app(CurrentSchool::class)->runFor((int) $actor->school_id, function () use ($actor, $data, $name): Rubric {
            $rubric = (new Rubric)->forceFill(['school_id' => $actor->school_id, 'name' => $name, 'task' => trim($data['task']), 'source' => 'ai', 'status' => 'drafting', 'created_by' => $actor->id]);
            $rubric->save();

            return $rubric;
        });

        DraftRubric::dispatch($rubric->id);

        return $rubric->refresh();
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function delete(User $actor, Rubric $rubric): void
    {
        self::authorize($actor);
        if (! self::canChange($actor, $rubric)) {
            throw new AuthorizationException;
        }

        if (Assessment::acrossSchools()->where('rubric_id', $rubric->id)->exists()) {
            throw ValidationException::withMessages(['rubric' => __('rubrics.in_use')]);
        }

        Audit::record('rubric.deleted', $actor, $rubric, ['name' => $rubric->name]);
        $rubric->delete();
    }

    /**
     * Rubrics are shared across the school: the teacher who made one changes it, and the school's admin changes
     * any (in a teacher-mode school every teacher counts as its admin). Others save a copy.
     */
    public static function canChange(User $user, Rubric $rubric): bool
    {
        if ($user->school_id === null || $user->school_id !== $rubric->school_id || $rubric->status === 'drafting') {
            return false;
        }

        return ($rubric->created_by !== null && $rubric->created_by === $user->id) || SaveAssessmentSettings::allowed($user);
    }

    /**
     * @throws AuthorizationException
     */
    private static function authorize(User $actor): void
    {
        if ($actor->school_id === null || ! $actor->checkPermissionTo(Permission::AssessmentsManage->value)) {
            throw new AuthorizationException;
        }
    }
}
