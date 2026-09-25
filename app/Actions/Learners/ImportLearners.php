<?php

// app/Actions/Learners/ImportLearners.php

namespace App\Actions\Learners;

use App\Enums\Gender;
use App\Enums\LearnerStatus;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\LearnerPolicy;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Learners\LearnerNames;
use App\Support\Learners\ManagedClasses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Many learners at once into one class, from a pasted list, a spreadsheet or a scan:
 *
 * 1. draft(): turns what was read into learner rows (names split, genders read).
 * 2. review(): checks every row for the review screen. A learner whose admission number is already
 *    on the teacher's list (the school's, for a claimed school's admin) is skipped and shown as such,
 *    never overwritten.
 * 3. save(): after the teacher has looked at (and maybe fixed) the rows. Checked again; any problem
 *    in a ticked row stops the save with the problem shown on that row.
 */
class ImportLearners
{
    public const FIELDS = ['admission_number', 'first_name', 'middle_name', 'last_name', 'gender'];

    public const MAX_ROWS = 300;

    /**
     * @param  list<array<string, mixed>>  $read  rows with line, admission_number, gender and either full_name or first/middle/last_name
     * @return list<array{line: int|null, cells: array<string, string>, doubtful: list<string>}>
     */
    public function draft(array $read, bool $surnameFirst = false): array
    {
        $rows = [];

        foreach (array_slice($read, 0, self::MAX_ROWS) as $row) {
            $first = LearnerNames::tidy((string) ($row['first_name'] ?? ''));
            $middle = LearnerNames::tidy((string) ($row['middle_name'] ?? ''));
            $last = LearnerNames::tidy((string) ($row['last_name'] ?? ''));
            $full = (string) ($row['full_name'] ?? '');

            if ($first === '' && $last === '' && $full !== '') {
                ['first_name' => $first, 'middle_name' => $middle, 'last_name' => $last] = LearnerNames::split($full, $surnameFirst);
            } elseif ($middle === '' && str_contains($first, ' ') && $last !== '') {
                // "Other names" = "Amani Achieng": the first word is the first name.
                [$first, $middle] = explode(' ', $first, 2);
            }

            $rows[] = [
                'line' => isset($row['line']) ? (int) $row['line'] : null,
                'cells' => [
                    'admission_number' => LearnerNames::admission((string) ($row['admission_number'] ?? '')),
                    'first_name' => $first,
                    'middle_name' => $middle,
                    'last_name' => $last,
                    'gender' => LearnerNames::gender((string) ($row['gender'] ?? ''))?->value ?? '',
                ],
                'doubtful' => array_values(array_intersect(self::FIELDS, (array) ($row['doubtful'] ?? []))),
            ];
        }

        return $rows;
    }

    /**
     * Rows as the review screen shows them: problems per field, and "skip" for learners already added.
     *
     * @param  list<array{line: int|null, cells: array<string, string>, doubtful?: list<string>}>  $rows
     * @return list<array{line: int|null, cells: array<string, string>, doubtful: list<string>, problems: array<string, string>, skip: string|null}>
     */
    public function review(User $actor, array $rows): array
    {
        $existing = $this->existing($actor, array_column(array_column($rows, 'cells'), 'admission_number'));
        $seen = [];
        $result = [];

        foreach ($rows as $index => $row) {
            $key = mb_strtolower($row['cells']['admission_number']);
            $skip = $key !== '' && isset($existing[$key]) ? __('learners.import.already_added', ['name' => $existing[$key]]) : null;
            $problems = $skip === null ? $this->problems($row['cells']) : [];

            if ($skip === null && $key !== '' && ! isset($problems['admission_number'])) {
                if (isset($seen[$key])) {
                    $problems['admission_number'] = __('learners.import.same_as_row', ['row' => $seen[$key] + 1]);
                } else {
                    $seen[$key] = $index;
                }
            }

            $result[] = [
                'line' => $row['line'] ?? null,
                'cells' => $row['cells'],
                'doubtful' => $row['doubtful'] ?? [],
                'problems' => $problems,
                'skip' => $skip,
            ];
        }

        return $result;
    }

