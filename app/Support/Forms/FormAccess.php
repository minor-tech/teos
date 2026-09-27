<?php

// app/Support/Forms/FormAccess.php

namespace App\Support\Forms;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\SchoolClassPolicy;

/**
 * Who may do what with forms:
 *   prepare - the class teacher, the class's owner when it has none, or a claimed school's admin;
 *   issue   - the head of institution: a claimed school's admin. In a teacher-mode school (no school admin in
 *             TEOS) the class's owner issues their own class's forms (logged in docs/DECISIONS.md, Phase F).
 */
final class FormAccess
{
    public static function canUse(User $user): bool
    {
        return $user->school_id !== null && $user->checkPermissionTo(Permission::FormsUse->value);
    }

    public static function canPrepare(User $user, SchoolClass $class): bool
    {
        if (! self::canUse($user) || $class->school_id !== $user->school_id) {
            return false;
        }

        return SchoolClassPolicy::managesSchoolClasses($user)
            || $class->class_teacher_id === $user->id
            || ($class->class_teacher_id === null && $class->owner_id === $user->id)
            || ($user->school?->status !== SchoolStatus::Claimed && $class->owner_id === $user->id);
    }

    public static function canIssue(User $user, SchoolClass $class): bool
    {
        if (! self::canUse($user) || $class->school_id !== $user->school_id) {
            return false;
        }

        return $user->school?->status === SchoolStatus::Claimed
            ? $user->hasRole(Role::SchoolAdmin->value)
            : $class->owner_id === $user->id;
    }
}
