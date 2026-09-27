<?php

// app/Services/Ai/Readers/ExamInsightsWriter.php

namespace App\Services\Ai\Readers;

use App\Models\ExamAnalysis;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;

/**
 * Turns the performance tracker's metrics into plain language: where the class struggled (strands, questions),
 * likely misconceptions, what to revise, and small support groups. It gets only the numbers TEOS worked out and
 * learner codes (L01...), never names; TEOS maps the codes back to names on screen. Supportive wording about the
 * learning ("needs more support in fractions"), never labels about a learner. The teacher decides what to act on.
 */
class ExamInsightsWriter
{
    /**
     * @param  array<string, mixed>  $facts  aggregated metrics and learner codes (ExamInsights::facts)
     */
    public function request(ExamAnalysis $analysis, array $facts): AiRequest
    {
        return new AiRequest(
            feature: 'exams.insights',
            userId: $analysis->created_by,
            schoolId: $analysis->school_id,
            system: 'You help Kenyan CBE teachers understand exam results. Use only the numbers given; never invent results. Write short, plain, supportive sentences about the learning, e.g. "needs more support in fractions". Never label a learner as a person (weak, slow, lazy...). Learners are identified only by codes such as L03; use the codes exactly as given.',
            prompt: 'Results of the exam (worked out by the school system): '.json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n"
                .'Write: summary (two sentences on how the class did), struggles (the strands and questions the class found hardest, with the numbers), '
                .'misconceptions (likely misunderstandings behind the low questions, as possibilities, not facts), revision_focus (what to revise first, practical), '
                .'and groups: up to 4 small support groups, each with a focus and the learner codes that need it (only codes from the data).',
            schema: [
                'type' => 'object',
                'properties' => [
                    'summary' => ['type' => 'string'],
                    'struggles' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'misconceptions' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'revision_focus' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'groups' => ['type' => 'array', 'items' => [
                        'type' => 'object',
                        'properties' => ['focus' => ['type' => 'string'], 'learner_codes' => ['type' => 'array', 'items' => ['type' => 'string']]],
                        'required' => ['focus', 'learner_codes'],
                        'additionalProperties' => false,
                    ]],
                ],
                'required' => ['summary', 'struggles', 'misconceptions', 'revision_focus', 'groups'],
                'additionalProperties' => false,
            ],
        );
    }

    /**
     * Keeps short texts and only learner codes that exist.
     *
     * @param  array<string, mixed>  $answer
     * @param  list<string>  $codes
     * @return array{summary: string, struggles: list<string>, misconceptions: list<string>, revision_focus: list<string>, groups: list<array{focus: string, learner_codes: list<string>}>}
     *
     * @throws AiException
     */
    public function check(array $answer, array $codes): array
    {
        if (! is_string($answer['summary'] ?? null)) {
            throw new AiException(AiException::INVALID, 'The insights answer has the wrong shape.');
        }

        $list = fn (mixed $items) => array_values(array_filter(array_map(fn ($item) => mb_substr(trim((string) $item), 0, 400), array_slice((array) $items, 0, 6)), fn (string $item) => $item !== ''));

        $groups = [];
        foreach (array_slice((array) ($answer['groups'] ?? []), 0, 4) as $group) {
            $members = array_values(array_unique(array_intersect(array_map(fn ($code) => strtoupper(trim((string) $code)), (array) ($group['learner_codes'] ?? [])), $codes)));
            $focus = mb_substr(trim((string) ($group['focus'] ?? '')), 0, 200);
            if ($focus !== '' && $members !== []) {
                $groups[] = ['focus' => $focus, 'learner_codes' => $members];
            }
        }

        return [
            'summary' => mb_substr(trim($answer['summary']), 0, 600),
            'struggles' => $list($answer['struggles'] ?? []),
            'misconceptions' => $list($answer['misconceptions'] ?? []),
            'revision_focus' => $list($answer['revision_focus'] ?? []),
            'groups' => $groups,
        ];
    }
}
