<?php

// app/Support/Assessment/SbaTracker.php

namespace App\Support\Assessment;

use App\Actions\Assessment\MarkKnecUpload;
use App\Enums\AssessmentType;
use App\Models\Assessment;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\KnecUpload;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SbaDeadline;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What is missing for SBA, per class and learning area: the KNEC deadline that applies next (published
 * by the super admin), the SBA assessments made so far, and each learner's missing scores. A learner
 * has a score when they have a mark (not absent) or at least one rubric level in that assessment.
 * Once the teacher marks it "uploaded to KNEC" for that deadline, it is done.
 */
final class SbaTracker
{
    /** A deadline stays on screen for this many days after it passes. */
    public const KEEP_PAST_DAYS = 14;

    /**
     * One row per class + learning area the user records results for (this year's classes).
     *
     * @return list<array<string, mixed>> see subject()
     */
    public static function forUser(User $user, ?Carbon $now = null): array
    {
        $now ??= now();
        $deadlines = self::deadlines($now);

        return AssessmentSubjects::for($user)
            ->filter(fn (TeachingAssignment $pair) => $pair->schoolClass?->year === $now->year)
            ->map(fn (TeachingAssignment $pair) => self::subject($pair->schoolClass, $pair->learningArea, $deadlines))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, SbaDeadline>|null  $deadlines
     * @return array{
     *     class: SchoolClass, area: LearningArea, deadline: SbaDeadline|null,
     *     assessments: Collection<int, Assessment>, required: int, more_needed: int,
     *     learners: Collection<int, Learner>, missing: array<int, list<Assessment>>, missing_count: int,
     *     uploaded: KnecUpload|null, done: bool, needs_attention: bool,
     * }
     */
    public static function subject(SchoolClass $class, LearningArea $area, ?Collection $deadlines = null): array
    {
        $deadlines ??= self::deadlines(now());
        $deadline = $deadlines->first(fn (SbaDeadline $candidate) => $candidate->appliesTo($class->grade->value, $area->name));

        $assessments = Assessment::acrossSchools()
            ->where('school_class_id', $class->id)
            ->where('learning_area_id', $area->id)
            ->where('type', AssessmentType::Sba->value)
            ->orderBy('assessed_on')
            ->get();

        $learners = ClassRoll::learners($class);
        $scored = self::scored($assessments->modelKeys());

        $missing = [];
        foreach ($learners as $learner) {
            $lacking = $assessments->filter(fn (Assessment $assessment) => ! isset($scored[$assessment->id][$learner->id]))->values()->all();
            if ($lacking !== []) {
                $missing[$learner->id] = $lacking;
            }
        }

        $required = $deadline?->required_assessments ?? 0;
        $uploaded = MarkKnecUpload::find($class, $area, $deadline);
        $moreNeeded = max(0, $required - $assessments->count());

        return [
            'class' => $class,
            'area' => $area,
            'deadline' => $deadline,
            'assessments' => $assessments,
            'required' => $required,
            'more_needed' => $moreNeeded,
            'learners' => $learners,
            'missing' => $missing,
            // Everyone is missing a score while assessments are still to be made.
            'missing_count' => $moreNeeded > 0 ? $learners->count() : count($missing),
            'uploaded' => $uploaded,
            'done' => $uploaded !== null || ($moreNeeded === 0 && $missing === [] && $assessments->isNotEmpty()),
            // Worth a reminder: scores still missing and not yet keyed into the KNEC portal.
            'needs_attention' => $uploaded === null && ($moreNeeded > 0 ? $learners->isNotEmpty() : $missing !== []),
        ];
    }

    /**
     * Deadlines still worth showing (upcoming, or passed in the last two weeks), soonest first.
     *
     * @return Collection<int, SbaDeadline>
     */
    public static function deadlines(Carbon $now): Collection
    {
        return SbaDeadline::query()
            ->whereDate('due_on', '>=', $now->copy()->subDays(self::KEEP_PAST_DAYS)->toDateString())
            ->orderBy('due_on')
            ->get();
    }

    /**
     * assessment id => learner id => true, for learners with a score.
     *
     * @param  list<int>  $assessmentIds
     * @return array<int, array<int, true>>
     */
    private static function scored(array $assessmentIds): array
    {
        $scored = [];

        if ($assessmentIds === []) {
            return $scored;
        }

        AssessmentMark::query()->whereIn('assessment_id', $assessmentIds)->whereNotNull('mark')->get(['assessment_id', 'learner_id'])
            ->each(function (AssessmentMark $mark) use (&$scored): void {
                $scored[$mark->assessment_id][$mark->learner_id] = true;
            });

        AssessmentLevel::query()->whereIn('assessment_id', $assessmentIds)->distinct()->get(['assessment_id', 'learner_id'])
            ->each(function (AssessmentLevel $level) use (&$scored): void {
                $scored[$level->assessment_id][$level->learner_id] = true;
            });

        return $scored;
    }
}
