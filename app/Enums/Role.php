<?php

// app/Enums/Role.php

namespace App\Enums;

/**
 * TEOS roles. Their permissions are listed in Permission::forRole() and docs/PERMISSIONS.md.
 */
enum Role: string
{
    /** Runs the platform. Has no school and no other role. */
    case SuperAdmin = 'super-admin';

    case SchoolAdmin = 'school-admin';
    case Teacher = 'teacher';

    /** Defined now for Phase 4 (timetable); no permissions yet. */
    case DeputyPrincipal = 'deputy-principal';

    public function label(): string
    {
        return __('roles.'.$this->value);
    }

    /**
     * Roles that belong to a school (everything except super-admin).
     *
     * @return list<self>
     */
    public static function schoolRoles(): array
    {
        return [self::SchoolAdmin, self::Teacher, self::DeputyPrincipal];
    }

    /**
     * Roles a school admin may give or remove within their own school.
     *
     * @return list<self>
     */
    public static function managedBySchoolAdmin(): array
    {
        return [self::Teacher, self::DeputyPrincipal];
    }
}
