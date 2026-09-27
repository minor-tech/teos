<?php

// app/Support/Knec/OfficialDocuments.php

namespace App\Support\Knec;

use App\Enums\KnecDocumentType;
use App\Enums\SbaToolType;
use App\Models\KnecDocument;
use App\Models\SbaScheduleEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The first two KNEC documents, shipped in docs/knec, with their details as printed, and the SBA
 * schedule of the 2024 circular (section 12.0, pages 3–4) exactly as the circular gives it. Loaded by
 * `php artisan teos:knec-documents --load` (and by the demo data when they aren't there yet).
 * Loading twice adds nothing.
 */
final class OfficialDocuments
{
    public const CIRCULAR_2024 = 'KNEC/GEN/TD/CIR/CBA/2024/001';

    /**
     * @return list<array{file: string, title: string, issuer: string, reference: string|null, issued_on: string, type: KnecDocumentType, grades: list<int>, source_url: string|null}>
     */
    public static function documents(): array
    {
        return [
            [
                // Title page and forewords; ©2021. No issue date is printed: the date is the PDF's own creation date (17 June 2021).
                'file' => 'docs/knec/CBA-Age-Based-Regular-Framework.pdf',
                'title' => 'Competency Based Assessment Framework for Early Years Education (CBAF-EYE)',
                'issuer' => 'KNEC',
                'reference' => null,
                'issued_on' => '2021-06-17',
                'type' => KnecDocumentType::Framework,
                // Early Years Education: pre-primary and lower primary.
                'grades' => [-1, 0, 1, 2, 3],
                'source_url' => null,
            ],
            [
                'file' => 'docs/knec/Grade-3-4-and-5-SBAs.pdf',
                'title' => 'Administration of the year 2024 Competency Based Assessments',
                'issuer' => 'KNEC',
                'reference' => self::CIRCULAR_2024,
                'issued_on' => '2024-03-06',
                'type' => KnecDocumentType::Circular,
                'grades' => [3, 4, 5],
                'source_url' => null,
            ],
        ];
    }

    /**
     * Circular KNEC/GEN/TD/CIR/CBA/2024/001, section 12.0 "The tools will be accessed as shown below".
     * Where one grade's tools have different dates (12.2, 12.3) they are separate entries.
     *
     * @return list<array<string, mixed>>
     */
    public static function schedule2024(): array
    {
        $variants = ['Regular Learners', 'Hearing Impairment', 'Visual Impairment', 'Physical Disabilities'];

        return [
            ['section' => '12.1', 'page' => 3, 'level_label' => 'Grade 3 and Foundation Level', 'grades' => [3], 'tool_type' => SbaToolType::Integrated, 'learning_areas' => [], 'learner_variants' => [...$variants, 'SNE Foundation Level'], 'opens_on' => '2024-06-03', 'upload_by' => '2024-07-31', 'notes' => 'Integrated Learning Assessment'],
            ['section' => '12.2', 'page' => 3, 'level_label' => 'Grade 4', 'grades' => [4], 'tool_type' => SbaToolType::Project, 'learning_areas' => ['Agriculture & Nutrition'], 'learner_variants' => null, 'opens_on' => '2024-05-02', 'upload_by' => '2024-07-31', 'notes' => null],
            ['section' => '12.2', 'page' => 3, 'level_label' => 'Grade 4', 'grades' => [4], 'tool_type' => SbaToolType::Project, 'learning_areas' => ['Creative Arts & Sports', 'Science & Technology'], 'learner_variants' => null, 'opens_on' => '2024-07-01', 'upload_by' => '2024-07-31', 'notes' => null],
            ['section' => '12.3', 'page' => 3, 'level_label' => 'Grade 5', 'grades' => [5], 'tool_type' => SbaToolType::Project, 'learning_areas' => ['Agriculture & Nutrition'], 'learner_variants' => null, 'opens_on' => '2024-05-02', 'upload_by' => '2024-07-31', 'notes' => null],
            ['section' => '12.3', 'page' => 3, 'level_label' => 'Grade 5', 'grades' => [5], 'tool_type' => SbaToolType::Project, 'learning_areas' => ['Creative Arts & Sports', 'Social Studies', 'Science & Technology'], 'learner_variants' => null, 'opens_on' => '2024-07-01', 'upload_by' => '2024-07-31', 'notes' => null],
            ['section' => '12.4', 'page' => 3, 'level_label' => 'SNE Intermediate Level', 'grades' => [], 'tool_type' => SbaToolType::Project, 'learning_areas' => ['Communication, Social and Literacy Skills', 'Daily Living Skills and Religious Education', 'Sensory Motor Integration', 'Creative Activities', 'Numeracy Activities', 'Environmental Activities', 'Psychomotor Activities'], 'learner_variants' => null, 'opens_on' => '2024-07-01', 'upload_by' => '2024-07-31', 'notes' => 'Performance tasks'],
            ['section' => '12.5', 'page' => 3, 'level_label' => 'Grade 3', 'grades' => [3], 'tool_type' => SbaToolType::WrittenTest, 'learning_areas' => ['Mathematics Activities', 'English Activities'], 'learner_variants' => $variants, 'opens_on' => '2024-09-30', 'upload_by' => '2024-10-24', 'notes' => 'The circular lists "Mathematics and English Activities".'],
            ['section' => '12.6', 'page' => 3, 'level_label' => 'SNE Foundation Level', 'grades' => [], 'tool_type' => SbaToolType::Project, 'learning_areas' => ['Activities of Daily Living', 'Communication, Social and Pre-Literacy Skills'], 'learner_variants' => null, 'opens_on' => '2024-09-30', 'upload_by' => '2024-10-24', 'notes' => 'Performance tasks'],
            ['section' => '12.7', 'page' => 4, 'level_label' => 'Grade 4 and Grade 5', 'grades' => [4, 5], 'tool_type' => SbaToolType::WrittenTest, 'learning_areas' => ['Mathematics', 'English', 'Kiswahili', 'Kenyan Sign Language', 'Agriculture & Nutrition', 'Science & Technology', 'Social Studies', 'Religious Education (CRE/IRE/HRE)', 'Creative Arts'], 'learner_variants' => null, 'opens_on' => '2024-09-30', 'upload_by' => '2024-10-24', 'notes' => null],
        ];
    }

    /**
     * Adds whatever is missing: the documents (their PDFs copied from docs/knec) and the 2024 circular's
     * schedule entries. Returns the rows it made, so the demo data can remove exactly those.
     *
     * @return list<Model>
     */
    public static function load(): array
    {
        $made = [];

        DB::transaction(function () use (&$made): void {
            foreach (self::documents() as $details) {
                $document = self::find($details);

                if ($document === null) {
                    $path = base_path($details['file']);
                    if (! is_file($path)) {
                        continue;
                    }

                    $document = (new KnecDocument)->forceFill([
                        'title' => $details['title'],
                        'issuer' => $details['issuer'],
                        'reference' => $details['reference'],
                        'issued_on' => $details['issued_on'],
                        'type' => $details['type']->value,
                        'source_url' => $details['source_url'],
                        'file_path' => KnecFiles::storeFrom($path),
                        'file_name' => basename($path),
                        'file_size' => (int) filesize($path),
                        'pages' => KnecFiles::countPages($path),
                    ]);
                    $document->save();
                    $document->syncGrades($details['grades']);
                    $made[] = $document;
                }

                if ($details['reference'] === self::CIRCULAR_2024) {
                    $made = [...$made, ...self::loadSchedule($document)];
                }
            }
        });

        return $made;
    }

    /**
     * The document already in TEOS: by reference, or by title when it has none.
     *
     * @param  array{title: string, reference: string|null}  $details
     */
    public static function find(array $details): ?KnecDocument
    {
        return KnecDocument::query()
            ->when($details['reference'] !== null, fn ($query) => $query->where('reference', $details['reference']), fn ($query) => $query->where('title', $details['title']))
            ->first();
    }

    /**
     * @return list<SbaScheduleEntry>
     */
    private static function loadSchedule(KnecDocument $circular): array
    {
        $existing = SbaScheduleEntry::query()->where('knec_document_id', $circular->id)->get();
        $made = [];

        foreach (self::schedule2024() as $row) {
            $values = [...$row, 'tool_type' => $row['tool_type']->value];

            if ($existing->contains(fn (SbaScheduleEntry $entry) => ExtractionReview::same($entry, $values))) {
                continue;
            }

            $entry = (new SbaScheduleEntry)->forceFill([...$values, 'knec_document_id' => $circular->id]);
            $entry->save();
            $made[] = $entry;
        }

        return $made;
    }
}
