<?php

// app/Actions/Schools/RequestToJoinSchool.php

namespace App\Actions\Schools;

use App\Models\School;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;

/**
 * Puts a teacher into a claimed school as "waiting for approval" and creates the pending request.
 * Until a school admin approves, the teacher can't reach the school's data.
 */
class RequestToJoinSchool
{
    public function handle(User $teacher, School $school): SchoolJoinRequest
    {
        $teacher->forceFill(['school_id' => $school->id, 'awaiting_approval' => true])->save();

        $request = app(CurrentSchool::class)->runFor($school, function () use ($teacher): SchoolJoinRequest {
            $request = new SchoolJoinRequest;
            $request->forceFill(['user_id' => $teacher->id])->save();

            return $request;
        });

        Audit::record('school.join_requested', $teacher, $request);

        return $request;
    }
}
