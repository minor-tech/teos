<?php

// app/Support/Assessment/AssessmentSubjects.php

namespace App\Support\Assessment;

use App\Enums\AssessmentType;
use App\Models\Assessment;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The class + learning area pairs a user records results for: what they teach (their teaching
 * assignments, and every assignment in classes they own), or the whole school for a claimed
 * school's admin. Current and last year's classes.
 */
final class AssessmentSubjects
{
    /**
     * @return Collection<int, TeachingAssignment>
     */
    public static function for(User $user): Collection
    {
        return TeachingAssignment::acrossSchools()
            ->where('school_id', $user->school_id)
            ->when(! SchoolClassPolicy::managesSchoolClasses($user), fn (Builder $query) => $query->where(fn (Builder $mine) => $mine
                ->where('teacher_id', $user->id)
                ->orWhere('owner_id', $user->id)))
            ->whereHas('schoolClass', fn (Builder $query) => $query->withoutGlobalScopes()->where('year', '>=', now()->year - 1))
            ->with(['schoolClass' => fn ($query) => $query->withoutGlobalScopes()->with('stream'), 'learningArea' => fn ($query) => $query->withoutGlobalScopes()])
            ->get()
            ->sortBy(fn (TeachingAssignment $assignment) => sprintf('%04d-%d-%s-%s', 9999 - (int) $assignment->schoolClass?->year, (int) $assignment->schoolClass?->grade->value, $assignment->schoolClass?->stream?->name, $assignment->learningArea?->name))
            ->values();
    }

    /**
     * "classId-areaId" => "Grade 7 East · Mathematics (2026)".
     *
     * @return array<string, string>
     */
    public static function options(User $user): array
    {
        return self::for($user)->mapWithKeys(fn (TeachingAssignment $assignment) => [
            $assignment->school_class_id.'-'.$assignment->learning_area_id => __('assessments.subject_option', [
                'class' => $assignment->schoolClass?->name,
                'area' => $assignment->learningArea?->name,
                'year' => $assignment->schoolClass?->year,
            ]),
        ])->all();
    }

    /**
     * The user's assessments (the pairs they record results for), optionally for one "classId-areaId" and one
     * type, with class, learning area and how many marks are in; newest first.
     *
     * @return Builder<Assessment>
     */
    public static function assessments(User $user, string $subject = '', ?AssessmentType $type = null): Builder
    {
        $pairs = self::for($user);

        return Assessment::acrossSchools()
            ->where('school_id', $user->school_id)
            ->where(function (Builder $query) use ($pairs): void {
                $query->whereRaw('1 = 0');
                foreach ($pairs as $pair) {
                    $query->orWhere(fn (Builder $one) => $one->where('school_class_id', $pair->school_class_id)->where('learning_area_id', $pair->learning_area_id));
                }
            })
            ->when(preg_match('/^(\d+)-(\d+)$/', $subject, $match) === 1, fn (Builder $query) => $query->where('school_class_id', (int) $match[1])->where('learning_area_id', (int) $match[2]))
            ->when($type !== null, fn (Builder $query) => $query->where('type', $type->value))
            ->with(['schoolClass.stream', 'learningArea'])
            ->withCount(['marks as entered_marks' => fn (Builder $query) => $query->where(fn (Builder $entered) => $entered->whereNotNull('mark')->orWhere('absent', true))])
            ->latest('assessed_on')
            ->latest('id');
    }
}
