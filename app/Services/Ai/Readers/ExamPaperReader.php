<?php

// app/Services/Ai/Readers/ExamPaperReader.php

namespace App\Services\Ai\Readers;

use App\Models\ExamAnalysis;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;

/**
 * Reads an exam paper (and its marking scheme, when given) into questions: the number, the marks, a short
 * description, and the sub-strand of the teacher's curriculum it tests (chosen from the list given, or none). An
 * exam paper holds no learner data. The teacher confirms everything on the review screen.
 */
class ExamPaperReader
{
    /**
     * @param  array<int, string>  $subStrands  sub-strand id => "1.3 Fractions (strand 1.0 Numbers)"
     * @param  list<array{media_type: string, data: string}>  $pages  paper pages first, then the marking scheme
     */
    public function request(ExamAnalysis $analysis, string $learningArea, string $grade, array $subStrands, array $pages, int $paperPages): AiRequest
    {
        $list = $subStrands === []
            ? 'The curriculum has no sub-strands for this learning area: use 0 for sub_strand_id.'
            : "Sub-strands of the curriculum (id: name):\n".implode("\n", array_map(fn (int $id, string $name) => "{$id}: {$name}", array_keys($subStrands), $subStrands));

        return new AiRequest(
            feature: 'exams.read_paper',
            userId: $analysis->created_by,
            schoolId: $analysis->school_id,
            system: 'You read exam papers for Kenyan CBE teachers. You list every question exactly as printed. Never invent questions or marks.',
            prompt: "The images are an exam paper for {$grade} {$learningArea}"
                .($paperPages < count($pages) ? ' (the first '.$paperPages.' images), followed by its marking scheme' : '').".\n"
                .'List every question or part that earns marks separately: number (as printed, e.g. "1", "4b"), marks (from the paper or the marking scheme; 0 if not shown), '
                ."text (what the question asks, at most 20 words), and sub_strand_id: the sub-strand below it mainly tests, or 0 if none fits.\n\n"
                .$list,
            schema: [
                'type' => 'object',
                'properties' => ['questions' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'number' => ['type' => 'string'],
                        'marks' => ['type' => 'number'],
                        'text' => ['type' => 'string'],
                        'sub_strand_id' => ['type' => 'integer'],
                    ],
                    'required' => ['number', 'marks', 'text', 'sub_strand_id'],
                    'additionalProperties' => false,
                ]]],
                'required' => ['questions'],
                'additionalProperties' => false,
            ],
            images: $pages,
            learnerData: false,
        );
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  array<int, string>  $subStrands
     * @return list<array{number: string, marks: float, text: string, sub_strand_id: int|null}>
     *
     * @throws AiException
     */
    public function check(array $answer, array $subStrands, int $max): array
    {
        if (! is_array($answer['questions'] ?? null)) {
            throw new AiException(AiException::INVALID, 'The exam answer has the wrong shape.');
        }

        $questions = [];
        foreach (array_slice($answer['questions'], 0, $max) as $question) {
            $number = mb_substr(trim((string) ($question['number'] ?? '')), 0, 20);
            if ($number === '') {
                continue;
            }
            $subStrandId = (int) ($question['sub_strand_id'] ?? 0);
            $questions[] = [
                'number' => $number,
                'marks' => max(0, min(1000, round((float) ($question['marks'] ?? 0), 2))),
                'text' => mb_substr(trim((string) ($question['text'] ?? '')), 0, 300),
                'sub_strand_id' => isset($subStrands[$subStrandId]) ? $subStrandId : null,
            ];
        }

        return $questions;
    }
}
