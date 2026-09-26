<?php

// app/Services/Ai/Readers/MarkListReader.php

namespace App\Services\Ai\Readers;

use App\Models\Assessment;
use App\Models\Scan;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;
use Illuminate\Support\Facades\Validator;

/**
 * A mark sheet (a list of learners with marks) or script covers (one photo per script, one total on
 * each) -> admission number, name and mark as written. Only the photos and the assessment's maximum
 * are sent; marks are matched to the class on TEOS's side, and the teacher checks every one.
 */
class MarkListReader implements ScanReader
{
    public function __construct(private bool $scriptCovers = false) {}

    public static function scriptCovers(): self
    {
        return new self(scriptCovers: true);
    }

    public function request(Scan $scan, array $images): AiRequest
    {
        $outOf = (int) ($scan->contextValue('out_of') ?? Assessment::acrossSchools()->find((int) $scan->contextValue('assessment_id'))?->out_of ?? 100);

        $task = $this->scriptCovers
            ? "Each photo is the cover of one learner's answer script. Read the learner on it and the TOTAL mark written on the cover (not the marks per question)."
            : 'This is a mark list: learners down the side with their mark. Read every learner in order (the photos are pages of one list, in order).';

        return new AiRequest(
            feature: $this->scriptCovers ? 'scan.script_cover' : 'scan.mark_sheet',
            userId: $scan->user_id,
            schoolId: $scan->school_id,
            system: <<<'TEXT'
                You read photos of marks for teachers at Kenyan Junior Schools. Copy exactly what is written.
                Never guess or correct a mark: when a digit could be read two ways (1 or 7, 4 or 9, 3 or 8, 5 or 6), or a
                mark is crossed out and rewritten, give your best reading and set "unsure" to true. The teacher checks every row.
                TEXT,
            prompt: $task."\n"
                ."Marks are out of {$outOf}. For each learner give:\n"
                ."- admission_number: as written (keep leading zeros), or \"\" if not shown.\n"
                ."- name: the learner's name as written.\n"
                ."- mark: the mark as written, digits only (e.g. \"34\" or \"34.5\"); \"\" if blank; \"ABS\" if marked absent.\n"
                ."- unsure: true if any part of this row was hard to read, or the mark is above {$outOf}.\n"
                .'Skip headings, totals, averages and signatures.',
            schema: [
                'type' => 'object',
                'properties' => [
                    'learners' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'admission_number' => ['type' => 'string'],
                                'name' => ['type' => 'string'],
                                'mark' => ['type' => 'string'],
                                'unsure' => ['type' => 'boolean'],
                            ],
                            'required' => ['admission_number', 'name', 'mark', 'unsure'],
                            'additionalProperties' => false,
                        ],
                    ],
                    'note' => ['type' => 'string'],
                ],
                'required' => ['learners', 'note'],
                'additionalProperties' => false,
            ],
            images: $images,
        );
    }

    public function check(Scan $scan, array $answer): array
    {
        $validator = Validator::make($answer, [
            'learners' => ['present', 'array', 'max:300'],
            'learners.*' => ['array'],
            'learners.*.admission_number' => ['present', 'nullable', 'string', 'max:60'],
            'learners.*.name' => ['present', 'nullable', 'string', 'max:200'],
            'learners.*.mark' => ['present', 'nullable', 'string', 'max:20'],
            'learners.*.unsure' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            throw new AiException(AiException::INVALID, 'Mark list answer failed checks: '.$validator->errors()->first());
        }

        return [
            'rows' => array_values(array_map(fn (array $row) => [
                'admission_number' => trim((string) $row['admission_number']),
                'name' => trim((string) $row['name']),
                'mark' => trim((string) $row['mark']),
                'unsure' => (bool) $row['unsure'],
            ], $answer['learners'])),
            'note' => AiClient::note($answer['note'] ?? null),
        ];
    }
}
