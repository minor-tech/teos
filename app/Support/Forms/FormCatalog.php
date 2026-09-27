<?php

// app/Support/Forms/FormCatalog.php

namespace App\Support\Forms;

use App\Enums\Grade;

/**
 * Every form TEOS fills. The fields follow the official documents (the KJSEA and KPSEA leaving certificates,
 * the TSC Teacher Lesson Attendance Register) and, for the termly report, the KNEC CBA Framework's School Year
 * Report (section 5.2.2). Until an official template is uploaded and mapped, each prints on a TEOS layout and
 * is labelled "TEOS template".
 */
final class FormCatalog
{
    public const KJSEA = 'kjsea_certificate';

    public const KPSEA = 'kpsea_certificate';

    public const TLAR = 'tlar';

    public const TERMLY_REPORT = 'termly_report';

    /**
     * The seven core competencies of the Basic Education Curriculum Framework, as listed in the KNEC CBA
     * Framework (2021), section 3.5.
     *
     * @return array<string, string>
     */
    public static function competencies(): array
    {
        return __('forms.competencies');
    }

    /**
     * The national values on the KJSEA certificate.
     *
     * @return array<string, string>
     */
    public static function values(): array
    {
        return __('forms.values');
    }

    /**
     * @return list<FormDefinition>
     */
    public static function all(): array
    {
        return [self::kjsea(), self::kpsea(), self::tlar(), self::termlyReport()];
    }

    public static function find(string $key): ?FormDefinition
    {
        foreach (self::all() as $definition) {
            if ($definition->key === $key) {
                return $definition;
            }
        }

        return null;
    }

    private static function kjsea(): FormDefinition
    {
        $label = fn (string $key) => __('forms.fields.'.$key);

        return new FormDefinition(self::KJSEA, FormDefinition::LEARNER, [Grade::Nine], [
            FormField::auto('school_name', 'school.name', $label('school_name')),
            FormField::auto('learner_name', 'learner.full_name', $label('learner_name')),
            FormField::auto('upi', 'learner.upi', $label('upi')),
            FormField::auto('date_of_birth', 'learner.date_of_birth', $label('date_of_birth')),
            FormField::auto('assessment_number', 'learner.assessment_or_index', $label('assessment_or_index')),
            FormField::auto('year_completed', 'year', $label('year_completed')),
            FormField::auto('head_name', 'school.head_name', $label('head_name')),
            FormField::ticks('competencies', $label('competencies'), self::competencies()),
            FormField::ticks('values', $label('values'), self::values()),
            FormField::ai('pci_citizenship', $label('pci_citizenship'), 300),
            FormField::ai('pci_health', $label('pci_health'), 300),
            FormField::ai('pci_life_skills', $label('pci_life_skills'), 300),
            FormField::ai('pci_social_economic', $label('pci_social_economic'), 300),
            FormField::ai('cocurricular', $label('cocurricular'), 300),
        ], issued: true, numberPrefix: 'KJSEA', officialFile: 'docs/templates/KJSEA_SCHOOL_LEAVING_CERTIFICATE.pdf');
    }

    private static function kpsea(): FormDefinition
    {
        $label = fn (string $key) => __('forms.fields.'.$key);

        return new FormDefinition(self::KPSEA, FormDefinition::LEARNER, [Grade::Six], [
            FormField::auto('assessment_number', 'learner.assessment_number', $label('assessment_number')),
            FormField::auto('learner_name', 'learner.full_name', $label('learner_name')),
            FormField::auto('date_of_birth', 'learner.date_of_birth', $label('date_of_birth')),
            FormField::auto('school_name', 'school.name', $label('school_name')),
            FormField::auto('admitted_on', 'learner.admitted_on', $label('admitted_on')),
            FormField::auto('admitted_grade', 'learner.admitted_grade', $label('admitted_grade')),
            FormField::auto('left_on', 'learner.left_on', $label('left_on')),
            FormField::auto('left_grade', 'learner.left_grade', $label('left_grade')),
            FormField::input('course_completed', $label('course_completed'), 120),
            FormField::auto('head_name', 'school.head_name', $label('head_name')),
            FormField::ai('head_report', $label('head_report'), 500),
            FormField::ai('behaviour_report', $label('behaviour_report'), 500),
            FormField::ai('csl', $label('csl'), 400),
        ], issued: true, numberPrefix: 'KPSEA', officialFile: 'docs/templates/KPSEA_LEAVING_CERT.pdf');
    }

    private static function tlar(): FormDefinition
    {
        $label = fn (string $key) => __('forms.fields.'.$key);

        return new FormDefinition(self::TLAR, FormDefinition::CLASS_WEEK, null, [
            FormField::auto('school_name', 'school.name', $label('school_name')),
            FormField::auto('class_name', 'class.name', $label('class_name')),
            FormField::auto('year', 'year', $label('year')),
            FormField::auto('term', 'term.name', $label('term')),
            FormField::auto('week', 'week', $label('week')),
        ], issued: false, numberPrefix: 'TLAR', officialFile: 'docs/templates/TLAR.pdf');
    }

    private static function termlyReport(): FormDefinition
    {
        $label = fn (string $key) => __('forms.fields.'.$key);

        return new FormDefinition(self::TERMLY_REPORT, FormDefinition::LEARNER, null, [
            FormField::auto('school_name', 'school.name', $label('school_name')),
            FormField::auto('learner_name', 'learner.full_name', $label('learner_name')),
            FormField::auto('admission_number', 'learner.admission_number', $label('admission_number')),
            FormField::auto('class_name', 'class.name', $label('class_name')),
            FormField::auto('term', 'term.name', $label('term')),
            FormField::auto('attendance', 'attendance.summary', $label('attendance')),
            FormField::ticks('competencies', $label('competencies'), self::competencies()),
            FormField::ticks('values', $label('values'), self::values()),
            FormField::ai('cocurricular', $label('cocurricular'), 300),
            FormField::ai('class_teacher_comment', $label('class_teacher_comment'), 500),
            FormField::ai('head_comment', $label('head_comment'), 300),
            FormField::input('closing_date', $label('closing_date'), 30),
            FormField::input('opening_date', $label('opening_date'), 30),
            FormField::auto('head_name', 'school.head_name', $label('head_name')),
        ], issued: true, numberPrefix: 'RPT');
    }
}
