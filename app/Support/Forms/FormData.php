<?php

// app/Support/Forms/FormData.php

namespace App\Support\Forms;

use App\Models\Learner;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Support\Assessment\LearnerProgress;
use Illuminate\Support\Carbon;

/**
 * The values of a form's auto fields, from what TEOS already has: the school (name, head of institution), the
 * learner's record, the class, the year and term, and the learner's attendance. A missing value is "" and the
 * form shows the field as still to fill in the learner record.
 */
final class FormData
{
    /**
     * Every data source an auto field or an official template's field can use: key => label.
     *
     * @return array<string, string>
     */
    public static function sources(): array
    {
        return __('forms.sources');
    }

    /**
     * @return array<string, string> source => value, for the definition's auto fields
     */
    public static function auto(FormDefinition $definition, School $school, ?Learner $learner, ?SchoolClass $class, int $year, ?Term $term): array
    {
        $values = [];

        foreach ($definition->fieldsOfKind(FormField::AUTO) as $field) {
            $values[$field->key] = self::value((string) $field->source, $school, $learner, $class, $year, $term);
        }

        return $values;
    }

    public static function value(string $source, School $school, ?Learner $learner, ?SchoolClass $class, int $year, ?Term $term): string
    {
        $date = fn (?Carbon $value) => $value?->translatedFormat('j F Y') ?? '';

        return match ($source) {
            'school.name' => $school->name,
            'school.county' => $school->county,
            'school.head_name' => (string) $school->head_name,
            'learner.full_name' => (string) $learner?->full_name,
            'learner.first_name' => (string) $learner?->first_name,
            'learner.admission_number' => (string) $learner?->admission_number,
            'learner.gender' => (string) $learner?->gender->label(),
            'learner.upi' => (string) $learner?->upi,
            'learner.date_of_birth' => $date($learner?->date_of_birth),
            'learner.birth_certificate_number' => (string) $learner?->birth_certificate_number,
            'learner.assessment_number' => (string) $learner?->assessment_number,
            'learner.kpsea_index_number' => (string) $learner?->kpsea_index_number,
            'learner.assessment_or_index' => (string) ($learner?->assessment_number ?: $learner?->kpsea_index_number),
            'learner.admitted_on' => $date($learner?->admitted_on),
            'learner.admitted_grade' => (string) $learner?->admitted_grade?->label(),
            'learner.left_on' => $date($learner?->left_on),
            'learner.left_grade' => (string) $learner?->left_grade?->label(),
            'learner.guardian_name' => (string) $learner?->guardian_name,
            'class.name' => (string) $class?->name,
            'class.grade' => (string) $class?->grade->label(),
            'year' => (string) $year,
            'term.name' => $term !== null ? __('forms.term_name', ['number' => $term->number, 'year' => $year]) : '',
            'attendance.summary' => $learner !== null ? self::attendance($learner, $year, $term) : '',
            'today' => now()->translatedFormat('j F Y'),
            default => '',
        };
    }

    /**
     * "58 of 62 days (94%)" from the Class register, for the term when there is one.
     */
    private static function attendance(Learner $learner, int $year, ?Term $term): string
    {
        $summary = LearnerProgress::attendance($learner, $year, $term?->starts_on?->toDateString(), $term?->ends_on?->toDateString());

        return $summary['marked'] === 0
            ? ''
            : __('forms.attendance_line', ['present' => $summary['present'] + $summary['late'], 'days' => $summary['marked'], 'rate' => $summary['rate']]);
    }
}
