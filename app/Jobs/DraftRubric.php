<?php

// app/Jobs/DraftRubric.php

namespace App\Jobs;

use App\Enums\Level;
use App\Models\Rubric;
use App\Models\RubricCriterion;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Drafts a rubric's criteria and descriptors from the teacher's task description, in the background. No learner
 * data is involved. The rubric stays a draft ("AI draft") until a teacher reviews and saves it.
 */
class DraftRubric implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    public function __construct(public int $rubricId) {}

    public function handle(AiClient $client): void
    {
        $rubric = Rubric::acrossSchools()->find($this->rubricId);
        if ($rubric === null || $rubric->status !== 'drafting') {
            return;
        }

        $levels = [];
        foreach (Level::cases() as $level) {
            $levels[$level->value] = ['type' => 'string'];
        }

        try {
            $answer = $client->readJson(new AiRequest(
                feature: 'rubrics.draft',
                userId: $rubric->created_by,
                schoolId: $rubric->school_id,
                system: 'You help Kenyan CBE teachers write assessment rubrics on the KNEC four-level scale: Exceeding Expectation (EE, level 4), Meeting Expectation (ME, level 3), Approaching Expectation (AE, level 2), Below Expectation (BE, level 1). Descriptors are short, observable and positive in tone; BE says what the learner does not yet do.',
                prompt: "Task: {$rubric->task}\n\nWrite 3 to 7 criteria for assessing this task. For each: name (what is assessed, a few words) and a descriptor for EE, ME, AE and BE (one sentence each).",
                schema: [
                    'type' => 'object',
                    'properties' => ['criteria' => ['type' => 'array', 'items' => [
                        'type' => 'object',
                        'properties' => ['name' => ['type' => 'string'], ...$levels],
                        'required' => ['name', ...array_keys($levels)],
                        'additionalProperties' => false,
                    ]]],
                    'required' => ['criteria'],
                    'additionalProperties' => false,
                ],
                learnerData: false,
            ));
        } catch (AiException $exception) {
            $rubric->forceFill(['status' => 'draft', 'error' => mb_substr($exception->teacherMessage(), 0, 255)])->save();

            return;
        }

        $sort = 0;
        foreach (array_slice((array) ($answer['criteria'] ?? []), 0, 12) as $criterion) {
            $name = mb_substr(trim((string) ($criterion['name'] ?? '')), 0, 150);
            if ($name === '') {
                continue;
            }
            (new RubricCriterion)->forceFill([
                'rubric_id' => $rubric->id,
                'sort_order' => ++$sort,
                'name' => $name,
                'descriptors' => array_map(fn (string $level) => mb_substr(trim((string) ($criterion[$level] ?? '')), 0, 300), array_combine(array_keys($levels), array_keys($levels))),
            ])->save();
        }

        $rubric->forceFill(['status' => 'draft', 'error' => $sort === 0 ? __('rubrics.ai_nothing') : null])->save();
    }
}
