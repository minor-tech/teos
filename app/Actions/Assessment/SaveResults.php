<?php

// app/Actions/Assessment/SaveResults.php

namespace App\Actions\Assessment;

use App\Enums\Level;
use App\Enums\Scoring;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\RubricCriterion;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Assessment\AssessmentResults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Saves a class's results: marks (a mark out of the assessment's maximum, blank = not entered,
 * "absent"), rubric levels for one sub-strand, or levels for one criterion of a library rubric. Only learners of the assessment's class count; a
 * mark above the maximum is refused with the learner's row pointed out. Used by the entry grids,
 * scans of mark sheets and script covers, and mark list uploads.
 */
class SaveResults
{
    /**
     * @param  array<int|string, mixed>  $marks  learner id => mark ("" = not entered)
     * @param  list<int|string>  $absent  learner ids marked absent
     * @return int how many learners have a mark or are absent
     *
     * @throws ValidationException
     */
    public function marks(User $actor, Assessment $assessment, array $marks, array $absent = []): int
    {
        Gate::forUser($actor)->authorize('update', $assessment);

        if ($assessment->scoring !== Scoring::Marks) {
            throw ValidationException::withMessages(['marks' => __('assessments.not_marks')]);
        }

        $learnerIds = $this->learnerIds($assessment);
        $absent = array_map('intval', $absent);
        $errors = [];
        $clean = [];

        foreach ($marks as $learnerId => $value) {
            $learnerId = (int) $learnerId;
            if (! isset($learnerIds[$learnerId])) {
                continue;
            }

            $value = is_scalar($value) ? trim(str_replace(',', '.', (string) $value)) : '';

            if ($value === '' || in_array($learnerId, $absent, true)) {
                $clean[$learnerId] = null;

                continue;
            }

            if (! is_numeric($value) || (float) $value < 0) {
                $errors["marks.{$learnerId}"] = __('assessments.bad_mark');
            } elseif ((float) $value > $assessment->out_of) {
                $errors["marks.{$learnerId}"] = __('assessments.above_out_of', ['out_of' => $assessment->out_of]);
            } elseif (round((float) $value, 2) !== (float) $value) {
                $errors["marks.{$learnerId}"] = __('assessments.bad_mark');
            } else {
                $clean[$learnerId] = (float) $value;
            }
        }

        foreach ($absent as $learnerId) {
            if (isset($learnerIds[$learnerId])) {
                $clean[$learnerId] = null;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($actor, $assessment, $clean, $absent): void {
            $existing = AssessmentMark::query()->where('assessment_id', $assessment->id)->get()->keyBy('learner_id');

            foreach ($clean as $learnerId => $mark) {
                $isAbsent = in_array($learnerId, $absent, true);
                $row = $existing->get($learnerId);

                if ($row === null && $mark === null && ! $isAbsent) {
                    continue;
                }

                ($row ?? new AssessmentMark)->forceFill([
                    'assessment_id' => $assessment->id,
                    'learner_id' => $learnerId,
                    'mark' => $mark,
                    'absent' => $isAbsent,
                    'updated_by' => $actor->id,
                ])->save();
            }
        });

        return AssessmentMark::query()->where('assessment_id', $assessment->id)->where(fn ($query) => $query->whereNotNull('mark')->orWhere('absent', true))->count();
    }

    /**
     * @param  array<int|string, mixed>  $levels  learner id => "EE" | "ME" | "AE" | "BE" | "" (not set)
     * @return int how many learners have a level for this sub-strand
     *
     * @throws ValidationException
     */
    public function levels(User $actor, Assessment $assessment, int $subStrandId, array $levels): int
    {
        Gate::forUser($actor)->authorize('update', $assessment);

        if ($assessment->scoring !== Scoring::Rubric || ! $assessment->subStrands()->whereKey($subStrandId)->exists()) {
            throw ValidationException::withMessages(['sub_strand_id' => __('assessments.choose_sub_strands')]);
        }

        $learnerIds = $this->learnerIds($assessment);
        $clean = [];

        foreach ($levels as $learnerId => $value) {
            $learnerId = (int) $learnerId;
            if (! isset($learnerIds[$learnerId])) {
                continue;
            }

            $value = is_scalar($value) ? (string) $value : '';
            $level = Level::tryFrom($value);

            if ($value !== '' && $level === null) {
                throw ValidationException::withMessages(["levels.{$learnerId}" => __('assessments.bad_level')]);
            }

            $clean[$learnerId] = $level;
        }

        DB::transaction(function () use ($actor, $assessment, $subStrandId, $clean): void {
            $existing = AssessmentLevel::query()->where('assessment_id', $assessment->id)->where('sub_strand_id', $subStrandId)->get()->keyBy('learner_id');

            foreach ($clean as $learnerId => $level) {
                $row = $existing->get($learnerId);

                if ($level === null) {
                    $row?->delete();

                    continue;
                }

                ($row ?? new AssessmentLevel)->forceFill([
                    'assessment_id' => $assessment->id,
                    'learner_id' => $learnerId,
                    'sub_strand_id' => $subStrandId,
                    'level' => $level->value,
                    'updated_by' => $actor->id,
                ])->save();
            }
        });

        return AssessmentLevel::query()->where('assessment_id', $assessment->id)->where('sub_strand_id', $subStrandId)->count();
    }

    /**
     * Levels for one criterion of the library rubric an assessment is scored with.
     *
     * @param  array<int|string, mixed>  $levels  learner id => "EE" | "ME" | "AE" | "BE" | "" (not set)
     * @return int how many learners have a level for this criterion
     *
     * @throws ValidationException
     */
    public function criterion(User $actor, Assessment $assessment, int $criterionId, array $levels): int
    {
        Gate::forUser($actor)->authorize('update', $assessment);

        if ($assessment->scoring !== Scoring::Criteria || ! RubricCriterion::query()->whereKey($criterionId)->where('rubric_id', $assessment->rubric_id)->exists()) {
            throw ValidationException::withMessages(['criterion_id' => __('assessments.choose_rubric')]);
        }

        $clean = $this->cleanLevels($assessment, $levels);

        DB::transaction(function () use ($actor, $assessment, $criterionId, $clean): void {
            $existing = AssessmentCriterionLevel::query()->where('assessment_id', $assessment->id)->where('rubric_criterion_id', $criterionId)->get()->keyBy('learner_id');

            foreach ($clean as $learnerId => $level) {
                $row = $existing->get($learnerId);

                if ($level === null) {
                    $row?->delete();

                    continue;
                }

                ($row ?? new AssessmentCriterionLevel)->forceFill([
                    'assessment_id' => $assessment->id,
                    'learner_id' => $learnerId,
                    'rubric_criterion_id' => $criterionId,
                    'level' => $level->value,
                    'updated_by' => $actor->id,
                ])->save();
            }
        });

        return AssessmentCriterionLevel::query()->where('assessment_id', $assessment->id)->where('rubric_criterion_id', $criterionId)->count();
    }

    /**
     * @param  array<int|string, mixed>  $levels
     * @return array<int, Level|null>
     *
     * @throws ValidationException
     */
    private function cleanLevels(Assessment $assessment, array $levels): array
    {
        $learnerIds = $this->learnerIds($assessment);
        $clean = [];

        foreach ($levels as $learnerId => $value) {
            $learnerId = (int) $learnerId;
            if (! isset($learnerIds[$learnerId])) {
                continue;
            }

            $value = is_scalar($value) ? (string) $value : '';
            $level = Level::tryFrom($value);

            if ($value !== '' && $level === null) {
                throw ValidationException::withMessages(["levels.{$learnerId}" => __('assessments.bad_level')]);
            }

            $clean[$learnerId] = $level;
        }

        return $clean;
    }

    /**
     * @return array<int, true>
     */
    private function learnerIds(Assessment $assessment): array
    {
        $class = SchoolClass::acrossSchools()->findOrFail($assessment->school_class_id);

        return array_fill_keys(AssessmentResults::learners($assessment, $class)->modelKeys(), true);
    }
}
