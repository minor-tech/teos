<?php

// app/Actions/Admin/MergeSchools.php

namespace App\Actions\Admin;

use App\Enums\ClaimStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\SchoolStatus;
use App\Events\SchoolStatusChanged;
use App\Models\CocurricularAchievement;
use App\Models\CocurricularActivity;
use App\Models\CocurricularMember;
use App\Models\LearningArea;
use App\Models\LearningAreaLink;
use App\Models\Rubric;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\SchoolJoinRequest;
use App\Models\Stream;
use App\Models\User;
use App\Support\Audit;
use App\Support\Curriculum\SchoolCurriculum;
use App\Support\SchoolOwnedModels;
use App\Support\StreamRemapper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Merges a duplicate school ($from) into the school to keep ($into), in one transaction.
 * Users and every school-owned record move; $from is marked merged and soft-deleted.
 * The audit row lists every moved id, so a merge can be reversed by hand if needed.
 */
class MergeSchools
{
    /**
     * @throws ValidationException when there is no reason or the merge is blocked
     */
    public function handle(User $actor, School $from, School $into, string $reason): School
    {
        Gate::forUser($actor)->authorize('merge', School::class);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('admin.merge.reason_required')]);
        }

        if (($blockers = PreviewSchoolMerge::blockers($from, $into)) !== []) {
            throw ValidationException::withMessages(['reason' => $blockers[0]]);
        }

        return DB::transaction(function () use ($actor, $from, $into, $reason): School {
            $intoStatusBefore = $into->status;
            $newStatus = $from->status === SchoolStatus::Claimed || $into->status === SchoolStatus::Claimed
                ? SchoolStatus::Claimed
                : SchoolStatus::TeacherMode;

            // Claims: once the kept school is claimed, waiting claims on either school are turned down.
            if ($newStatus === SchoolStatus::Claimed) {
                SchoolClaim::acrossSchools()
                    ->whereIn('school_id', [$from->id, $into->id])
                    ->where('status', ClaimStatus::Pending->value)
                    ->update([
                        'status' => ClaimStatus::Rejected->value,
                        'decided_by' => $actor->id,
                        'decided_at' => now(),
                        'decision_reason' => __('admin.merge.claim_rejected'),
                        'updated_at' => now(),
                    ]);
            }

            // Waiting teachers: with no school admin at the kept school, they simply become members.
            if ($newStatus === SchoolStatus::TeacherMode) {
                $waitingIds = SchoolJoinRequest::acrossSchools()
                    ->where('school_id', $from->id)
                    ->where('status', JoinRequestStatus::Pending->value)
                    ->pluck('user_id');

                SchoolJoinRequest::acrossSchools()
                    ->where('school_id', $from->id)
                    ->where('status', JoinRequestStatus::Pending->value)
                    ->update(['status' => JoinRequestStatus::Approved->value, 'decided_by' => $actor->id, 'decided_at' => now(), 'updated_at' => now()]);

                User::query()->whereKey($waitingIds)->update(['awaiting_approval' => false]);
            }

            // Move users and every school-owned record.
            $movedUsers = $from->users()->pluck('id')->all();
            User::query()->whereKey($movedUsers)->update(['school_id' => $into->id]);

            // Streams: same name reused at the kept school, others moved.
            StreamRemapper::mergeStreams($from, $into);

            // Curriculum: same learning area (grade + name) merged into the kept school's, others moved.
            $movedRecords = ['LearningArea' => SchoolCurriculum::mergeSchools($from, $into)];

            // KNEC learning area links: the kept school's answer wins where both schools gave one.
            $keptLinks = LearningAreaLink::acrossSchools()->where('school_id', $into->id)->get()->map(fn (LearningAreaLink $link) => $link->grade->value.'|'.$link->name_key)->all();
            $clashing = LearningAreaLink::acrossSchools()->where('school_id', $from->id)->get()
                ->filter(fn (LearningAreaLink $link) => in_array($link->grade->value.'|'.$link->name_key, $keptLinks, true))
                ->modelKeys();
            LearningAreaLink::acrossSchools()->whereKey($clashing)->delete();

            // Co-curricular activities with the same name: members and achievements join the kept school's activity.
            $keptActivities = CocurricularActivity::acrossSchools()->where('school_id', $into->id)->pluck('id', 'name');
            foreach (CocurricularActivity::acrossSchools()->where('school_id', $from->id)->get() as $activity) {
                $keptId = $keptActivities[$activity->name] ?? null;
                if ($keptId === null) {
                    continue;
                }
                $already = CocurricularMember::query()->where('activity_id', $keptId)->pluck('learner_id')->all();
                CocurricularMember::query()->where('activity_id', $activity->id)->whereIn('learner_id', $already)->delete();
                CocurricularMember::query()->where('activity_id', $activity->id)->update(['activity_id' => $keptId]);
                CocurricularAchievement::query()->where('activity_id', $activity->id)->update(['activity_id' => $keptId]);
                $activity->delete();
            }

            // Rubrics with the same name at both schools: the moved one gets "(merged)" added.
            $keptRubrics = Rubric::acrossSchools()->where('school_id', $into->id)->pluck('name')->all();
            foreach (Rubric::acrossSchools()->where('school_id', $from->id)->whereIn('name', $keptRubrics)->get() as $rubric) {
                $rubric->forceFill(['name' => mb_substr($rubric->name, 0, 110).' (merged)'])->save();
            }

            foreach (SchoolOwnedModels::all() as $model) {
                if ($model === Stream::class || $model === LearningArea::class) {
                    continue;
                }

                $ids = $model::acrossSchools()->where('school_id', $from->id)->pluck('id')->all();
                $model::acrossSchools()->whereKey($ids)->update(['school_id' => $into->id]);
                $movedRecords[class_basename($model)] = $ids;
            }

            // KNEC code: copy it over if only the duplicate had one.
            $knecNote = null;
            if ($from->knec_code !== null) {
                if ($into->knec_code === null) {
                    $code = $from->knec_code;
                    $from->forceFill(['knec_code' => null])->save();
                    $into->forceFill(['knec_code' => $code])->save();
                } elseif ($into->knec_code !== $from->knec_code) {
                    $knecNote = $from->knec_code;
                }
            }

            if ($intoStatusBefore !== $newStatus) {
                $into->forceFill(['status' => $newStatus])->save();
                SchoolStatusChanged::dispatch($actor, $into, $intoStatusBefore, $newStatus, $reason);
            }

            $from->forceFill(['merged_into_id' => $into->id])->save();
            $from->delete();

            Audit::record('school.merged', $actor, $into, array_filter([
                'from_school_id' => $from->id,
                'from_school_name' => $from->name,
                'reason' => $reason,
                'moved_user_ids' => $movedUsers,
                'moved_records' => $movedRecords,
                'discarded_knec_code' => $knecNote,
            ], fn ($value) => $value !== null));

            return $into->refresh();
        });
    }
}
