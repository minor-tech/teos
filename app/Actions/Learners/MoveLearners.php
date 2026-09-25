<?php

// app/Actions/Learners/MoveLearners.php

namespace App\Actions\Learners;

use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\User;
use App\Support\Audit;
use App\Support\Learners\ManagedClasses;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Moves ticked learners into another class. The target class's year gets that class (a learner
 * has one class per year); earlier years are kept as history.
 */
class MoveLearners
{
    public const MAX = 200;

    /**
     * @param  array<string, mixed>  $input  learner_ids[], class_id
     * @return int how many moved
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $input): int
    {
        Gate::forUser($actor)->authorize('create', Learner::class);

        $data = Validator::make($input, [
            'learner_ids' => ['required', 'array', 'max:'.self::MAX],
            'learner_ids.*' => ['integer', 'distinct'],
            'class_id' => ['required', 'integer'],
        ], ['learner_ids.required' => __('learners.move.none_ticked')])->validate();

        $target = ManagedClasses::find($actor, $data['class_id'])
            ?? throw ValidationException::withMessages(['class_id' => __('learners.class_invalid')]);

        $learners = Learner::query()->whereKey($data['learner_ids'])->get();

        if ($learners->count() !== count($data['learner_ids'])) {
            throw ValidationException::withMessages(['learner_ids' => __('learners.move.not_found')]);
        }

        foreach ($learners as $learner) {
            Gate::forUser($actor)->authorize('update', $learner);
        }

        DB::transaction(function () use ($learners, $target): void {
            $rows = LearnerClass::query()->whereIn('learner_id', $learners->modelKeys())->where('year', $target->year)->get()->keyBy('learner_id');

            foreach ($learners as $learner) {
                ($rows->get($learner->id) ?? new LearnerClass)
                    ->forceFill(['learner_id' => $learner->id, 'school_class_id' => $target->id, 'year' => $target->year])
                    ->save();
            }
        });

        Audit::record('learners.moved', $actor, $target, ['learner_ids' => $learners->modelKeys()]);

        return $learners->count();
    }
}
