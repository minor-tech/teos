<?php

// app/Services/Ai/Readers/FormTextDrafter.php

namespace App\Services\Ai\Readers;

use App\Models\FormDocument;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;
use App\Support\Forms\FormField;

/**
 * Drafts a form's written parts (certificate comments, report comments) from LearnerFacts: first name, levels,
 * attendance and the classroom records, never personal details. Positive and specific, one thing to work on
 * where a comment calls for it, never a label about the learner as a person. The teacher edits and approves each.
 */
class FormTextDrafter
{
    /**
     * @param  list<FormField>  $fields  the AI fields to draft (those not approved yet)
     * @param  array<string, mixed>  $facts  LearnerFacts
     * @param  array<string, string>  $extra  more texts to draft: key => what it is (e.g. a learning area's comment)
     */
    public function request(FormDocument $document, array $fields, array $facts, array $extra = []): AiRequest
    {
        $wanted = [];
        foreach ($fields as $field) {
            $wanted[$field->key] = $field->label.' (at most '.$field->maxLength.' characters)';
        }
        $wanted += $extra;

        $properties = array_fill_keys(array_keys($wanted), ['type' => 'string']);

        return new AiRequest(
            feature: 'forms.draft.'.$document->form_key,
            userId: $document->prepared_by,
            schoolId: $document->school_id,
            system: <<<'TEXT'
                You help Kenyan CBE teachers write short comments on learners' certificates and reports. Write in plain,
                warm English a parent understands. Use only the facts given; never invent achievements, activities or
                problems. Be positive and specific; where a comment is about learning, add one practical next step. Never
                use negative labels about the learner as a person (lazy, weak, slow, stubborn...). Refer to the learner by
                first name. If the facts say nothing about a topic, write a short neutral sentence the teacher can complete.
                TEXT,
            prompt: 'Facts about the learner (from the teacher\'s records): '.json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n"
                .'Write each of these for the '.__('forms.catalog.'.$document->form_key.'.name').":\n"
                .implode("\n", array_map(fn (string $key, string $what) => "- {$key}: {$what}", array_keys($wanted), $wanted)),
            schema: [
                'type' => 'object',
                'properties' => ['texts' => ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false]],
                'required' => ['texts'],
                'additionalProperties' => false,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  list<string>  $keys
     * @return array<string, string>
     *
     * @throws AiException
     */
    public function check(array $answer, array $keys, int $maxLength = 600): array
    {
        $texts = $answer['texts'] ?? null;
        if (! is_array($texts)) {
            throw new AiException(AiException::INVALID, 'The drafts answer has the wrong shape.');
        }

        $out = [];
        foreach ($keys as $key) {
            $out[$key] = mb_substr(trim((string) ($texts[$key] ?? '')), 0, $maxLength);
        }

        return $out;
    }
}
