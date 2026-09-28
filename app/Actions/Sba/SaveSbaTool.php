<?php

// app/Actions/Sba/SaveSbaTool.php

namespace App\Actions\Sba;

use App\Enums\SbaToolStatus;
use App\Models\Assessment;
use App\Models\KnecDocument;
use App\Models\SbaTool;
use App\Models\SbaToolCriterion;
use App\Models\SbaToolPart;
use App\Models\SbaToolTask;
use App\Models\User;
use App\Support\Sba\ToolChecker;
use App\Support\Sba\ToolData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stores an SBA tool (ToolData) as a draft, with the checker's warnings, replacing an existing draft's content
 * when one is given. A tool that assessments already use can't be changed: their scores point at its criteria.
 */
class SaveSbaTool
{
    /**
     * @param  array<string, mixed>  $raw  ToolData, cleaned here
     */
    public function handle(array $raw, ?User $by = null, ?KnecDocument $document = null, ?SbaTool $tool = null): SbaTool
    {
        $data = ToolData::clean($raw);
        $this->validate($data);

        if ($tool !== null && Assessment::query()->withoutGlobalScopes()->where('sba_tool_id', $tool->id)->exists()) {
            throw ValidationException::withMessages(['tool' => __('sba_tools.in_use')]);
        }

        return DB::transaction(function () use ($data, $by, $document, $tool): SbaTool {
            $tool ??= new SbaTool;
            $tool->parts()->delete();

            $tool->forceFill([
                'knec_document_id' => $document?->id ?? $tool->knec_document_id,
                'title' => $data['title'],
                'learning_area' => $data['learning_area'],
                'grades' => $data['grades'],
                'year' => $data['year'],
                'tool_type' => $data['tool_type'],
                'completes_by' => $data['completes_by'],
                'total_marks' => $data['total_marks'],
                'level_scale' => $data['level_scale'],
                'pages' => $data['pages'],
                'guidelines' => $data['guidelines'],
                'ranges' => $data['ranges'],
                'score_sheet' => $data['score_sheet'],
                'status' => SbaToolStatus::Draft->value,
                'warnings' => ToolChecker::check($data),
                'published_at' => null,
                'published_by' => null,
                'created_by' => $tool->created_by ?? $by?->id,
            ])->save();

            foreach ($data['parts'] as $partIndex => $partData) {
                $part = (new SbaToolPart)->forceFill([
                    'sba_tool_id' => $tool->id,
                    'number' => $partData['number'],
                    'title' => $partData['title'],
                    'marks' => $partData['marks'],
                    'ranges' => $partData['ranges'],
                    'instructions' => $partData['instructions'],
                    'sort_order' => $partIndex + 1,
                ]);
                $part->save();

                foreach ($partData['tasks'] as $taskIndex => $taskData) {
                    $task = (new SbaToolTask)->forceFill([
                        'sba_tool_id' => $tool->id,
                        'sba_tool_part_id' => $part->id,
                        'number' => $taskData['number'],
                        'title' => $taskData['title'],
                        'marks' => $taskData['marks'],
                        'expectation' => $taskData['expectation'],
                        'materials' => $taskData['materials'],
                        'options' => $taskData['options'],
                        'grouping' => $taskData['grouping'],
                        'group_min' => $taskData['group_min'],
                        'group_max' => $taskData['group_max'],
                        'instructions' => $taskData['instructions'],
                        'sort_order' => $taskIndex + 1,
                    ]);
                    $task->save();

                    foreach ($taskData['criteria'] as $criterionIndex => $criterionData) {
                        (new SbaToolCriterion)->forceFill([
                            'sba_tool_id' => $tool->id,
                            'sba_tool_task_id' => $task->id,
                            'number' => $criterionData['number'],
                            'name' => $criterionData['name'],
                            'max_marks' => $criterionData['max_marks'],
                            'method' => $criterionData['method'],
                            'bands' => $criterionData['bands'],
                            'items' => $criterionData['items'],
                            'page' => $criterionData['page'],
                            'sort_order' => $criterionIndex + 1,
                        ])->save();
                    }
                }
            }

            return $tool->refresh();
        });
    }

    /**
     * Only what the tables need. A repeated criterion number can't be stored, so it stops the save here;
     * everything else the document may get wrong is a warning for the super admin, not an error.
     *
     * @param  array<string, mixed>  $data
     */
    private function validate(array $data): void
    {
        $errors = [];

        if ($data['title'] === '') {
            $errors['title'] = __('sba_tools.errors.title');
        }
        if ($data['learning_area'] === '') {
            $errors['learning_area'] = __('sba_tools.errors.learning_area');
        }
        if ($data['grades'] === []) {
            $errors['grades'] = __('sba_tools.errors.grades');
        }
        if ($data['year'] < 2000 || $data['year'] > 2100) {
            $errors['year'] = __('sba_tools.errors.year');
        }
        if ($data['total_marks'] <= 0) {
            $errors['total_marks'] = __('sba_tools.errors.total_marks');
        }

        $numbers = array_map(fn (array $entry) => $entry['criterion']['number'], ToolData::criteria($data));
        if ($numbers === []) {
            $errors['parts'] = __('sba_tools.errors.no_criteria');
        } elseif (count($numbers) !== count(array_unique($numbers)) || in_array(0, $numbers, true)) {
            $errors['parts'] = __('sba_tools.errors.criterion_numbers');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
