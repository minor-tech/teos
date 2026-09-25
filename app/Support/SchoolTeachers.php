<?php

// app/Support/SchoolTeachers.php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The people a school admin can pick as class teacher or assign to teach: confirmed, active
 * teachers and school admins of the school.
 */
final class SchoolTeachers
{
    /**
     * @return Builder<User>
     */
    public static function query(int $schoolId): Builder
    {
        return User::query()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->where('awaiting_approval', false)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', [Role::Teacher->value, Role::SchoolAdmin->value]));
    }

    /**
     * @return array<int, string> id => name, for dropdowns
     */
    public static function options(int $schoolId): array
    {
        return self::query($schoolId)->orderBy('name')->pluck('name', 'id')->all();
    }
}
