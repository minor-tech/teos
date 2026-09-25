<?php

// app/Services/Ai/Readers/ClassListReader.php

namespace App\Services\Ai\Readers;

use App\Models\Scan;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;
use Illuminate\Support\Facades\Validator;

/**
 * A photo of a printed or handwritten class list -> learner rows (admission number, name, gender)
 * with the values the AI wasn't sure of marked, for the learners review screen.
 */
class ClassListReader implements ScanReader
{
    public const MAX_LEARNERS = 300;

    private const FIELDS = ['admission_number', 'full_name', 'gender'];

    public function request(Scan $scan, array $images): AiRequest
    {
        return new AiRequest(
            feature: 'scan.class_list',
            userId: $scan->user_id,
            schoolId: $scan->school_id,
            system: <<<'TEXT'
                You read photos of class lists for teachers at Kenyan Junior Schools (Grades 7 to 9).
                Copy exactly what is written. Never invent, complete or correct a value: when you can't read
                something, give your best reading and list that field in "unsure". The teacher checks every
                row before anything is saved.
                TEXT,
            prompt: <<<'TEXT'
                Read every learner on this class list, in the order they appear (the photos are pages of one list, in order).
                For each learner give:
                - admission_number: exactly as written, keeping leading zeros and any "/" or "-". Use "" if there is none.
                - full_name: all the learner's names as written, in the same order.
                - gender: "M" or "F" when the list shows it (M/F, B/G, Boy/Girl, Male/Female), otherwise "".
                - unsure: the fields you could not read with confidence.
                Skip headings, column titles, row numbers, totals, signatures and crossed-out rows.
                If a photo is not a class list, return no learners for it and say so in "note".
                TEXT,
            schema: [
                'type' => 'object',
                'properties' => [
                    'learners' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'admission_number' => ['type' => 'string'],
                                'full_name' => ['type' => 'string'],
                                'gender' => ['type' => 'string', 'enum' => ['M', 'F', '']],
                                'unsure' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => self::FIELDS]],
                            ],
                            'required' => ['admission_number', 'full_name', 'gender', 'unsure'],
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
            'learners' => ['present', 'array', 'max:'.self::MAX_LEARNERS],
            'learners.*' => ['array'],
            'learners.*.admission_number' => ['present', 'nullable', 'string', 'max:60'],
            'learners.*.full_name' => ['present', 'nullable', 'string', 'max:200'],
            'learners.*.gender' => ['present', 'nullable', 'string', 'in:M,F,'],
            'learners.*.unsure' => ['present', 'array'],
            'learners.*.unsure.*' => ['string', 'in:'.implode(',', self::FIELDS)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            throw new AiException(AiException::INVALID, 'Class list answer failed checks: '.$validator->errors()->first());
        }

        $rows = [];
        foreach ($answer['learners'] as $learner) {
            if (trim((string) $learner['admission_number']) === '' && trim((string) $learner['full_name']) === '') {
                continue;
            }

            // An unsure name makes all three name boxes "check this" on the review.
            $doubtful = [];
            foreach ($learner['unsure'] as $field) {
                $doubtful = [...$doubtful, ...($field === 'full_name' ? ['first_name', 'middle_name', 'last_name'] : [$field])];
            }

            $rows[] = [
                'admission_number' => (string) $learner['admission_number'],
                'full_name' => (string) $learner['full_name'],
                'gender' => (string) $learner['gender'],
                'doubtful' => array_values(array_unique($doubtful)),
            ];
        }

        return ['rows' => $rows, 'note' => AiClient::note($answer['note'] ?? null)];
    }
}
