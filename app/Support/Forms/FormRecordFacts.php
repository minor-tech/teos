<?php

// app/Support/Forms/FormRecordFacts.php

namespace App\Support\Forms;

use App\Models\BehaviourEntry;
use App\Models\CocurricularAchievement;
use App\Models\CocurricularMember;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Support\Records\HomeworkStats;

/**
 * Facts from the classroom records for AI drafts: co-curricular activities (name, role, achievements with level),
 * behaviour notes counted by category (never the notes' text, which may name other people), and homework
 * completion. Never names or personal details.
 */
final class FormRecordFacts
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Learner $learner, SchoolClass $class, int $year): array
    {
        $activities = CocurricularMember::query()->where('learner_id', $learner->id)->with('activity:id,name,kind')->get()
            ->map(fn (CocurricularMember $member) => trim(($member->activity?->name ?? '').' ('.__('records.roles.'.$member->role).')'))
            ->values()->all();

        $achievements = CocurricularAchievement::query()->where('learner_id', $learner->id)->whereYear('achieved_on', $year)->with('activity:id,name')->get()
            // The level and activity only: an achievement's title is free text and may name someone.
            ->map(fn (CocurricularAchievement $achievement) => __('records.levels.'.$achievement->level).' level'.($achievement->activity ? ' ('.$achievement->activity->name.')' : ''))
            ->values()->all();

        $behaviour = BehaviourEntry::acrossSchools()->where('learner_id', $learner->id)->whereYear('happened_on', $year)->get(['kind', 'category'])
            ->groupBy('kind')
            ->map(fn ($entries) => $entries->countBy('category')->all())
            ->all();

        return array_filter([
            'cocurricular_activities' => $activities,
            'cocurricular_achievements' => $achievements,
            'positive_notes_by_category' => $behaviour['positive'] ?? [],
            'concerns_by_category' => $behaviour['concern'] ?? [],
            'homework_completion_percent' => HomeworkStats::forLearner($class->id, $learner->id, $year),
        ], fn ($value) => $value !== null && $value !== []);
    }
}
