<?php

// app/Actions/Schools/JoinRealSchool.php

namespace App\Actions\Schools;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A teacher in a personal workspace joins their real school, taking their own records with them.
 * A teacher-mode school: they are a member at once. A claimed school: an unconfirmed member until
 * the school admin confirms them (they only see their own records until then).
 */
class JoinRealSchool
{
    public function __construct(private MoveTeacher $moveTeacher) {}

    public static function canJoin(User $teacher): bool
    {
        return (bool) $teacher->school?->is_personal;
    }

    /**
     * @throws AuthorizationException when the teacher isn't in a personal workspace
     * @throws ValidationException when the school can't be joined
     */
    public function handle(User $teacher, int $schoolId): User
    {
        if (! self::canJoin($teacher)) {
            throw new AuthorizationException;
        }

        $school = School::query()
            ->whereKey($schoolId)
            ->where('is_personal', false)
            ->where('status', '!=', SchoolStatus::Suspended->value)
            ->first();

        if ($school === null) {
            throw ValidationException::withMessages(['school_id' => __('signup.school_not_found')]);
        }

        $claimed = $school->status === SchoolStatus::Claimed;

        return DB::transaction(function () use ($teacher, $school, $claimed): User {
            $this->moveTeacher->handle($teacher, $school, unconfirmed: $claimed);

            if ($claimed) {
                app(CurrentSchool::class)->runFor($school, function () use ($teacher): void {
                    (new SchoolJoinRequest)->forceFill(['user_id' => $teacher->id])->save();
                });
            }

            return $teacher->refresh();
        });
    }
}
