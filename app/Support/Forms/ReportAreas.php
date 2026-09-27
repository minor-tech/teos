<?php

// app/Support/Forms/ReportAreas.php

namespace App\Support\Forms;

use App\Enums\Level;
use App\Models\Assessment;
use App\Models\AssessmentCriterionLevel;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\FormDocument;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\Term;
use App\Models\User;
use App\Support\Assessment\LevelMapping;
use App\Support\SchoolCalendar;
use Illuminate\Support\Collection;

/**
 * The termly report's learning areas: the areas taught in the class (and any with results), each with the learner's
 * level and, where marks were used, the average percentage, and the subject teacher's comment
 * (data.areas[area id] = {text, approved, drafted}). An issued report keeps the results it was issued with.
 */
final class ReportAreas
{
    /**
     * The learning areas of the class: those assigned to a teacher, then those with assessments.
     *
     * @return Collection<int, array{id: int, name: string, teacher_ids: list<int>}>
     */
    public static function areas(SchoolClass $class): Collection
    {
        $assignments = TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->get(['teacher_id', 'learning_area_id']);
        $assessed = Assessment::acrossSchools()->where('school_class_id', $class->id)->whereYear('assessed_on', $class->year)->distinct()->pluck('learning_area_id');
        $ids = $assignments->pluck('learning_area_id')->merge($assessed)->unique()->values()->all();

        return LearningArea::acrossSchools()->whereKey($ids)->orderBy('name')->get(['id', 'name'])
            ->map(fn (LearningArea $area) => [
                'id' => $area->id,
                'name' => $area->name,
                'teacher_ids' => $assignments->where('learning_area_id', $area->id)->pluck('teacher_id')->map(fn ($id) => (int) $id)->unique()->values()->all(),
            ])->values();
    }

    /**
     * The learner's result per learning area for the term (or year): the level from every mark and level entered
     * (points averaged, EE 4 … BE 1) and the average percentage of marked assessments.
     *
     * @return array<int, array{level: Level|null, percent: float|null}>
     */
    public static function results(Learner $learner, SchoolClass $class, int $year, ?Term $term): array
    {
        return self::gather($class, $year, $term, [$learner->id], null)[$learner->id] ?? [];
    }

    /**
     * Every learner's result in one learning area of the class: learner id => {level, percent}.
     *
     * @param  list<int>  $learnerIds
     * @return array<int, array{level: Level|null, percent: float|null}>
     */
    public static function classResults(SchoolClass $class, int $areaId, int $year, ?Term $term, array $learnerIds): array
    {
        return array_map(fn (array $areas) => $areas[$areaId] ?? ['level' => null, 'percent' => null], self::gather($class, $year, $term, $learnerIds, $areaId));
    }

