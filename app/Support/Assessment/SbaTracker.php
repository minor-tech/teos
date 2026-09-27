<?php

// app/Support/Assessment/SbaTracker.php

namespace App\Support\Assessment;

use App\Enums\AssessmentType;
use App\Enums\SbaStatus;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\KnecUpload;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SbaScheduleEntry;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Policies\SchoolClassPolicy;
use App\Support\Attendance\ClassRoll;
use App\Support\Knec\LearningAreaMatcher;
use App\Support\TeacherGrades;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The SBA tracker, following KNEC's process (circular KNEC/GEN/TD/CIR/CBA/2024/001): for each schedule
 * entry of this year that applies to a class and learning area the teacher teaches, a card with its status
 * worked out from the dates, the SBA assessment linked to it in TEOS and the "uploaded to KNEC" mark:
 *   not open yet -> open (administer and score) -> scores in TEOS (x of y) -> uploaded; overdue once the last
 *   upload date has passed without the mark.
 * An integrated assessment (no learning areas) is one card per class, for the class teacher (or the owner).
 * A learner has a score when they have a mark (not absent) or at least one rubric level.
 *
 * @phpstan-type Card array{
 *     key: string, entry: SbaScheduleEntry, class: SchoolClass, area: LearningArea|null, knec_name: string|null,
 *     recipient_id: int|null, assessments: Collection<int, Assessment>, learners: Collection<int, Learner>,
 *     missing: Collection<int, Learner>, scored_count: int, total: int, uploaded: KnecUpload|null,
 *     status: SbaStatus, opens_in: int, upload_in: int,
 * }
 */
final class SbaTracker
{
    /**
     * The teacher's cards for this year, most urgent first.
     *
     * @return list<Card>
     */
    public static function forUser(User $user, ?Carbon $now = null): array
    {
        $now ??= now();
        $pairs = AssessmentSubjects::for($user)->filter(fn (TeachingAssignment $pair) => $pair->schoolClass?->year === $now->year)->values();

        $cards = self::cards($pairs, self::entries($now), $now, fn (SchoolClass $class) => self::doesWholeClass($user, $class) ? $user->id : null);

        return self::sorted($cards);
    }

    /**
     * This year's schedule entries (the year the tools open), with their document.
     *
     * @return Collection<int, SbaScheduleEntry>
     */
    public static function entries(Carbon $now): Collection
    {
        return SbaScheduleEntry::query()
            ->with('document:id,title,reference,issuer,type')
            ->whereYear('opens_on', $now->year)
            ->orderBy('upload_by')
            ->orderBy('id')
            ->get();
    }

    /**
     * Earlier years' entries for the grades the teacher teaches (or every grade): history, all closed.
     *
     * @return Collection<int, SbaScheduleEntry>
     */
    public static function history(User $user, ?Carbon $now = null, bool $allGrades = false): Collection
    {
        $grades = TeacherGrades::for($user);

        return SbaScheduleEntry::query()
            ->with('document:id,title,reference,issuer,type')
            ->whereYear('opens_on', '<', ($now ?? now())->year)
            ->orderByDesc('upload_by')
            ->orderBy('section')
            ->limit(60)
            ->get()
            ->filter(fn (SbaScheduleEntry $entry) => $allGrades || collect($grades)->contains(fn ($grade) => $entry->appliesToGrade($grade)))
            ->values();
    }

    /**
     * Cards for these class + learning area pairs. Whole-class entries go to whoever $wholeClassFor names
     * for the class (null = nobody here).
     *
     * @param  Collection<int, TeachingAssignment>  $pairs  with schoolClass (and stream) and learningArea
     * @param  Collection<int, SbaScheduleEntry>  $entries
     * @param  (callable(SchoolClass): ?int)|null  $wholeClassFor
     * @return list<Card>
     */
    public static function cards(Collection $pairs, Collection $entries, Carbon $now, ?callable $wholeClassFor = null): array
    {
        $matcher = app(LearningAreaMatcher::class);
        $specs = [];

        foreach ($entries as $entry) {
            foreach ($pairs as $pair) {
                $class = $pair->schoolClass;
                $area = $pair->learningArea;

                if ($class === null || $area === null || $class->year !== $entry->year() || ! $entry->appliesToGrade($class->grade)) {
                    continue;
                }

                if ($entry->isWholeClass()) {
                    $key = $entry->id.'-'.$class->id.'-0';
                    if (! isset($specs[$key]) && $wholeClassFor !== null && ($recipient = $wholeClassFor($class)) !== null) {
                        $specs[$key] = [$entry, $class, null, null, $recipient];
                    }

                    continue;
                }

                foreach ($entry->learning_areas as $name) {
                    if ($matcher->area($class->school_id, $class->grade, $name)?->id === $area->id) {
                        $specs[$entry->id.'-'.$class->id.'-'.$area->id] ??= [$entry, $class, $area, $name, $pair->teacher_id ?? $pair->owner_id];

                        break;
                    }
                }
            }
        }

        return self::build($specs, $now);
    }

    /**
     * One card (the detail screen), or null when the entry doesn't apply to this class and learning area.
     *
     * @return Card|null
     */
    public static function card(SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area, ?Carbon $now = null): ?array
    {
        $now ??= now();

        if (! self::fits($entry, $class, $area)) {
            return null;
        }

        $name = null;
        if ($area !== null) {
            $matcher = app(LearningAreaMatcher::class);
            $name = collect($entry->learning_areas)->first(fn (string $candidate) => $matcher->area($class->school_id, $class->grade, $candidate)?->id === $area->id);
        }

        return self::build([$entry->id.'-'.$class->id.'-'.($area?->id ?? 0) => [$entry, $class, $area, $name, null]], $now)[0] ?? null;
    }

