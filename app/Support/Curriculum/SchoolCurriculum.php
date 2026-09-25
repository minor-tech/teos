<?php

// app/Support/Curriculum/SchoolCurriculum.php

namespace App\Support\Curriculum;

use App\Models\LearningArea;
use App\Models\School;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\TeachingAssignment;
use App\Support\CurrentSchool;

/**
 * A school's own curriculum list. One learning area per grade and name (ignoring case) per school,
 * one strand per number per learning area, one sub-strand per number per strand.
 * Also keeps teaching assignments pointing at the right school's list when teachers or schools move.
 */
final class SchoolCurriculum
{
    public static function findArea(int $schoolId, int $grade, string $name): ?LearningArea
    {
        return LearningArea::acrossSchools()
            ->where('school_id', $schoolId)
            ->where('grade', $grade)
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->first();
    }

    /**
     * The school's learning area with this grade and name, created if missing.
     *
     * @return array{0: LearningArea, 1: bool} the area, and whether it was created now
     */
    public static function findOrCreateArea(int $schoolId, int $grade, string $name, ?int $createdBy): array
    {
        if (($existing = self::findArea($schoolId, $grade, $name)) !== null) {
            return [$existing, false];
        }

        $area = new LearningArea;
        app(CurrentSchool::class)->runFor($schoolId, fn () => $area->forceFill([
            'school_id' => $schoolId,
            'grade' => $grade,
            'name' => trim($name),
            'sort_order' => (int) LearningArea::acrossSchools()->where('school_id', $schoolId)->max('sort_order') + 1,
            'created_by' => $createdBy,
        ])->save());

        return [$area, true];
    }

    /**
     * Copy a learning area into another school: reuse the same-named one there, and add any of its
     * strands and sub-strands that are missing (existing names are kept).
     */
    public static function copyArea(LearningArea $from, School $to): LearningArea
    {
        [$target] = self::findOrCreateArea($to->id, $from->grade->value, $from->name, $from->created_by);

        foreach ($from->strands()->with('subStrands')->get() as $strand) {
            $targetStrand = Strand::query()->where('learning_area_id', $target->id)->where('number', $strand->number)->first();

            if ($targetStrand === null) {
                $targetStrand = (new Strand)->forceFill([
                    'learning_area_id' => $target->id, 'number' => $strand->number, 'name' => $strand->name,
                    'sort_order' => $strand->sort_order, 'created_by' => $strand->created_by,
                ]);
                $targetStrand->save();
            }

            foreach ($strand->subStrands as $sub) {
                if (! SubStrand::query()->where('strand_id', $targetStrand->id)->where('number', $sub->number)->exists()) {
                    (new SubStrand)->forceFill([
                        'strand_id' => $targetStrand->id, 'number' => $sub->number, 'name' => $sub->name,
                        'sort_order' => $sub->sort_order, 'created_by' => $sub->created_by,
                    ])->save();
                }
            }
        }

        return $target;
    }

    /**
     * After assignments moved with a teacher: point them at the new school's learning areas
     * (copied over when missing), so nobody's work refers to another school's list.
     *
     * @param  list<int>  $assignmentIds
     */
    public static function remapAssignments(array $assignmentIds, School $to): void
    {
        if ($assignmentIds === []) {
            return;
        }

        $assignments = TeachingAssignment::acrossSchools()->whereKey($assignmentIds)->get(['id', 'learning_area_id']);
        $areas = LearningArea::acrossSchools()->whereKey($assignments->pluck('learning_area_id')->unique())->get()->keyBy('id');
        $targets = [];

        foreach ($assignments as $assignment) {
            $area = $areas->get($assignment->learning_area_id);

            if ($area === null || $area->school_id === $to->id) {
                continue;
            }

            $targets[$area->id] ??= self::copyArea($area, $to)->id;
            TeachingAssignment::acrossSchools()->whereKey($assignment->id)->update(['learning_area_id' => $targets[$area->id]]);
        }
    }

    /**
     * Copy every learning area of one school into another (a personal workspace joining a real school).
     */
    public static function copyAll(School $from, School $to): void
    {
        foreach (LearningArea::acrossSchools()->where('school_id', $from->id)->get() as $area) {
            self::copyArea($area, $to);
        }
    }

    /**
     * School merge: learning areas the kept school already has are merged into its copy (missing
     * strands added, assignments repointed, the duplicate removed); the others simply move.
     *
     * @return list<int> ids of learning areas that moved or were merged
     */
    public static function mergeSchools(School $from, School $into): array
    {
        $handled = [];

        foreach (LearningArea::acrossSchools()->where('school_id', $from->id)->get() as $area) {
            $handled[] = $area->id;
            $match = self::findArea($into->id, $area->grade->value, $area->name);

            if ($match === null) {
                LearningArea::acrossSchools()->whereKey($area->id)->update(['school_id' => $into->id]);

                continue;
            }

            self::copyArea($area, $into);
            TeachingAssignment::acrossSchools()->where('learning_area_id', $area->id)->update(['learning_area_id' => $match->id]);
            LearningArea::acrossSchools()->whereKey($area->id)->delete();
        }

        return $handled;
    }
}
