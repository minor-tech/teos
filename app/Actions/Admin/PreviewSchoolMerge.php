<?php

// app/Actions/Admin/PreviewSchoolMerge.php

namespace App\Actions\Admin;

use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\Learner;
use App\Models\School;
use App\Support\SchoolOwnedModels;
use Illuminate\Support\Str;

/**
 * What a merge would move, and what to watch out for. Read-only.
 */
class PreviewSchoolMerge
{
    /**
     * @return array{
     *     teachers: int,
     *     school_admins: int,
     *     waiting: int,
     *     records: array<string, int>,
     *     warnings: list<string>,
     *     blockers: list<string>
     * }
     */
    public function handle(School $from, School $into): array
    {
        $records = [];

        foreach (SchoolOwnedModels::all() as $model) {
            $records[Str::of(class_basename($model))->snake()->toString()] = $model::acrossSchools()->where('school_id', $from->id)->count();
        }

        return [
            'teachers' => $from->users()->where('awaiting_approval', false)->count(),
            'school_admins' => $from->users()->whereHas('roles', fn ($query) => $query->where('name', Role::SchoolAdmin->value))->count(),
            'waiting' => $from->users()->where('awaiting_approval', true)->count(),
            'records' => $records,
            'warnings' => $this->warnings($from, $into),
            'blockers' => self::blockers($from, $into),
        ];
    }

    /**
     * Reasons the merge can't happen at all.
     *
     * @return list<string>
     */
    public static function blockers(School $from, School $into): array
    {
        $blockers = [];

        if ($from->is($into)) {
            $blockers[] = __('admin.merge.same_school');
        }

        if ($from->status === SchoolStatus::Suspended || $into->status === SchoolStatus::Suspended) {
            $blockers[] = __('admin.merge.suspended');
        }

        if (($clashes = self::admissionClashes($from, $into)) !== []) {
            $blockers[] = __('admin.merge.admission_clash', ['numbers' => implode(', ', $clashes)]);
        }

        return $blockers;
    }

    /**
     * Admission numbers used at both schools. Only matters when the kept school will be claimed
     * (one numbering for the whole school); teacher-mode learners stay private to each teacher.
     *
     * @return list<string> up to 5 numbers, as the kept school has them
     */
    private static function admissionClashes(School $from, School $into): array
    {
        if ($from->status !== SchoolStatus::Claimed && $into->status !== SchoolStatus::Claimed) {
            return [];
        }

        $fromNumbers = Learner::acrossSchools()
            ->where('school_id', $from->id)
            ->pluck('admission_number')
            ->map(fn (string $number) => mb_strtolower($number))
            ->flip();

        if ($fromNumbers->isEmpty()) {
            return [];
        }

        return Learner::acrossSchools()
            ->where('school_id', $into->id)
            ->orderBy('admission_number')
            ->pluck('admission_number')
            ->filter(fn (string $number) => $fromNumbers->has(mb_strtolower($number)))
            ->unique()
            ->take(5)
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function warnings(School $from, School $into): array
    {
        $warnings = [];

        if ($from->county !== $into->county) {
            $warnings[] = __('admin.merge.warn_county', ['from' => $from->county, 'into' => $into->county]);
        }

        if ($from->status === SchoolStatus::Claimed && $into->status === SchoolStatus::Claimed) {
            $warnings[] = __('admin.merge.warn_both_claimed');
        }

        if ($from->knec_code !== null && $into->knec_code !== null && $from->knec_code !== $into->knec_code) {
            $warnings[] = __('admin.merge.warn_knec', ['from' => $from->knec_code, 'into' => $into->knec_code]);
        }

        return $warnings;
    }
}