    /**
     * @param  list<int>  $learnerIds
     * @return array<int, array<int, array{level: Level|null, percent: float|null}>> learner id => area id => result
     */
    private static function gather(SchoolClass $class, int $year, ?Term $term, array $learnerIds, ?int $areaId): array
    {
        $from = $term?->starts_on?->toDateString();
        $to = $term?->ends_on?->toDateString();
        $assessments = Assessment::acrossSchools()
            ->where('school_class_id', $class->id)
            ->whereYear('assessed_on', $year)
            ->when($areaId !== null, fn ($query) => $query->where('learning_area_id', $areaId))
            ->when($from !== null, fn ($query) => $query->whereDate('assessed_on', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('assessed_on', '<=', $to))
            ->get(['id', 'learning_area_id', 'out_of'])
            ->keyBy('id');

        if ($assessments->isEmpty() || $learnerIds === []) {
            return [];
        }

        $mapping = LevelMapping::for(School::query()->find($class->school_id));
        $points = [];
        $percents = [];

        foreach ([AssessmentLevel::class, AssessmentCriterionLevel::class] as $model) {
            $model::query()->whereIn('learner_id', $learnerIds)->whereIn('assessment_id', $assessments->keys())->get(['assessment_id', 'learner_id', 'level'])
                ->each(function (AssessmentLevel|AssessmentCriterionLevel $level) use ($assessments, &$points): void {
                    $points[$level->learner_id][$assessments[$level->assessment_id]->learning_area_id][] = $level->level->points();
                });
        }

        AssessmentMark::query()->whereIn('learner_id', $learnerIds)->whereNotNull('mark')->whereIn('assessment_id', $assessments->keys())->get(['assessment_id', 'learner_id', 'mark'])
            ->each(function (AssessmentMark $mark) use ($assessments, $mapping, &$points, &$percents): void {
                $assessment = $assessments[$mark->assessment_id];
                if ($assessment->out_of) {
                    $percent = (float) $mark->mark / $assessment->out_of * 100;
                    $percents[$mark->learner_id][$assessment->learning_area_id][] = $percent;
                    $points[$mark->learner_id][$assessment->learning_area_id][] = $mapping->levelFor($percent)->points();
                }
            });

        $results = [];
        foreach ($points as $learnerId => $areas) {
            foreach ($areas as $id => $list) {
                $marks = $percents[$learnerId][$id] ?? [];
                $results[(int) $learnerId][(int) $id] = [
                    'level' => Level::fromPoints(array_sum($list) / count($list)),
                    'percent' => $marks === [] ? null : round(array_sum($marks) / count($marks), 1),
                ];
            }
        }

        return $results;
    }

    /**
     * What the report shows per learning area: the snapshot of an issued report, otherwise worked out now.
     *
     * @return list<array{id: int, name: string, level: string|null, percent: float|null, comment: string, approved: bool, drafted: bool}>
     */
    public static function forReport(FormDocument $document, ?Learner $learner, ?SchoolClass $class, ?Term $term): array
    {
        if ($document->isLocked() && isset($document->data['area_results'])) {
            return self::withComments($document, (array) $document->data['area_results']);
        }

        if ($learner === null || $class === null) {
            return [];
        }

        return self::withComments($document, self::snapshot($learner, $class, $document->year, $term));
    }

    /**
     * @return list<array{id: int, name: string, level: string|null, percent: float|null}>
     */
    public static function snapshot(Learner $learner, SchoolClass $class, int $year, ?Term $term): array
    {
        $results = self::results($learner, $class, $year, $term);

        return self::areas($class)->map(fn (array $area) => [
            'id' => $area['id'],
            'name' => $area['name'],
            'level' => $results[$area['id']]['level']?->value ?? null,
            'percent' => $results[$area['id']]['percent'] ?? null,
        ])->all();
    }

    /**
     * @param  list<array{id: int, name: string, level: string|null, percent: float|null}>  $rows
     * @return list<array{id: int, name: string, level: string|null, percent: float|null, comment: string, approved: bool, drafted: bool}>
     */
    private static function withComments(FormDocument $document, array $rows): array
    {
        return array_values(array_map(function (array $row) use ($document): array {
            $entry = (array) ($document->data['areas'][$row['id']] ?? []);

            return $row + ['comment' => (string) ($entry['text'] ?? ''), 'approved' => (bool) ($entry['approved'] ?? false), 'drafted' => (bool) ($entry['drafted'] ?? false)];
        }, $rows));
    }

    /**
     * "31 of 45 comments approved": the learning-area comments of a class's reports (reports × areas).
     *
     * @param  Collection<int, FormDocument>  $documents
     * @return array{approved: int, total: int, reports_approved: int}
     */
    public static function progress(Collection $documents, SchoolClass $class): array
    {
        $areaIds = self::areas($class)->pluck('id')->all();
        $approved = 0;
        $reportsApproved = 0;

        foreach ($documents as $document) {
            foreach ($areaIds as $areaId) {
                if ($document->data['areas'][$areaId]['approved'] ?? false) {
                    $approved++;
                }
            }
            if ($document->isLocked() || isset($document->data['class_approved'])) {
                $reportsApproved++;
            }
        }

        return ['approved' => $approved, 'total' => $documents->count() * count($areaIds), 'reports_approved' => $reportsApproved];
    }

    /**
     * Whether the user writes this learning area's comments in the class: they teach it there, or they prepare the
     * class's reports (the class teacher can finish any comment).
     */
    public static function canComment(User $user, SchoolClass $class, int $areaId): bool
    {
        if (FormAccess::canPrepare($user, $class)) {
            return true;
        }

        return FormAccess::canUse($user) && $class->school_id === $user->school_id
            && TeachingAssignment::acrossSchools()->where('school_class_id', $class->id)->where('learning_area_id', $areaId)->where('teacher_id', $user->id)->exists();
    }

    /**
     * The term a report is for: the one chosen, else the current term, else (on holiday) the term that ended last.
     */
    public static function term(?int $termId): ?Term
    {
        if ($termId !== null) {
            return Term::query()->find($termId);
        }

        return app(SchoolCalendar::class)->currentTerm()
            ?? Term::query()->whereHas('academicYear', fn ($query) => $query->where('year', now()->year))->whereDate('starts_on', '<=', now()->toDateString())->orderByDesc('starts_on')->first();
    }

    /**
     * @return Collection<int, Term> this year's terms
     */
    public static function terms(): Collection
    {
        return Term::query()->whereHas('academicYear', fn ($query) => $query->where('year', now()->year))->orderBy('number')->get();
    }
}
