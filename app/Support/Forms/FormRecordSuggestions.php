<?php

// app/Support/Forms/FormRecordSuggestions.php

namespace App\Support\Forms;

use App\Models\BehaviourEntry;
use App\Models\CocurricularAchievement;
use App\Models\CocurricularMember;
use App\Models\Homework;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Support\Records\HomeworkStats;

/**
 * Suggestions from the classroom records, for the teacher to confirm (rules in docs/DECISIONS.md, Phase F):
 *   - values: every national value linked to a positive behaviour note this year;
 *   - competencies: taking part in a club or society -> communication; a leading role or an achievement ->
 *     self-efficacy; positive notes for participation -> communication, for kindness, respect or responsibility
 *     -> citizenship, for leadership -> self-efficacy; homework completion of 80% or more (3+ checked) -> learning to learn.
 */
final class FormRecordSuggestions
{
    private const LEADING_ROLES = ['captain', 'chairperson', 'secretary', 'treasurer'];

    /**
     * @return array<string, list<string>> "competencies" / "values" => options
     */
    public static function for(Learner $learner, SchoolClass $class): array
    {
        $competencies = [];
        $values = [];

        $positive = BehaviourEntry::acrossSchools()->where('learner_id', $learner->id)->where('kind', 'positive')->whereYear('happened_on', $class->year)->get(['category', 'value']);
        foreach ($positive as $entry) {
            if ($entry->value) {
                $values[] = $entry->value;
            }
            $competencies[] = match ($entry->category) {
                'participation' => 'communication',
                'kindness', 'respect', 'responsibility' => 'citizenship',
                'leadership' => 'self_efficacy',
                default => null,
            };
        }

        $memberships = CocurricularMember::query()->where('learner_id', $learner->id)->with('activity:id,kind')->get();
        if ($memberships->contains(fn ($member) => in_array($member->activity?->kind, ['club', 'society'], true))) {
            $competencies[] = 'communication';
        }
        if ($memberships->contains(fn ($member) => in_array($member->role, self::LEADING_ROLES, true))
            || CocurricularAchievement::query()->where('learner_id', $learner->id)->whereYear('achieved_on', $class->year)->exists()) {
            $competencies[] = 'self_efficacy';
        }

        $homework = HomeworkStats::forLearner($class->id, $learner->id, $class->year);
        if ($homework !== null && $homework >= 80 && Homework::acrossSchools()->where('school_class_id', $class->id)->where('checked', true)->count() >= 3) {
            $competencies[] = 'learning_to_learn';
        }

        return [
            'competencies' => array_values(array_unique(array_filter($competencies))),
            'values' => array_values(array_unique($values)),
        ];
    }
}
