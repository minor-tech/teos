<?php

// app/Services/Ai/Readers/SbaScheduleReader.php

namespace App\Services\Ai\Readers;

use App\Enums\Grade;
use App\Enums\SbaToolType;
use App\Models\KnecExtraction;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * A KNEC circular's SBA schedule table (scanned pages too) -> one row per tool and set of dates: the
 * grade or level as written, TEOS grades, tool type, learning areas, learner variants, the date tools
 * open, the last date to upload scores, and the page. The document holds no learner data, so it may be
 * read in test mode. Nothing is saved until the super admin checks every row.
 */
class SbaScheduleReader
{
    /**
     * @param  list<array{media_type: string, data: string}>  $images  the PDF, or page photos
     */
    public function request(KnecExtraction $extraction, array $images, bool $photos): AiRequest
    {
        $where = $photos
            ? 'Each image is one page of the circular, in order. "page" is the number of the image the row is on (1 = the first image).'
            : '"page" is the page of the PDF the row is on (1 = the first page).';

        return new AiRequest(
            feature: 'knec.sba_schedule',
            userId: $extraction->requested_by,
            schoolId: null,
            system: <<<'TEXT'
                You read official circulars from the Kenya National Examinations Council (KNEC) for a teachers' app.
                Copy exactly what the document says; never add, guess or correct a date, grade or learning area. If a
                value is hard to read, give your best reading and set "unsure" to true. A person checks every row.
                TEXT,
            prompt: "Find the table that says when School Based Assessment (SBA) tools can be accessed and the last date to upload scores.\n"
                ."Give one row for each group of tools that share the same dates. When one grade has tools with different dates (often split by a dashed line), give one row per date, each with only its own learning areas.\n"
                ."Groups of learners (Regular Learners, Hearing Impairment, Visual Impairment, Physical Disabilities, SNE levels) are variants, never learning areas.\n"
                ."Keep each learning area's name whole, even when it contains a comma (\"Communication, Social and Literacy Skills\" is one learning area), and list every one in the cell.\n"
                .$where."\n"
                ."For each row:\n"
                ."- section: the row's number as printed (e.g. \"12.2\"), or \"\".\n"
                ."- level: the grade or level exactly as written (e.g. \"Grade 4\", \"Grade 3 and Foundation Level\", \"SNE Intermediate Level\").\n"
                ."- grades: the school grades it covers as numbers separated by commas (\"4, 5\"; PP1 and PP2 as \"PP1\", \"PP2\"); \"\" for special-needs levels that are not a grade.\n"
                .'- tool_type: "written_test", "project" (projects, practicals and performance tasks) or "integrated" (an integrated learning assessment).'."\n"
                ."- learning_areas: each learning area named for these tools, as written. When a tool's title names two learning areas joined by \"and\" (e.g. \"Mathematics and English Activities\"), list each one. [] for an integrated assessment of the whole class.\n"
                ."- variants: the groups of learners the tools are for, as written (e.g. \"Regular Learners\", \"Hearing Impairment\"); [] if none are listed.\n"
                ."- opens_on: the date the tools can be accessed, as YYYY-MM-DD.\n"
                ."- upload_by: the last date to upload scores, as YYYY-MM-DD.\n"
                ."- page: see above.\n"
                ."- unsure: true if anything in the row was hard to read.\n"
                .'Put anything important that doesn\'t fit (e.g. a table that continues on the next page) in "note".',
            schema: [
                'type' => 'object',
                'properties' => [
                    'rows' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'section' => ['type' => 'string'],
                                'level' => ['type' => 'string'],
                                'grades' => ['type' => 'string'],
                                'tool_type' => ['type' => 'string', 'enum' => array_map(fn (SbaToolType $type) => $type->value, SbaToolType::cases())],
                                'learning_areas' => ['type' => 'array', 'items' => ['type' => 'string']],
                                'variants' => ['type' => 'array', 'items' => ['type' => 'string']],
                                'opens_on' => ['type' => 'string'],
                                'upload_by' => ['type' => 'string'],
                                'page' => ['type' => 'integer'],
                                'unsure' => ['type' => 'boolean'],
                            ],
                            'required' => ['section', 'level', 'grades', 'tool_type', 'learning_areas', 'variants', 'opens_on', 'upload_by', 'page', 'unsure'],
                            'additionalProperties' => false,
                        ],
                    ],
                    'note' => ['type' => 'string'],
                ],
                'required' => ['rows', 'note'],
                'additionalProperties' => false,
            ],
            images: $images,
            learnerData: false,
        );
    }

    /**
     * Checks the answer's shape and tidies each row for the review screen. Values the reader got wrong are
     * kept as read (the review highlights them); only the shape must be right.
     *
     * @param  array<string, mixed>  $answer
     * @param  int  $pageOffset  added to each row's page (photos read a few at a time)
     * @return array{rows: list<array<string, mixed>>, note: string}
     *
     * @throws AiException
     */
    public function check(array $answer, int $pageOffset = 0): array
    {
        $validator = Validator::make($answer, [
            'rows' => ['present', 'array'],
            'rows.*' => ['array'],
            'rows.*.level' => ['nullable'],
            'rows.*.learning_areas' => ['nullable', 'array'],
            'rows.*.variants' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            throw new AiException(AiException::INVALID, 'The schedule answer has the wrong shape: '.$validator->errors()->first());
        }

        $rows = [];
        foreach (array_values((array) $answer['rows']) as $row) {
            $row = (array) $row;
            $page = is_numeric($row['page'] ?? null) ? (int) $row['page'] : null;

            $rows[] = [
                'section' => mb_substr(trim((string) ($row['section'] ?? '')), 0, 10),
                'level' => mb_substr(trim((string) ($row['level'] ?? '')), 0, 120),
                'grades' => self::gradeText((string) ($row['grades'] ?? '')),
                'tool_type' => SbaToolType::guess((string) ($row['tool_type'] ?? ''))?->value ?? '',
                'learning_areas' => self::texts($row['learning_areas'] ?? []),
                'variants' => self::texts($row['variants'] ?? []),
                'opens_on' => self::date((string) ($row['opens_on'] ?? '')),
                'upload_by' => self::date((string) ($row['upload_by'] ?? '')),
                'page' => $page !== null && $page > 0 ? $page + $pageOffset : null,
                'unsure' => (bool) ($row['unsure'] ?? false),
            ];
        }

        return ['rows' => $rows, 'note' => AiClient::note($answer['note'] ?? '')];
    }

    /**
     * "Grade 4 and Grade 5" / "4,5" / "PP1" -> "4, 5" / "PP1"; unreadable parts are kept for the review to flag.
     */
    public static function gradeText(string $text): string
    {
        $parts = preg_split('/\s*(?:,|;|\band\b|&)\s*/i', trim($text)) ?: [];
        $out = [];

        foreach ($parts as $part) {
            if (trim($part) === '') {
                continue;
            }

            $grade = Grade::parse(preg_replace('/^grades?\s*/i', '', trim($part)));
            $out[] = $grade === null ? trim($part) : ($grade->isPrePrimary() ? $grade->label() : (string) $grade->value);
        }

        return implode(', ', array_unique($out));
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $values): array
    {
        return array_values(array_filter(array_map(fn ($value) => mb_substr(trim((string) $value), 0, 100), is_array($values) ? $values : []), fn (string $value) => $value !== ''));
    }

    /**
     * A date as YYYY-MM-DD when it can be read ("3rd June 2024" too); otherwise as written.
     */
    private static function date(string $text): string
    {
        $text = trim($text);
        if ($text === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) === 1) {
            return $text;
        }

        try {
            return Carbon::parse((string) preg_replace('/(\d+)(st|nd|rd|th)\b/i', '$1', $text))->toDateString();
        } catch (Throwable) {
            return $text;
        }
    }
}
