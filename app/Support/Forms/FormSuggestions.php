<?php

// app/Support/Forms/FormSuggestions.php

namespace App\Support\Forms;

use App\Enums\Level;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\Learner;
use App\Models\SchoolClass;

/**
 * The ticks TEOS pre-suggests on a form (core competencies, values) from the learner's records, for the
 * teacher to confirm or change. Never decided by AI and never final until the teacher saves. The rules are
 * simple and written down in docs/DECISIONS.md (Phase F); records added in later sprints extend them.
 */
final class FormSuggestions
{
    /**
     * @return array<string, list<string>> ticks field => suggested options
     */
    public static function for(FormDefinition $definition, Learner $learner, SchoolClass $class): array
    {
        if ($definition->field('competencies') === null && $definition->field('values') === null) {
            return [];
        }

        $competencies = [];
        $values = [];

        // Results this year at "Meeting Expectation" or better: critical thinking and learning to learn.
        $level = self::averageLevel($learner, $class->year);
        if ($level !== null && $level->points() >= Level::Meeting->points()) {
            $competencies = ['critical_thinking', 'learning_to_learn'];
        }

        foreach (FormRecordSuggestions::for($learner, $class) as $field => $options) {
            if ($field === 'competencies') {
                $competencies = [...$competencies, ...$options];
            } else {
                $values = [...$values, ...$options];
            }
        }

        return array_filter([
            'competencies' => $definition->field('competencies') ? array_values(array_unique($competencies)) : [],
            'values' => $definition->field('values') ? array_values(array_unique($values)) : [],
        ]);
    }

    /**
     * The learner's overall level this year: rubric levels and marks (as % against the SAMPLE-or-school mapping) averaged.
     */
    public static function averageLevel(Learner $learner, int $year): ?Level
    {
        $assessments = Assessment::acrossSchools()->where('school_id', $learner->school_id)->whereYear('assessed_on', $year)->pluck('out_of', 'id');

        $points = AssessmentLevel::query()
            ->where('learner_id', $learner->id)
            ->whereIn('assessment_id', $assessments->keys())
            ->pluck('level')
            ->map(fn ($level) => ($level instanceof Level ? $level : Level::from((string) $level))->points())
            ->merge(AssessmentCriterionLevel::query()
                ->where('learner_id', $learner->id)
                ->whereIn('assessment_id', $assessments->keys())
                ->pluck('level')
                ->map(fn ($level) => ($level instanceof Level ? $level : Level::from((string) $level))->points()));

        $percents = AssessmentMark::query()
            ->where('learner_id', $learner->id)
            ->whereNotNull('mark')
            ->whereIn('assessment_id', $assessments->filter()->keys())
            ->get(['assessment_id', 'mark'])
            ->map(fn (AssessmentMark $mark) => (float) $mark->mark / max(1, (int) $assessments[$mark->assessment_id]) * 100);

        $all = [...$points->all(), ...$percents->map(fn (float $percent) => $percent >= 75 ? 4 : ($percent >= 50 ? 3 : ($percent >= 25 ? 2 : 1)))->all()];

        return $all === [] ? null : Level::fromPoints(array_sum($all) / count($all));
    }
}
