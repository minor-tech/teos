<?php

// app/Actions/Schools/MoveTeacher.php

namespace App\Actions\Schools;

use App\Enums\ClaimStatus;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\User;
use App\Support\Audit;
use App\Support\Curriculum\SchoolCurriculum;
use App\Support\SchoolOwnedModels;
use App\Support\StreamRemapper;
use Illuminate\Support\Facades\DB;

/**
 * Moves one teacher to another school together with the records they own (teacher records).
 * School records (claims, join requests) stay behind; the teacher's waiting claims are cancelled.
 * An empty personal workspace left behind is marked merged and removed.
 */
class MoveTeacher
{
    public function handle(User $teacher, School $to, bool $unconfirmed, ?User $actor = null): User
    {
        return DB::transaction(function () use ($teacher, $to, $unconfirmed, $actor): User {
            $from = $teacher->school;

            SchoolClaim::acrossSchools()
                ->where('user_id', $teacher->id)
                ->where('status', ClaimStatus::Pending->value)
                ->update(['status' => ClaimStatus::Cancelled->value, 'updated_at' => now()]);

            $moved = [];

            if ($from !== null) {
                foreach (SchoolOwnedModels::teacherRecords() as $model) {
                    $instance = new $model;
                    $query = $model::acrossSchools()->where('school_id', $from->id)->where($instance->ownerColumn(), $teacher->id);
                    $ids = (clone $query)->pluck('id')->all();
                    $query->update(['school_id' => $to->id]);
                    $moved[class_basename($model)] = $ids;
                }
            }

            StreamRemapper::remapClasses($moved['SchoolClass'] ?? [], $to);

            // Curriculum is a school list: a workspace's whole list comes along (only this teacher
            // built it); from a real school, only the learning areas their assignments use.
            if ($from !== null && $from->is_personal) {
                SchoolCurriculum::copyAll($from, $to);
            }
            SchoolCurriculum::remapAssignments($moved['TeachingAssignment'] ?? [], $to);

            $teacher->forceFill(['school_id' => $to->id, 'awaiting_approval' => $unconfirmed])->save();

            if ($from !== null && $from->is_personal && ! $from->users()->exists()) {
                $from->forceFill(['merged_into_id' => $to->id])->save();
                $from->delete();
            }

            Audit::record('user.moved_school', $actor ?? $teacher, $teacher, array_filter([
                'from_school_id' => $from?->id,
                'to_school_id' => $to->id,
                'unconfirmed' => $unconfirmed ?: null,
                'moved_records' => $moved === [] ? null : $moved,
            ], fn ($value) => $value !== null));

            return $teacher;
        });
    }
}
