<?php

// app/Actions/Learners/ImportLearnerDetails.php

namespace App\Actions\Learners;

use App\Enums\Grade;
use App\Models\Learner;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use App\Support\Learners\LearnerNames;
use App\Support\Learners\LearnerSheet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * The learner record fields from Excel or CSV: one row per learner, found by admission number among the
 * learners the teacher manages; any of the record columns (UPI, date of birth, assessment numbers, admission
 * and leaving dates and grades, parent or guardian). A blank cell changes nothing. Checked on a preview first.
 */
class ImportLearnerDetails
{
    /** Column titles => field (titles compared in lower case, spaces and dots as underscores). */
    public const COLUMNS = [
        'admission_number' => ['admission_number', 'adm_no', 'adm', 'admission_no'],
        'upi' => ['upi', 'unique_personal_identifier'],
        'date_of_birth' => ['date_of_birth', 'dob', 'birth_date'],
        'birth_certificate_number' => ['birth_certificate_number', 'birth_cert_no', 'birth_certificate', 'birth_cert'],
        'assessment_number' => ['assessment_number', 'knec_assessment_number', 'assessment_no'],
        'kpsea_index_number' => ['kpsea_index_number', 'kpsea_index', 'index_number', 'index_no'],
        'admitted_on' => ['admitted_on', 'date_admitted', 'admission_date'],
        'admitted_grade' => ['admitted_grade', 'grade_admitted'],
        'left_on' => ['left_on', 'date_left'],
        'left_grade' => ['left_grade', 'grade_left'],
        'guardian_name' => ['guardian_name', 'parent_name', 'parent_guardian', 'parent/guardian'],
        'guardian_phone' => ['guardian_phone', 'parent_phone', 'phone'],
    ];

    /**
     * @return list<string>
     */
    public static function template(): array
    {
        return array_keys(self::COLUMNS);
    }

    /**
     * Reads the file and checks each row. Nothing is saved.
     *
     * @return array{rows: list<array{line: int, admission_number: string, learner_id: int|null, name: string|null, values: array<string, mixed>, problems: list<string>}>, error: string|null}
     */
    public function preview(User $actor, string $path, string $extension): array
    {
        Gate::forUser($actor)->authorize('create', Learner::class);

        $read = LearnerSheet::read($path, $extension);
        if ($read['error'] !== null) {
            return ['rows' => [], 'error' => $read['error']];
        }

        $lines = $read['rows'];
        $headerLine = array_key_first($lines);
        $mapping = [];
        foreach ($lines[$headerLine] as $index => $title) {
            $key = str_replace([' ', '.', '-'], '_', mb_strtolower(trim($title)));
            foreach (self::COLUMNS as $field => $aliases) {
                if (in_array($key, $aliases, true) && ! in_array($field, $mapping, true)) {
                    $mapping[$index] = $field;
                }
            }
        }
        unset($lines[$headerLine]);

        if (! in_array('admission_number', $mapping, true) || count($mapping) < 2) {
            return ['rows' => [], 'error' => __('learners.details.bad_header')];
        }

        $learners = Learner::query()->get(['id', 'school_id', 'owner_id', 'admission_number', 'first_name', 'middle_name', 'last_name'])
            ->keyBy(fn (Learner $learner) => mb_strtolower(LearnerNames::admission($learner->admission_number)));
        $rows = [];

        foreach ($lines as $line => $cells) {
            $values = [];
            foreach ($mapping as $index => $field) {
                $values[$field] = trim((string) ($cells[$index] ?? ''));
            }

            $admission = LearnerNames::admission($values['admission_number']);
            unset($values['admission_number']);
            $values = array_filter($values, fn ($value) => $value !== '');
            $values = self::normalise($values);
            $learner = $learners->get(mb_strtolower($admission));

            $problems = [];
            if ($learner === null) {
                $problems[] = __('learners.details.not_found', ['number' => $admission]);
            }
            $validator = Validator::make($values, SaveLearner::recordRules());
            foreach ($validator->errors()->keys() as $field) {
                $problems[] = __('learners.details.bad_value', ['field' => __('learners.record.'.$field), 'value' => (string) ($values[$field] ?? '')]);
            }

            $rows[] = [
                'line' => $line,
                'admission_number' => $admission,
                'learner_id' => $learner?->id,
                'name' => $learner?->full_name,
                'values' => $values,
                'problems' => $problems,
            ];
        }

        return ['rows' => $rows, 'error' => $rows === [] ? __('learners.import.empty') : null];
    }

    /**
     * Saves the rows without problems. Returns how many learners were updated.
     *
     * @param  list<array{learner_id: int|null, values: array<string, mixed>, problems: list<string>}>  $rows
     */
    public function save(User $actor, array $rows): int
    {
        Gate::forUser($actor)->authorize('create', Learner::class);
        $saved = 0;

        DB::transaction(function () use ($actor, $rows, &$saved): void {
            app(CurrentSchool::class)->runFor((int) $actor->school_id, function () use ($actor, $rows, &$saved): void {
                foreach ($rows as $row) {
                    if ($row['problems'] !== [] || $row['learner_id'] === null || $row['values'] === []) {
                        continue;
                    }

                    $learner = Learner::query()->find($row['learner_id']);
                    if ($learner === null || ! Gate::forUser($actor)->allows('update', $learner)) {
                        continue;
                    }

                    $learner->forceFill(SaveLearner::recordValues($row['values']))->save();
                    $saved++;
                }
            });
        });

        Audit::record('learner.details_imported', $actor, null, ['learners' => $saved]);

        return $saved;
    }

    /**
     * Dates as YYYY-MM-DD (Excel serial numbers and day/month/year read too), grades as numbers.
     *
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     */
    private static function normalise(array $values): array
    {
        foreach (['date_of_birth', 'admitted_on', 'left_on'] as $field) {
            if (! isset($values[$field])) {
                continue;
            }
            $text = $values[$field];

            try {
                if (preg_match('/^\d{5}$/', $text) === 1) {
                    $values[$field] = Carbon::create(1899, 12, 30)->addDays((int) $text)->toDateString();
                } elseif (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $text, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
                    $values[$field] = Carbon::create((int) $parts[3], (int) $parts[2], (int) $parts[1])->toDateString();
                }
            } catch (Throwable) {
                // Left as written: the check marks it.
            }
        }

        foreach (['admitted_grade', 'left_grade'] as $field) {
            if (isset($values[$field])) {
                $values[$field] = Grade::parse($values[$field])?->value ?? $values[$field];
            }
        }

        return $values;
    }
}
