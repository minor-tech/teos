<?php

// app/Support/Rubrics/StarterRubrics.php

namespace App\Support\Rubrics;

/**
 * The starter rubrics every school gets (editable), TEOS templates aligned to the KNEC CBA Framework (2021):
 * the four performance levels (section 5.2.3), and for the oral rubric the communication indicators of
 * section 3.5 (expresses self confidently, clarity of speech, tone/voice/pitch, sustains a conversation, takes
 * turns, uses gestures appropriately, listens and responds). The descriptors are TEOS's wording, not KNEC's.
 */
final class StarterRubrics
{
    /**
     * @return array<string, array{name: string, task: string, criteria: list<array{name: string, competency: string|null, descriptors: array<string, string>}>}>
     */
    public static function all(): array
    {
        $row = fn (string $name, string $ee, string $me, string $ae, string $be, ?string $competency = null) => [
            'name' => $name, 'competency' => $competency, 'descriptors' => ['EE' => $ee, 'ME' => $me, 'AE' => $ae, 'BE' => $be],
        ];

        return [
            'oral' => [
                'name' => 'Oral assessment rubric',
                'task' => 'Speaking and listening tasks: presentations, recitations, discussions, interviews.',
                'criteria' => [
                    $row('Expresses self confidently', 'Speaks with confidence throughout, even when unsure, and engages the audience.', 'Speaks confidently for most of the task.', 'Speaks confidently at times; hesitates often.', 'Rarely speaks without a lot of support.', 'communication'),
                    $row('Clarity of speech', 'Every word is clear and easy to follow.', 'Clear for most of the task.', 'Sometimes hard to follow.', 'Mostly hard to follow.'),
                    $row('Tone, voice and pitch', 'Varies tone, voice and pitch to suit the purpose and audience.', 'Uses a suitable tone and voice.', 'Tone or voice is sometimes unsuitable (too soft, too loud, flat).', 'Tone or voice makes the message hard to receive.'),
                    $row('Sustains a conversation', 'Keeps a conversation going, adds ideas and asks follow-up questions.', 'Keeps a conversation going with some prompting.', 'Needs frequent prompting to continue.', 'Does not yet keep a conversation going.'),
                    $row('Takes turns', 'Always waits for a turn and invites others in.', 'Usually waits for a turn.', 'Sometimes interrupts or waits to be asked.', 'Often interrupts or does not take a turn.'),
                    $row('Uses gestures and facial expressions appropriately', 'Gestures and expressions support the message well.', 'Uses suitable gestures and expressions.', 'Few gestures, or some that distract.', 'Gestures or expressions do not yet support the message.'),
                    $row('Listens and responds', 'Listens closely and responds accurately, building on what others say.', 'Listens and responds to the point.', 'Responds partly to what was said.', 'Does not yet respond to what was said.'),
                ],
            ],
            'general' => [
                'name' => 'General CBC assessment rubric',
                'task' => 'Any learning task. Choose the core competency the task builds for the last row.',
                'criteria' => [
                    $row('Knowledge and understanding', 'Shows full, accurate understanding and explains it in own words.', 'Shows accurate understanding of the main ideas.', 'Shows partial understanding, with some gaps or errors.', 'Shows little understanding yet.'),
                    $row('Application', 'Applies the learning correctly to new and real-life situations.', 'Applies the learning correctly to familiar situations.', 'Applies the learning with support.', 'Does not yet apply the learning.'),
                    $row('Communication of ideas', 'Communicates ideas clearly, logically and in detail.', 'Communicates ideas clearly.', 'Communicates some ideas; others are unclear.', 'Ideas are not yet communicated clearly.'),
                    $row('Core competency (chosen for the task)', 'Shows the competency consistently and helps others with it.', 'Shows the competency during the task.', 'Shows the competency with support.', 'Does not yet show the competency.', 'critical_thinking'),
                ],
            ],
            'project' => [
                'name' => 'Project rubric',
                'task' => 'Projects, practicals and performance tasks.',
                'criteria' => [
                    $row('Planning', 'Plans every step, materials and time, and follows the plan.', 'Makes a workable plan and mostly follows it.', 'Plans some steps with support.', 'Does not yet plan the work.'),
                    $row('Process and collaboration', 'Works steadily, shares tasks fairly and helps the group succeed.', 'Works steadily and cooperates with the group.', 'Takes part with reminders.', 'Takes little part yet.', 'communication'),
                    $row('Use of materials (including improvised)', 'Uses materials safely and creatively, improvising well from the environment.', 'Uses suitable materials safely.', 'Uses materials with some waste or support.', 'Does not yet use materials suitably.'),
                    $row('Creativity and imagination', 'Comes up with original ideas and new ways of doing things.', 'Adds own ideas to the task.', 'Follows given ideas with small changes.', 'Copies ideas without changes.', 'creativity'),
                    $row('Final product', 'The product fully meets the task, is well finished and works.', 'The product meets the task.', 'The product partly meets the task.', 'The product does not yet meet the task.'),
                    $row('Presentation', 'Presents the work clearly and confidently, answering questions well.', 'Presents the work clearly.', 'Presents with support.', 'Does not yet present the work.'),
                    $row('Reflection', 'Explains what worked, what did not and what to improve next time.', 'Says what worked and one thing to improve.', 'Describes the work with support.', 'Does not yet reflect on the work.', 'learning_to_learn'),
                ],
            ],
        ];
    }
}