    /**
     * Saves the ticked rows into the class. Learners already on the list are skipped.
     *
     * @param  array<string, mixed>  $input  class_id, rows[i][admission_number|first_name|middle_name|last_name|gender|include]
     * @return array{added: int, skipped: list<string>}
     *
     * @throws ValidationException
     */
    public function save(User $actor, array $input, string $source): array
    {
        Gate::forUser($actor)->authorize('create', Learner::class);

        $class = ManagedClasses::find($actor, $input['class_id'] ?? null)
            ?? throw ValidationException::withMessages(['class_id' => __('learners.class_invalid')]);

        $rows = [];
        foreach (array_slice(is_array($input['rows'] ?? null) ? $input['rows'] : [], 0, self::MAX_ROWS, true) as $index => $row) {
            if (is_array($row) && filter_var($row['include'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $cells = [];
                foreach (self::FIELDS as $field) {
                    $cells[$field] = is_scalar($row[$field] ?? null) ? (string) $row[$field] : '';
                }
                $cells['admission_number'] = LearnerNames::admission($cells['admission_number']);
                foreach (['first_name', 'middle_name', 'last_name'] as $field) {
                    $cells[$field] = LearnerNames::tidy($cells[$field]);
                }
                $rows[(int) $index] = $cells;
            }
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['rows' => __('learners.import.nothing_ticked')]);
        }

        $existing = $this->existing($actor, array_column($rows, 'admission_number'));
        $errors = [];
        $seen = [];
        $toAdd = [];
        $skipped = [];

        foreach ($rows as $index => $cells) {
            $key = mb_strtolower($cells['admission_number']);

            if ($key !== '' && isset($existing[$key])) {
                $skipped[] = $cells['admission_number'];

                continue;
            }

            $problems = $this->problems($cells);

            if (! isset($problems['admission_number']) && isset($seen[$key])) {
                $problems['admission_number'] = __('learners.import.same_as_row', ['row' => $seen[$key] + 1]);
            }
            $seen[$key] ??= $index;

            foreach ($problems as $field => $message) {
                $errors["rows.{$index}.{$field}"] = $message;
            }

            $toAdd[] = $cells;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $this->store($actor, $class, $toAdd);

        Audit::record('learners.imported', $actor, $class, array_filter([
            'source' => $source,
            'added' => count($toAdd),
            'skipped' => $skipped ?: null,
        ]));

        return ['added' => count($toAdd), 'skipped' => $skipped];
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function store(User $actor, SchoolClass $class, array $rows): void
    {
        DB::transaction(fn () => app(CurrentSchool::class)->runFor($actor->school_id, function () use ($actor, $class, $rows): void {
            foreach ($rows as $cells) {
                $learner = (new Learner)->forceFill([
                    'school_id' => $actor->school_id,
                    'owner_id' => $actor->id,
                    'admission_number' => $cells['admission_number'],
                    'first_name' => $cells['first_name'],
                    'middle_name' => $cells['middle_name'] !== '' ? $cells['middle_name'] : null,
                    'last_name' => $cells['last_name'],
                    'gender' => $cells['gender'],
                    'status' => LearnerStatus::Active->value,
                ]);
                $learner->save();

                (new LearnerClass)->forceFill(['learner_id' => $learner->id, 'school_class_id' => $class->id, 'year' => $class->year])->save();
            }
        }));
    }

    /**
     * @param  array<string, string>  $cells
     * @return array<string, string> field => problem
     */
    public function problems(array $cells): array
    {
        $problems = [];

        if ($cells['admission_number'] === '') {
            $problems['admission_number'] = __('learners.import.need_admission');
        } elseif (mb_strlen($cells['admission_number']) > 30) {
            $problems['admission_number'] = __('learners.import.too_long', ['max' => 30]);
        }

        foreach (['first_name', 'last_name'] as $field) {
            if ($cells[$field] === '') {
                $problems[$field] = __('learners.import.need_'.$field);
            }
        }

        foreach (['first_name', 'middle_name', 'last_name'] as $field) {
            if (! isset($problems[$field]) && mb_strlen($cells[$field]) > 60) {
                $problems[$field] = __('learners.import.too_long', ['max' => 60]);
            }
        }

        if (Gender::tryFrom($cells['gender']) === null) {
            $problems['gender'] = __('learners.import.need_gender');
        }

        return $problems;
    }

    /**
     * Learners already on the list with these admission numbers: lower-cased number => full name.
     * The list is the school's for a claimed school's admin, otherwise the teacher's own.
     *
     * @param  list<string>  $admissionNumbers
     * @return array<string, string>
     */
    private function existing(User $actor, array $admissionNumbers): array
    {
        $numbers = array_values(array_unique(array_filter(array_map('mb_strtolower', $admissionNumbers))));

        if ($numbers === []) {
            return [];
        }

        return Learner::acrossSchools()
            ->where('school_id', $actor->school_id)
            ->when(! LearnerPolicy::managesSchoolLearners($actor), fn (Builder $query) => $query->where('owner_id', $actor->id))
            ->where(fn (Builder $query) => $query->whereIn(DB::raw('lower(admission_number)'), $numbers))
            ->get(['admission_number', 'first_name', 'middle_name', 'last_name'])
            ->mapWithKeys(fn (Learner $learner) => [mb_strtolower($learner->admission_number) => $learner->full_name])
            ->all();
    }
}
