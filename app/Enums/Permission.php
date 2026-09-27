<?php

// app/Enums/Permission.php

namespace App\Enums;

/**
 * Every TEOS permission, and which roles hold it. This is the one place to change;
 * run `php artisan teos:sync-permissions` afterwards and update docs/PERMISSIONS.md.
 *
 * The super admin gets an explicit list like every other role: there is no "allow everything" rule.
 */
enum Permission: string
{
    case AdminConsole = 'admin.console';

    case CalendarManage = 'calendar.manage';

    case CurriculumManage = 'curriculum.manage';

    case ClassesManageOwn = 'classes.manage-own';
    case ClassesManage = 'classes.manage';

    case LearnersManageOwn = 'learners.manage-own';
    case LearnersManage = 'learners.manage';

    case ScansUse = 'scans.use';

    case TimetableOwn = 'timetable.own';
    case SchoolDayManage = 'school-day.manage';

    case PlannerOwn = 'planner.own';

    case AttendanceMark = 'attendance.mark';

    case AssessmentsManage = 'assessments.manage';
    case SbaDeadlinesManage = 'sba.deadlines.manage';

    case KnecDocumentsManage = 'knec-documents.manage';
    case KnecDocumentsView = 'knec-documents.view';

    case FormsUse = 'forms.use';
    case FormTemplatesManage = 'form-templates.manage';
    case RecordsUse = 'records.use';
    case LessonNotesUse = 'lesson-notes.use';

    case SchoolsViewAny = 'schools.view-any';
    case SchoolsChangeStatus = 'schools.change-status';
    case SchoolsChangePlan = 'schools.change-plan';
    case SchoolsRequestClaim = 'schools.request-claim';
    case SchoolsApproveClaims = 'schools.approve-claims';
    case SchoolsMerge = 'schools.merge';

    case SchoolMembersApprove = 'school.members.approve';

    case SupportImpersonate = 'support.impersonate';

    case UsersView = 'users.view';
    case UsersActivate = 'users.activate';
    case UsersChangeRole = 'users.change-role';

    /**
     * @return list<self>
     */
    public static function forRole(Role $role): array
    {
        return match ($role) {
            Role::SuperAdmin => [
                self::AdminConsole,
                self::CalendarManage,
                self::CurriculumManage,
                self::SbaDeadlinesManage,
                self::KnecDocumentsManage,
                self::FormTemplatesManage,
                self::SchoolsViewAny,
                self::SchoolsChangeStatus,
                self::SchoolsChangePlan,
                self::SchoolsApproveClaims,
                self::SchoolsMerge,
                self::SupportImpersonate,
                self::UsersView,
                self::UsersActivate,
                self::UsersChangeRole,
            ],
            Role::SchoolAdmin => [
                self::ClassesManage,
                self::LearnersManage,
                self::ScansUse,
                self::SchoolDayManage,
                self::PlannerOwn,
                self::AttendanceMark,
                self::AssessmentsManage,
                self::KnecDocumentsView,
                self::FormsUse,
                self::RecordsUse,
                self::LessonNotesUse,
                self::SchoolMembersApprove,
                self::UsersView,
                self::UsersActivate,
                self::UsersChangeRole,
            ],
            Role::Teacher => [
                self::ClassesManageOwn,
                self::LearnersManageOwn,
                self::ScansUse,
                self::TimetableOwn,
                self::SchoolDayManage,
                self::PlannerOwn,
                self::AttendanceMark,
                self::AssessmentsManage,
                self::KnecDocumentsView,
                self::FormsUse,
                self::RecordsUse,
                self::LessonNotesUse,
                self::SchoolsRequestClaim,
            ],
            Role::DeputyPrincipal => [],
        };
    }
}
