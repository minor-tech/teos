<?php

// app/Actions/Learners/SaveLearner.php

namespace App\Actions\Learners;

use App\Enums\Gender;
use App\Enums\Grade;
use App\Enums\LearnerStatus;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\LearnerPolicy;
use App\Support\Audit;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates or edits a learner and sets their class for that class's year (one class per year).
 * Admission numbers are unique per school in a claimed school, per teacher for own learners;
 * the check ignores case and surrounding spaces. Leading zeros are kept.
 */
class SaveLearner
{
    /**
     * @param  array<string, mixed>  $input  admission_number, first_name, middle_name, last_name, gender, status, class_id
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $input, ?Learner $existing = null): Learner
    {
        $existing === null
            ? Gate::forUser($actor)->authorize('create', Learner::class)
            : Gate::forUser($actor)->authorize('update', $existing);

        $schoolMode = LearnerPolicy::managesSchoolLearners($actor);
        $ownerId = $existing?->owner_id ?? $actor->id;

        $data = Validator::make($input, [
            'admission_number' => ['required', 'string', 'max:30'],
            'first_name' => ['required', 'string', 'max:60'],
            'middle_name' => ['nullable', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'status' => ['nullable', Rule::enum(LearnerStatus::class)],
            'class_id' => ['required', 'integer'],
            ...self::recordRules(),
        ])->validate();

        $admission = trim($data['admission_number']);

        return DB::transaction(fn () => app(CurrentSchool::class)->runFor($actor->school_id, function () use ($actor, $data, $existing, $schoolMode, $ownerId, $admission): Learner {
            $class = SchoolClass::acrossSchools()
                ->where('school_id', $actor->school_id)
                ->when(! $schoolMode, fn ($query) => $query->where('owner_id', $ownerId))
                ->find((int) $data['class_id']);

            if ($class === null) {
                throw ValidationException::withMessages(['class_id' => __('learners.class_invalid')]);
            }

            $duplicate = Learner::acrossSchools()
                ->where('school_id', $actor->school_id)
                ->whereRaw('lower(admission_number) = ?', [mb_strtolower($admission)])
                ->when(! $schoolMode, fn ($query) => $query->where('owner_id', $ownerId))
                ->when($existing !== null, fn ($query) => $query->whereKeyNot($existing->id))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['admission_number' => __('learners.duplicate')]);
            }

            $learner = $existing ?? new Learner;
            $learner->forceFill([
                'school_id' => $actor->school_id,
                'owner_id' => $ownerId,
                'admission_number' => $admission,
                'first_name' => trim($data['first_name']),
                'middle_name' => trim((string) ($data['middle_name'] ?? '')) ?: null,
                'last_name' => trim($data['last_name']),
                'gender' => $data['gender'],
                'status' => $data['status'] ?? $existing?->status->value ?? LearnerStatus::Active->value,
                ...self::recordValues($data),
            ])->save();

            $row = LearnerClass::query()->where('learner_id', $learner->id)->where('year', $class->year)->first() ?? new LearnerClass;
            $row->forceFill(['learner_id' => $learner->id, 'school_class_id' => $class->id, 'year' => $class->year])->save();

            Audit::record($existing ? 'learner.updated' : 'learner.created', $actor, $learner, ['class_id' => $class->id]);

            return $learner;
        }));
    }

    /**
     * Rules for the learner record fields (all optional). Shared with the learner details upload.
     *
     * @return array<string, list<mixed>>
     */
    public static function recordRules(): array
    {
        $code = ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\/\-\s]+$/'];

        return [
            'upi' => $code,
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1990-01-01'],
            'birth_certificate_number' => $code,
            'assessment_number' => $code,
            'kpsea_index_number' => $code,
            'admitted_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'admitted_grade' => ['nullable', Rule::enum(Grade::class)],
            'left_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'left_grade' => ['nullable', Rule::enum(Grade::class)],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s]+$/'],
        ];
    }

    /**
     * The record fields that were sent (a field not sent keeps its value; an empty one is cleared).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function recordValues(array $data): array
    {
        $values = [];

        foreach (Learner::SENSITIVE as $field) {
            if (array_key_exists($field, $data)) {
                $value = is_string($data[$field]) ? trim($data[$field]) : $data[$field];
                $values[$field] = $value === '' ? null : $value;
            }
        }

        return $values;
    }
}
