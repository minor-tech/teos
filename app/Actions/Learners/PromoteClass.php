<?php

// app/Actions/Learners/PromoteClass.php

namespace App\Actions\Learners;

use App\Actions\Classes\SaveClass;
use App\Enums\Grade;
use App\Enums\LearnerStatus;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Audit;
use App\Support\Learners\ManagedClasses;
use App\Support\SchoolGrades;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * End of year: the ticked learners of a class go up one grade into next year's class (an existing
 * one, or a new one with the same stream). Unticked learners stay behind (repeating) and can be
 * moved later. Grade 9 has no next grade in Junior School: its learners are marked as left.
 */
class PromoteClass
{
    public const NEW_CLASS = 'new';

    public function __construct(private SaveClass $saveClass) {}

    /**
     * The class a promotion would go to: next year's classes one grade up, and whether a new one
     * (same stream) would be needed.
     *
     * @return array{grade: Grade|null, year: int, options: array<int, string>, new_label: string|null}
     */
    public function targets(User $actor, SchoolClass $from): array
    {
        $grade = $from->grade->next();
        if ($grade !== null && ! SchoolGrades::uses($actor->school, $grade)) {
            $grade = null;
        }
        $year = $from->year + 1;

        if ($grade === null) {
            return ['grade' => null, 'year' => $year, 'options' => [], 'new_label' => null];
        }

        $classes = ManagedClasses::query($actor)->with('stream')->where('year', $year)->where('grade', $grade->value)->get();
        $sameStreamExists = $classes->contains(fn (SchoolClass $class) => $class->stream_id === $from->stream_id);

        return [
            'grade' => $grade,
            'year' => $year,
            'options' => $classes->mapWithKeys(fn (SchoolClass $class) => [$class->id => ManagedClasses::label($class)])->all(),
            'new_label' => $sameStreamExists ? null : __('learners.class_option', ['name' => trim($grade->label().' '.($from->stream?->name ?? '')), 'year' => $year]),
        ];
    }

    /**
     * The active learners in the class this year.
     *
     * @return Collection<int, Learner>
     */
    public static function learnersOf(SchoolClass $class): Collection
    {
        return Learner::query()
            ->whereHas('classes', fn ($query) => $query->where('school_class_id', $class->id)->where('year', $class->year))
            ->where('status', LearnerStatus::Active->value)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $input  learner_ids[], target (a class id, "new", or ignored for Grade 9)
     * @return array{count: int, class: SchoolClass|null} class null = marked as left (Grade 9)
     *
     * @throws ValidationException
     */
    public function handle(User $actor, SchoolClass $from, array $input): array
    {
        Gate::forUser($actor)->authorize('create', Learner::class);

        if (ManagedClasses::find($actor, $from->id) === null) {
            throw ValidationException::withMessages(['class' => __('learners.class_invalid')]);
        }

        $data = Validator::make($input, [
            'learner_ids' => ['required', 'array', 'max:'.MoveLearners::MAX],
            'learner_ids.*' => ['integer', 'distinct'],
            'target' => ['nullable', 'string', 'max:20'],
        ], ['learner_ids.required' => __('learners.move.none_ticked')])->validate();

        $learners = self::learnersOf($from)->whereIn('id', array_map('intval', $data['learner_ids']));

        if ($learners->count() !== count($data['learner_ids'])) {
            throw ValidationException::withMessages(['learner_ids' => __('learners.move.not_found')]);
        }

        foreach ($learners as $learner) {
            Gate::forUser($actor)->authorize('update', $learner);
        }

        $targets = $this->targets($actor, $from);

        // Grade 9: finished Junior School.
        if ($targets['grade'] === null) {
            Learner::query()->whereKey($learners->modelKeys())->update(['status' => LearnerStatus::Left->value, 'updated_at' => now()]);
            Audit::record('learners.finished', $actor, $from, ['learner_ids' => $learners->modelKeys()]);

            return ['count' => $learners->count(), 'class' => null];
        }

        return DB::transaction(function () use ($actor, $from, $data, $learners, $targets): array {
            $target = match (true) {
                ($data['target'] ?? '') === self::NEW_CLASS && $targets['new_label'] !== null => $this->saveClass->handle($actor, [
                    'grade' => $targets['grade']->value,
                    'stream' => $from->stream?->name,
                    'year' => $targets['year'],
                    'class_teacher_id' => $from->class_teacher_id,
                ]),
                isset($targets['options'][(int) ($data['target'] ?? 0)]) => ManagedClasses::find($actor, $data['target']),
                default => throw ValidationException::withMessages(['target' => __('learners.promote.choose_target')]),
            };

            $rows = LearnerClass::query()->whereIn('learner_id', $learners->modelKeys())->where('year', $target->year)->get()->keyBy('learner_id');

            foreach ($learners as $learner) {
                ($rows->get($learner->id) ?? new LearnerClass)
                    ->forceFill(['learner_id' => $learner->id, 'school_class_id' => $target->id, 'year' => $target->year])
                    ->save();
            }

            Audit::record('learners.promoted', $actor, $target, ['from_class_id' => $from->id, 'learner_ids' => $learners->modelKeys()]);

            return ['count' => $learners->count(), 'class' => $target];
        });
    }
}
