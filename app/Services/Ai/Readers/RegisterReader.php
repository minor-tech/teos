<?php

// app/Services/Ai/Readers/RegisterReader.php

namespace App\Services\Ai\Readers;

use App\Models\Scan;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * A photo of a paper class register -> each learner's mark for one chosen day. Only the photo and
 * the day are sent: the class list is never sent to the AI; what it read is matched to the class
 * on TEOS's side (RegisterMatcher), and the teacher checks every row.
 */
class RegisterReader implements ScanReader
{
    public const MARKS = ['present', 'absent', 'late', 'excused', 'unclear'];

    public function request(Scan $scan, array $images): AiRequest
    {
        $date = Carbon::parse((string) $scan->contextValue('date'));

        return new AiRequest(
            feature: 'scan.register',
            userId: $scan->user_id,
            schoolId: $scan->school_id,
            system: <<<'TEXT'
                You read photos of paper class registers for teachers at Kenyan Junior Schools.
                Copy what is written. Never guess a mark you cannot see: use "unclear" and the teacher will check it.
                TEXT,
            prompt: str_replace(
                [':day', ':date'],
                [$date->format('j'), $date->format('l j F Y')],
                <<<'TEXT'
                    This register has learners down the side and days of the month across.
                    Read the column for day :day (:date). For every learner row give:
                    - admission_number: as written, or "" if the register doesn't show one.
                    - name: the learner's name as written.
                    - mark: "present" for a tick, stroke, slash or dot; "absent" for O, 0, X or A;
                      "late" for L; "excused" for E or a written reason; "unclear" if the cell is empty or unreadable.
                    - unsure: true if you are not confident about this row.
                    Skip headings, totals and signatures. If there is no column for day :day, return no learners and say so in "note".
                    TEXT,
            ),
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
                                'mark' => ['type' => 'string', 'enum' => self::MARKS],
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
            'learners.*.mark' => ['required', 'string', 'in:'.implode(',', self::MARKS)],
            'learners.*.unsure' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            throw new AiException(AiException::INVALID, 'Register answer failed checks: '.$validator->errors()->first());
        }

        return [
            'rows' => array_values(array_map(fn (array $row) => [
                'admission_number' => trim((string) $row['admission_number']),
                'name' => trim((string) $row['name']),
                'mark' => $row['mark'],
                'unsure' => (bool) $row['unsure'],
            ], $answer['learners'])),
            'note' => AiClient::note($answer['note'] ?? null),
        ];
    }
}
