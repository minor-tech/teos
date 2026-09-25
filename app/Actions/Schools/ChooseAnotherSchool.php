<?php

// app/Actions/Schools/ChooseAnotherSchool.php

namespace App\Actions\Schools;

use App\Enums\JoinRequestStatus;
use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * After a declined join request: join a teacher-mode school straight away,
 * or ask to join another claimed school.
 */
class ChooseAnotherSchool
{
    public function __construct(private RequestToJoinSchool $requestToJoin) {}

    public static function canChoose(User $teacher): bool
    {
        return $teacher->awaiting_approval
            && SchoolJoinRequest::latestFor($teacher)?->status === JoinRequestStatus::Declined;
    }

    /**
     * @throws AuthorizationException when the teacher's last request wasn't declined
     * @throws ValidationException when the school can't be joined
     */
    public function handle(User $teacher, int $schoolId): User
    {
        if (! self::canChoose($teacher)) {
            throw new AuthorizationException;
        }

        $school = School::query()->whereKey($schoolId)->where('status', '!=', SchoolStatus::Suspended->value)->first();

        if ($school === null) {
            throw ValidationException::withMessages(['school_id' => __('signup.school_not_found')]);
        }

        return DB::transaction(function () use ($teacher, $school): User {
            if ($school->status === SchoolStatus::Claimed) {
                $this->requestToJoin->handle($teacher, $school);

                return $teacher;
            }

            $teacher->forceFill(['school_id' => $school->id, 'awaiting_approval' => false])->save();
            Audit::record('school.joined', $teacher, $teacher, ['school_id' => $school->id]);

            return $teacher;
        });
    }
}