    /**
     * Whether an entry applies to this class (its grade and year) and learning area (one of its names
     * matched to the school's area), or to the whole class for an integrated assessment.
     */
    public static function fits(SbaScheduleEntry $entry, SchoolClass $class, ?LearningArea $area): bool
    {
        if ($class->year !== $entry->year() || ! $entry->appliesToGrade($class->grade)) {
            return false;
        }

        if ($entry->isWholeClass()) {
            return $area === null;
        }

        if ($area === null || $area->school_id !== $class->school_id) {
            return false;
        }

        $matcher = app(LearningAreaMatcher::class);

        return collect($entry->learning_areas)->contains(fn (string $name) => $matcher->area($class->school_id, $class->grade, $name)?->id === $area->id);
    }

    /**
     * Who may work on a card: the class + learning area's teacher (as for results); for a whole-class
     * entry, the class teacher, the class's owner when it has none, or a claimed school's admin.
     */
    public static function canWork(User $user, SchoolClass $class, ?LearningArea $area): bool
    {
        if ($class->school_id !== $user->school_id) {
            return false;
        }

        return $area !== null ? AssessmentPolicy::teaches($user, $class, $area) : self::doesWholeClass($user, $class);
    }

    public static function doesWholeClass(User $user, SchoolClass $class): bool
    {
        return SchoolClassPolicy::managesSchoolClasses($user)
            || $class->class_teacher_id === $user->id
            || ($class->class_teacher_id === null && $class->owner_id === $user->id);
    }

    /**
     * @param  list<Card>  $cards
     * @return list<Card>
     */
    public static function sorted(array $cards): array
    {
        usort($cards, fn (array $a, array $b) => [$a['status']->sortOrder(), $a['entry']->upload_by->timestamp, $a['class']->name, $a['area']?->name]
            <=> [$b['status']->sortOrder(), $b['entry']->upload_by->timestamp, $b['class']->name, $b['area']?->name]);

        return $cards;
    }

    /**
     * @param  array<string, array{0: SbaScheduleEntry, 1: SchoolClass, 2: LearningArea|null, 3: string|null, 4: int|null}>  $specs
     * @return list<Card>
     */
    private static function build(array $specs, Carbon $now): array
    {
        if ($specs === []) {
            return [];
        }

        $entryIds = array_values(array_unique(array_map(fn (array $spec) => $spec[0]->id, $specs)));
        $classIds = array_values(array_unique(array_map(fn (array $spec) => $spec[1]->id, $specs)));

        $linked = Assessment::acrossSchools()
            ->whereIn('sba_schedule_entry_id', $entryIds)
            ->whereIn('school_class_id', $classIds)
            ->where('type', AssessmentType::Sba->value)
            ->orderBy('assessed_on')
            ->get()
            ->groupBy(fn (Assessment $assessment) => $assessment->sba_schedule_entry_id.'-'.$assessment->school_class_id);

        $scored = self::scored($linked->flatten()->map(fn (Assessment $assessment) => $assessment->id)->all());

        $uploads = KnecUpload::acrossSchools()
            ->whereIn('sba_schedule_entry_id', $entryIds)
            ->whereIn('school_class_id', $classIds)
            ->get()
            ->keyBy(fn (KnecUpload $upload) => $upload->sba_schedule_entry_id.'-'.$upload->school_class_id.'-'.($upload->learning_area_id ?? 0));

        $today = $now->copy()->startOfDay();
        $rolls = [];
        $cards = [];

        foreach ($specs as $key => [$entry, $class, $area, $name, $recipient]) {
            $learners = $rolls[$class->id] ??= ClassRoll::learners($class);
            $assessments = ($linked->get($entry->id.'-'.$class->id) ?? collect())
                ->filter(fn (Assessment $assessment) => $area === null || $assessment->learning_area_id === $area->id)
                ->values();

            $missing = $assessments->isEmpty()
                ? $learners
                : $learners->filter(fn (Learner $learner) => $assessments->contains(fn (Assessment $assessment) => ! isset($scored[$assessment->id][$learner->id])))->values();

            $uploaded = $uploads->get($key);

            $status = match (true) {
                $uploaded !== null => SbaStatus::Uploaded,
                $today->lt($entry->opens_on) => SbaStatus::NotOpen,
                $today->gt($entry->upload_by) => SbaStatus::Overdue,
                $assessments->isNotEmpty() => SbaStatus::Scoring,
                default => SbaStatus::Open,
            };

            $cards[] = [
                'key' => $key,
                'entry' => $entry,
                'class' => $class,
                'area' => $area,
                'knec_name' => $name,
                'recipient_id' => $recipient,
                'assessments' => $assessments,
                'learners' => $learners,
                'missing' => $missing,
                'scored_count' => $learners->count() - $missing->count(),
                'total' => $learners->count(),
                'uploaded' => $uploaded,
                'status' => $status,
                'opens_in' => (int) $today->diffInDays($entry->opens_on, false),
                'upload_in' => (int) $today->diffInDays($entry->upload_by, false),
            ];
        }

        return $cards;
    }

    /**
     * assessment id => learner id => true, for learners with a score.
     *
     * @param  list<int>  $assessmentIds
     * @return array<int, array<int, true>>
     */
    public static function scored(array $assessmentIds): array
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

        AssessmentCriterionLevel::query()->whereIn('assessment_id', $assessmentIds)->distinct()->get(['assessment_id', 'learner_id'])
            ->each(function (AssessmentCriterionLevel $level) use (&$scored): void {
                $scored[$level->assessment_id][$level->learner_id] = true;
            });

        return $scored;
    }
}
