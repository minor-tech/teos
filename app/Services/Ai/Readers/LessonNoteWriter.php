<?php

// app/Services/Ai/Readers/LessonNoteWriter.php

namespace App\Services\Ai\Readers;

use App\Models\LessonNote;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;

/**
 * Writes lesson notes for a Kenyan CBE lesson from the teacher's curriculum (grade, learning area, strand,
 * sub-strand, topic), their preferences and, when given, their own material (photos or PDFs), saying which sections
 * came from that material. No learner data is involved. TEOS turns the structured answer into HTML itself.
 */
class LessonNoteWriter
{
    /**
     * @param  array{grade: string, learning_area: string, strand: string|null, sub_strand: string|null}  $curriculum
     * @param  list<array{media_type: string, data: string}>  $material
     */
    public function request(LessonNote $note, array $curriculum, array $material): AiRequest
    {
        $preferences = $note->preferences;
        $wants = array_filter([
            $preferences['style'] === 'summary' ? 'A short summary: the key points only.' : 'Detailed notes that fully explain each idea.',
            $preferences['language'] === 'learners' ? 'Simple language a learner of this grade reads alone.' : 'Full language for the teacher\'s own reference.',
            'Length: '.['short' => 'about one page', 'medium' => 'about two pages', 'long' => 'about three to four pages'][$preferences['length']].'.',
            $preferences['examples'] ? 'Include worked or everyday Kenyan examples (in "examples").' : 'No examples list (leave "examples" empty).',
            $preferences['activities'] ? 'Include learner activities for the lesson (in "activities").' : 'No activities (leave "activities" empty).',
            $preferences['questions'] ? 'Include 5 to 8 questions with answers (in "questions").' : 'No questions (leave "questions" empty).',
        ]);

        $context = array_filter([
            'Grade' => $curriculum['grade'],
            'Learning area' => $curriculum['learning_area'],
            'Strand' => $curriculum['strand'],
            'Sub-strand' => $curriculum['sub_strand'],
            'Topic' => $note->topic,
        ]);

        $materialLine = $material === []
            ? 'No material was uploaded: write from sound knowledge of the topic at this grade. Set from_material to false everywhere.'
            : 'The teacher uploaded their own material (the attached pages). Base the notes on it first; add only what is needed around it. Set from_material to true for each section that mainly comes from the material.';

        return new AiRequest(
            feature: 'lesson_notes.generate',
            userId: $note->owner_id,
            schoolId: $note->school_id,
            system: 'You write accurate, clear lesson notes for teachers in Kenya following the Competency Based Education (CBE) curriculum. Stay within the given grade, learning area, strand and sub-strand. Use correct facts; if unsure of a fact, leave it out. Use Kenyan contexts and examples. Never invent official curriculum codes or KNEC references.',
            prompt: implode("\n", array_map(fn (string $label, string $value) => "{$label}: {$value}", array_keys($context), $context))."\n\n"
                .$materialLine."\n\n"
                ."What the teacher wants:\n- ".implode("\n- ", $wants)."\n\n"
                .'Answer with a title, an optional short introduction, sections (each a heading, paragraphs and/or bullet points, and from_material), examples, activities and questions with answers.',
            schema: [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string'],
                    'introduction' => ['type' => 'string'],
                    'sections' => ['type' => 'array', 'items' => [
                        'type' => 'object',
                        'properties' => [
                            'heading' => ['type' => 'string'],
                            'paragraphs' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'points' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'from_material' => ['type' => 'boolean'],
                        ],
                        'required' => ['heading', 'paragraphs', 'points', 'from_material'],
                        'additionalProperties' => false,
                    ]],
                    'examples' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'activities' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'questions' => ['type' => 'array', 'items' => [
                        'type' => 'object',
                        'properties' => ['question' => ['type' => 'string'], 'answer' => ['type' => 'string']],
                        'required' => ['question', 'answer'],
                        'additionalProperties' => false,
                    ]],
                ],
                'required' => ['title', 'introduction', 'sections', 'examples', 'activities', 'questions'],
                'additionalProperties' => false,
            ],
            images: $material,
            learnerData: false,
        );
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array<string, mixed>
     *
     * @throws AiException
     */
    public function check(array $answer): array
    {
        if (! is_array($answer['sections'] ?? null) || $answer['sections'] === []) {
            throw new AiException(AiException::INVALID, 'The lesson notes answer has no sections.');
        }

        return $answer;
    }
}
