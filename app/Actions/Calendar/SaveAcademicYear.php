<?php

// app/Actions/Calendar/SaveAcademicYear.php

namespace App\Actions\Calendar;

use App\Models\AcademicYear;
use App\Models\Term;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates or edits a year of the national calendar with its three terms.
 * Checks: each term ends after it starts; a half-term is complete and inside its term;
 * terms don't overlap and run 1 → 2 → 3.
 */
class SaveAcademicYear
{
    /**
     * @param  array<string, mixed>  $input  year, terms[1..3][starts_on, ends_on, half_term_starts_on, half_term_ends_on]
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $input, ?AcademicYear $existing = null): AcademicYear
    {
        Gate::forUser($actor)->authorize('manage', AcademicYear::class);

        $rules = [
            'year' => ['required', 'integer', 'between:2020,2100', Rule::unique('academic_years', 'year')->ignore($existing?->id)],
        ];

        foreach ([1, 2, 3] as $n) {
            $rules["terms.{$n}.starts_on"] = ['required', 'date_format:Y-m-d'];
            $rules["terms.{$n}.ends_on"] = ['required', 'date_format:Y-m-d', "after:terms.{$n}.starts_on"];
            $rules["terms.{$n}.half_term_starts_on"] = ['nullable', 'date_format:Y-m-d', "required_with:terms.{$n}.half_term_ends_on"];
            $rules["terms.{$n}.half_term_ends_on"] = ['nullable', 'date_format:Y-m-d', "required_with:terms.{$n}.half_term_starts_on", "after_or_equal:terms.{$n}.half_term_starts_on"];
        }

        $data = Validator::make($input, $rules, [
            'terms.*.ends_on.after' => __('calendar.errors.ends_before_start'),
            'terms.*.half_term_ends_on.after_or_equal' => __('calendar.errors.half_term_order'),
        ])->validate();

        $this->checkOrder($data['terms']);

        return DB::transaction(function () use ($actor, $data, $existing): AcademicYear {
            $year = $existing ?? new AcademicYear;
            $year->forceFill(['year' => (int) $data['year']])->save();

            foreach ([1, 2, 3] as $n) {
                $term = Term::query()->where('academic_year_id', $year->id)->where('number', $n)->first() ?? new Term;
                $term->forceFill([
                    'academic_year_id' => $year->id,
                    'number' => $n,
                    'starts_on' => $data['terms'][$n]['starts_on'],
                    'ends_on' => $data['terms'][$n]['ends_on'],
                    'half_term_starts_on' => $data['terms'][$n]['half_term_starts_on'] ?? null,
                    'half_term_ends_on' => $data['terms'][$n]['half_term_ends_on'] ?? null,
                ])->save();
            }

            Audit::record($existing ? 'calendar.updated' : 'calendar.created', $actor, $year, ['year' => $year->year]);

            return $year->load('terms');
        });
    }

    /**
     * Half-terms inside their term; terms in order without overlapping.
     *
     * @param  array<int, array<string, string|null>>  $terms
     *
     * @throws ValidationException
     */
    private function checkOrder(array $terms): void
    {
        $errors = [];

        foreach ([1, 2, 3] as $n) {
            $start = Carbon::parse($terms[$n]['starts_on']);
            $end = Carbon::parse($terms[$n]['ends_on']);

            if (! empty($terms[$n]['half_term_starts_on'])) {
                $halfStart = Carbon::parse($terms[$n]['half_term_starts_on']);
                $halfEnd = Carbon::parse((string) $terms[$n]['half_term_ends_on']);

                if ($halfStart->lt($start) || $halfEnd->gt($end)) {
                    $errors["terms.{$n}.half_term_starts_on"] = __('calendar.errors.half_term_outside', ['term' => $n]);
                }
            }

            if ($n > 1 && $start->lte(Carbon::parse($terms[$n - 1]['ends_on']))) {
                $errors["terms.{$n}.starts_on"] = __('calendar.errors.overlap', ['term' => $n, 'previous' => $n - 1]);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
