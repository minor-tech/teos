# TEOS — Permissions

This file is the source of truth for who can reach every route.

- Every route must have a row here. The route coverage test (Sprint 0.2) fails if a route has no permission rule.
- Authorization is enforced with policies and route middleware, never only by hiding buttons.
- Keep rows sorted by URI. Update this file in the same commit as the route.

## Access levels

| Level | Meaning |
|---|---|
| Public | Anyone, signed in or not |
| Guest | Only people who are not signed in (`guest` middleware); signed-in users are sent home |
| Signed in | Any signed-in, active user (`auth` middleware) |
| Local only | Only when `APP_ENV=local`; returns 404 everywhere else (`local.only` middleware) |
| Permission | A signed-in user whose role holds the named permission (`permission:` middleware or a policy) |

## Roles

| Role | School | Notes |
|---|---|---|
| `super-admin` | None | Runs the platform. Created only by `php artisan teos:create-super-admin`; never given or removed in the app. Holds no other role |
| `school-admin` | One | Manages teachers and deputy principals in their own school. Made school admin only by the super admin |
| `teacher` | One | |
| `deputy-principal` | One | Defined for Phase 4 (timetable); no permissions yet |

A user may hold several school roles (for example school-admin and teacher). Only the super admin has no school; any other user without a school cannot sign in.

## Permissions

Defined in `App\Enums\Permission`, created by `php artisan teos:sync-permissions` (run after every deploy that changes them). The super admin has an explicit list like every other role: there is no "allow everything" rule.

| Permission | super-admin | school-admin | teacher | deputy-principal | Checked in |
|---|---|---|---|---|---|
| `admin.console` | ✅ | | | | Route middleware on `/admin` |
| `calendar.manage` | ✅ | | | | `AcademicYearPolicy::manage` via `SaveAcademicYear` |
| `sba.deadlines.manage` | ✅ | | | | Route middleware; `ManageSbaDeadlines` checks it again. KNEC SBA deadlines published to every school (official KNEC dates only) |
| `curriculum.manage` | ✅ | | | | `LearningAreaPolicy::manage` via `ManageCurriculum` (national list; bulk load is the `teos:import-curriculum` command) |
| `classes.manage` | | ✅ own claimed school | | | `SchoolClassPolicy` via `SaveClass` / `DeleteClass` (all the school's classes); `TeachingAssignmentPolicy` via `SaveAssignments` / `RemoveAssignment` (assign the school's teachers) |
| `classes.manage-own` | | | ✅ own classes (teacher mode, workspace, unconfirmed) | | `SchoolClassPolicy` via `SaveClass` / `DeleteClass`; `TeachingAssignmentPolicy` (what they teach in their own classes) |
| `learners.manage` | | ✅ own claimed school | | | `LearnerPolicy` via `SaveLearner` / `DeleteLearner` (all the school's learners; a learner in any register can't be deleted) |
| `learners.manage-own` | | | ✅ own learners (teacher mode, workspace, unconfirmed) | | `LearnerPolicy` via `SaveLearner` / `DeleteLearner` |
| `scans.use` | | ✅ | ✅ | | `ScanPolicy::create` via `StartScan`; each scan is private to the teacher who took it (`ScanPolicy::view` / `update`, others answered 404). What a scan is for is checked too: a class list needs `LearnerPolicy::create` |
| `assessments.manage` | | ✅ own claimed school (all classes) | ✅ classes and learning areas they teach, or classes they own | | `AssessmentPolicy` via `ManageAssessments` / `SaveResults`; levels and positions: `SaveAssessmentSettings::allowed` (claimed school's admin, or any confirmed teacher in teacher mode) |
| `attendance.mark` | | ✅ own claimed school (every register) | ✅ the registers they keep: a learning area's register for the class and learning area they teach; the Class register of a class they are class teacher of (owner when it has none); in teacher mode every register of their own classes | | `AttendanceRegisterPolicy::mark($class, $area)` via `Register::resolve` and `SaveRegister`; another teacher's learning-area register is refused (403); another school's class answers 404 |
| `planner.own` | | ✅ own tasks | ✅ own tasks | | `TaskPolicy` via `ManageTasks`; tasks are private to their teacher (others answered 404) |
| `school-day.manage` | | ✅ own claimed school | ✅ teacher-mode school or workspace (not unconfirmed) | | `SaveSchoolDay::allowed` (lesson times shared by the school); others see them read-only |
| `timetable.own` | | | ✅ own timetable | | `TimetableSlotPolicy::create` via `SaveTimetableDay`; a lesson can only hold one of the teacher's own teaching assignments |
| `schools.view-any` | ✅ | | | | `SchoolPolicy::viewAny` |
| `schools.change-status` | ✅ | | | | `SchoolPolicy::changeStatus` via `ChangeSchoolStatus` |
| `schools.change-plan` | ✅ | | | | `SchoolPolicy::changePlan` via `ChangeSchoolPlan` |
| `schools.approve-claims` | ✅ | | | | `SchoolClaimPolicy::approve` / `reject` via `ApproveSchoolClaim` / `RejectSchoolClaim` |
| `schools.merge` | ✅ | | | | `SchoolPolicy::merge` via `MergeSchools` |
| `schools.request-claim` | | | ✅ own teacher-mode school | | `SchoolClaimPolicy::create` / `cancel` via `RequestSchoolClaim` / `CancelSchoolClaim` |
| `school.members.approve` | | ✅ own school | | | `SchoolJoinRequestPolicy::decide` via `ApproveJoinRequest` / `DeclineJoinRequest` |
| `support.impersonate` | ✅ | | | | `UserPolicy::impersonate` via `StartSupportSession` |
| `users.view` | ✅ all | ✅ own school | | | `UserPolicy::view` |
| `users.activate` | ✅ | ✅ own school, teachers and deputies | | | `UserPolicy::setActive` via `SetUserActive` |
| `users.change-role` | ✅ school roles | ✅ own school, teacher and deputy roles | | | `UserPolicy::assignRole` / `removeRole` via `AssignRole` / `RemoveRole` |

Rules in `UserPolicy` on top of the permission:

- A user from another school is answered with **404**, so its existence is not revealed.
- Nobody activates, deactivates or changes roles for themselves.
- Nobody manages a super admin.
- A school admin cannot manage another school admin.

Rules in `SchoolClaimPolicy`: a claim is visible only to the teacher who made it and the super admin; another teacher's claim (even at the same school) answers **404**.

## Checks on every web request

Added to the `web` middleware group, so every route gets them automatically:

1. `AuthenticateSession`: signs out other devices after a password change.
2. `SupportModeGuard`: in support mode, ends it after 60 minutes, turns sign-out into "exit support", and blocks password change, accepting terms and claims.
3. `EnsureUserIsActive`: signs out a deactivated user, a user whose school is suspended, or a user who breaks the school rule (no school but not super admin).
4. `RequirePasswordChange`: while a password change is required, only `password.change`, `password.change.update`, `logout` and the terms/privacy pages are reachable.
5. `RequireLegalAcceptance`: until the current terms and privacy notice are accepted (everyone except the super admin), only `legal.accept`, `legal.accept.store`, `logout` and the terms/privacy pages are reachable.
6. `SetCurrentSchool`: school-owned data follows the signed-in user's school. Own records only in teacher-mode schools, personal workspaces and for unconfirmed members; the whole school for school admins and confirmed members of claimed schools.

## Routes

| Method | URI | Route name | Who can access | Middleware | Policy / notes |
|---|---|---|---|---|---|
| GET | `/` | `home` | Public | `web` | Guests: the TEOS website (landing page). Signed in: the Today screen for teachers (numbers, lesson now and next, what is waiting, this week's attendance), plus notices; the super admin is sent to `/admin` |
| GET | `/about` | `about` | Public | `web` | Why TEOS exists, the mission and principles |
| GET | `/admin` | `admin.home` | Permission: `admin.console` | `web`, `auth`, `permission:admin.console` | Console home; the super admin's `/` redirects here |
| GET | `/admin/messages` | `admin.messages.index` | Permission: `admin.console` | `web`, `auth`, `permission:admin.console` | Contact page messages, newest first, 25 per page (`?unread=1`: unread only) |
| GET | `/admin/messages/{message}` | `admin.messages.show` | Permission: `admin.console` | `web`, `auth`, `permission:admin.console` | One message; opening it marks it read |
| GET | `/admin/scan-accuracy` | `admin.scan-accuracy` | Permission: `admin.console` | `web`, `auth`, `permission:admin.console` | Accuracy log: values read and corrected per kind of scan and reader (90 days) |
| GET | `/admin/sba-deadlines` | `admin.sba-deadlines.index` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | KNEC SBA deadlines, latest first, 25 per page |
| POST | `/admin/sba-deadlines` | `admin.sba-deadlines.store` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Add a deadline (`ManageSbaDeadlines`) |
| GET | `/admin/sba-deadlines/create` | `admin.sba-deadlines.create` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Add-a-deadline form: title, grade or all, learning area or all, due date, SBA scores needed, notes |
| PUT | `/admin/sba-deadlines/{deadline}` | `admin.sba-deadlines.update` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Change a deadline |
| DELETE | `/admin/sba-deadlines/{deadline}` | `admin.sba-deadlines.destroy` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Delete a deadline |
| GET | `/admin/sba-deadlines/{deadline}/edit` | `admin.sba-deadlines.edit` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Change form |
| GET | `/admin/calendar` | `admin.calendar.index` | Permission: `calendar.manage` | `web`, `auth`, `permission:calendar.manage` | National calendar: years and terms |
| POST | `/admin/calendar` | `admin.calendar.store` | Permission: `calendar.manage` | `web`, `auth`, `permission:calendar.manage` | Add a year with its three terms |
| GET | `/admin/calendar/create` | `admin.calendar.create` | Permission: `calendar.manage` | `web`, `auth`, `permission:calendar.manage` | Add-a-year form |
| PUT | `/admin/calendar/{year}` | `admin.calendar.update` | Permission: `calendar.manage` | `web`, `auth`, `permission:calendar.manage` | Save a year's terms |
| GET | `/admin/calendar/{year}/edit` | `admin.calendar.edit` | Permission: `calendar.manage` | `web`, `auth`, `permission:calendar.manage` | Edit a year's terms |
| GET | `/admin/curriculum` | `admin.curriculum.index` | Permission: `curriculum.manage` | `web`, `auth`, `permission:curriculum.manage` | Learning areas of one grade |
| POST | `/admin/curriculum` | `admin.curriculum.store` | Permission: `curriculum.manage` | `web`, `auth`, `permission:curriculum.manage` | Add a learning area |
| GET | `/admin/curriculum/{area}` | `admin.curriculum.show` | Permission: `curriculum.manage` | `web`, `auth`, `permission:curriculum.manage` | A learning area's strands and sub-strands; `?edit=` opens the correction form |
| POST | `/admin/curriculum/{area}/items` | `admin.curriculum.items.store` | Permission: `curriculum.manage` | `web`, `auth`, `permission:curriculum.manage` | Add a strand, or a sub-strand (with `strand_id`) |
| PUT | `/admin/curriculum/{area}/items` | `admin.curriculum.items.update` | Permission: `curriculum.manage` | `web`, `auth`, `permission:curriculum.manage` | Rename or renumber the learning area, a strand or a sub-strand (`item` = `area`, `strand-ID`, `sub-ID`) |
| GET | `/admin/claims` | `admin.claims.index` | Permission: `schools.approve-claims` | `web`, `auth`, `permission:schools.approve-claims` | Claims list: pending oldest first; filter by status |
| GET | `/admin/claims/{claim}` | `admin.claims.show` | Permission: `schools.approve-claims` | `web`, `auth`, `permission:schools.approve-claims` | Claim detail with tap-to-call phone |
| POST | `/admin/claims/{claim}/approve` | `admin.claims.approve` | Permission: `schools.approve-claims` | `web`, `auth`, `permission:schools.approve-claims` | Claimant becomes school admin, school becomes claimed, other pending claims turned down |
| POST | `/admin/claims/{claim}/reject` | `admin.claims.reject` | Permission: `schools.approve-claims` | `web`, `auth`, `permission:schools.approve-claims` | Turn down with a reason the teacher sees |
| GET | `/admin/schools` | `admin.schools.index` | Permission: `schools.view-any` | `web`, `auth`, `permission:schools.view-any` | Schools list: search, county and status filters, 25 per page |
| GET | `/admin/schools/{school}` | `admin.schools.show` | Permission: `schools.view-any` | `web`, `auth`, `permission:schools.view-any` | School detail: facts, setup, teachers, claims, status and plan |
| GET | `/admin/schools/{school}/merge/{into}` | `admin.schools.merge` | Permission: `schools.merge` | `web`, `auth`, `permission:schools.merge` | Merge preview: what moves, warnings, blockers |
| POST | `/admin/schools/{school}/merge/{into}` | `admin.schools.merge.store` | Permission: `schools.merge` | `web`, `auth`, `permission:schools.merge` | Merge with a reason; the duplicate is soft-deleted and marked merged |
| GET | `/admin/users/{user}/support` | `admin.support.confirm` | Permission: `support.impersonate` | `web`, `auth`, `permission:support.impersonate` | Support mode confirm screen (reason required) |
| POST | `/admin/users/{user}/support` | `admin.support.start` | Permission: `support.impersonate` | `web`, `auth`, `permission:support.impersonate` | Sign in as an active teacher/school admin; logged in `support_sessions` and the audit log |
| POST | `/admin/schools/{school}/plan` | `admin.schools.plan` | Permission: `schools.change-plan` | `web`, `auth`, `permission:schools.change-plan` | Change plan (none/school) via `ChangeSchoolPlan` |
| GET | `/admin/schools/{school}/suspend` | `admin.schools.suspend.confirm` | Permission: `schools.change-status` | `web`, `auth`, `permission:schools.change-status` | Confirm screen; shows how many teachers will be signed out |
| POST | `/admin/schools/{school}/suspend` | `admin.schools.suspend` | Permission: `schools.change-status` | `web`, `auth`, `permission:schools.change-status` | Suspend with a required reason (audit log) |
| POST | `/admin/schools/{school}/unsuspend` | `admin.schools.unsuspend` | Permission: `schools.change-status` | `web`, `auth`, `permission:schools.change-status` | Back to claimed (has a school admin) or teacher mode |
| GET | `/assessments` | `assessments.index` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The user's assessments (what they teach; a claimed school's admin: all), 25 per page, filter by class and learning area |
| POST | `/assessments` | `assessments.store` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Create (`ManageAssessments`; `AssessmentPolicy::create` for the class and learning area) |
| GET | `/assessments/create` | `assessments.create` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Pick class and learning area, then name, type, date, marks out of X or rubric sub-strands |
| GET | `/assessments/settings` | `assessments.settings` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The school's marks-to-level mapping and positions (SAMPLE until set); a form only for `SaveAssessmentSettings::allowed` |
| PUT | `/assessments/settings` | `assessments.settings.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Save the mapping and positions (403 for others) |
| GET | `/assessments/{assessment}` | `assessments.show` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Enter results: marks grid, or rubric levels one sub-strand at a time; another school's answers 404 |
| PUT | `/assessments/{assessment}` | `assessments.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Change name, type, date, out of (not below a mark entered), sub-strands (ones with levels stay) |
| DELETE | `/assessments/{assessment}` | `assessments.destroy` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Delete, with its results |
| GET | `/assessments/{assessment}/fill` | `assessments.fill` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Fill marks from paper: mark sheet photo, script cover photos, or a mark list file |
| GET | `/assessments/{assessment}/edit` | `assessments.edit` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Change form |
| PUT | `/assessments/{assessment}/levels` | `assessments.levels.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Save one sub-strand's levels (`SaveResults::levels`) |
| PUT | `/assessments/{assessment}/marks` | `assessments.marks.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Save marks (`SaveResults::marks`): none above the maximum; absent learners |
| POST | `/assessments/{assessment}/upload` | `assessments.upload` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage`, `throttle:learner-upload` | A mark list (.xlsx/.csv read by TEOS; .pdf read by AI, Anthropic only; 5 MB) into the review (`UploadMarkList`) |
| GET | `/assessments/{assessment}/results` | `assessments.results` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Worked-out results: %, levels, class average and range, level counts, positions if the school shows them |
| GET | `/contact` | `contact` | Public | `web` | Contact form (name, phone, email and school optional, message) and the phone / WhatsApp block (PLACEHOLDER numbers until set) |
| POST | `/contact` | `contact.store` | Public | `web`, `throttle:contact` | `SaveContactMessage`: validated, 5 per hour per network, a filled honeypot field is dropped quietly; saved for the super admin and emailed to `TEOS_CONTACT_EMAIL` when set |
| GET | `/contact/thanks` | `contact.thanks` | Public | `web` | Thank-you page after sending |
| GET | `/demo` | `demo` | Public | `web` | Guest demo: Today with fixed sample data (`GuestDemo`), never the database; read-only (no forms post); cached an hour |
| GET | `/demo/attendance` | `demo.attendance` | Public | `web` | Guest demo register (sample data, read-only; Save asks the visitor to sign up) |
| GET | `/demo/progress` | `demo.progress` | Public | `web` | Guest demo learner progress (sample data, read-only) |
| GET | `/demo/rubric` | `demo.rubric` | Public | `web` | Guest demo rubric grid (sample data, read-only) |
| GET | `/sba` | `sba.index` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | SBA tracker: per class and learning area taught this year, the KNEC deadline that applies, SBA assessments given and learners missing a score; soonest deadline first |
| GET | `/progress` | `progress.index` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Who needs help in a class + learning area the user records results for: learners below a chosen level in each strand, and falling results |
| GET | `/progress/learners/{learner}` | `progress.learner` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | A learner's year: attendance, strand levels and marks per learning area (`AssessmentPolicy::viewProgress`: the learner's owner, a claimed school's admin, or who owns, is class teacher of, or teaches their class; another school's answers 404) |
| GET | `/progress/learners/{learner}/print` | `progress.print` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The same record on A4 (print or save as PDF); same checks |
| GET | `/sba/{class}/{learningArea}` | `sba.show` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | One class and learning area: who is missing which SBA score; another school's answers 404, a class or area they don't teach 403 |
| GET | `/sba/{class}/{learningArea}/keying-sheet` | `sba.keying-sheet` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Keying sheet for the KNEC portal (print, PLACEHOLDER layout): learners by admission number, each SBA assessment's mark and level; same checks as `sba.show` |
| GET | `/sba/{class}/{learningArea}/export` | `sba.export` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The keying sheet as CSV; same checks as `sba.show` |
| PUT | `/sba/{class}/{learningArea}/uploaded` | `sba.uploaded` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Mark as uploaded to KNEC with the date (`MarkKnecUpload`: only who records results for it; not a future date) |
| DELETE | `/sba/{class}/{learningArea}/uploaded` | `sba.uploaded.destroy` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Take the "uploaded" mark back (`MarkKnecUpload`) |
| GET | `/assignments` | `assignments.index` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | "What I teach": managers see every class they manage; confirmed teachers only the classes they teach |
| POST | `/assignments` | `assignments.store` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Set the learning areas one teacher teaches in one class (`TeachingAssignmentPolicy::create` via `SaveAssignments`) |
| GET | `/assignments/create` | `assignments.create` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Pick class (and teacher in a claimed school), then tick learning areas of that grade |
| DELETE | `/assignments/{assignment}` | `assignments.destroy` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Remove one assignment; another school's answers 404 |
| GET | `/curriculum` | `curriculum.index` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | The school's own curriculum by grade, shared by its teachers (`LearningAreaPolicy::viewAny`) |
| POST | `/curriculum` | `curriculum.store` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Quick-add a learning area (grade + name); an existing name is reused, not duplicated |
| GET | `/curriculum/template` | `curriculum.template` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Download the empty Excel template |
| GET | `/curriculum/upload` | `curriculum.upload` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Upload form, or the preview of an upload waiting for confirmation |
| POST | `/curriculum/upload` | `curriculum.upload.store` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage`, `throttle:curriculum-upload` | Check an .xlsx/.csv (max 2 MB, 10 a minute per user); nothing is saved |
| DELETE | `/curriculum/upload` | `curriculum.upload.cancel` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Clear the waiting upload |
| POST | `/curriculum/upload/confirm` | `curriculum.upload.confirm` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Save the good rows of the waiting upload (`UploadCurriculum::save`) |
| GET | `/curriculum/{learningArea}` | `curriculum.show` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Strands and sub-strands; `?edit=` opens the form if `LearningAreaPolicy::change` allows; another school's answers 404 |
| POST | `/curriculum/{learningArea}/items` | `curriculum.items.store` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Add a strand, or a sub-strand (with `strand_id`); anyone at the school |
| PUT | `/curriculum/{learningArea}/items` | `curriculum.items.update` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Rename/renumber (`item` = `area`, `strand-ID`, `sub-ID`); only who added it or a school admin (`LearningAreaPolicy::change`) |
| DELETE | `/curriculum/{learningArea}/items` | `curriculum.items.destroy` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Delete; same rule as edit; refused while the learning area is used in teaching assignments |
| GET | `/attendance` | `attendance.index` | Permission: `attendance.mark` | `web`, `auth`, `permission:attendance.mark` | The registers the user keeps (Class register, then one per class and learning area), with today's state; a school admin also sees every class's Class register |
| GET | `/attendance/{class}` | `attendance.show` | Permission: `attendance.mark` | `web`, `auth`, `permission:attendance.mark` | One register (`?area=` a learning area id, missing = the Class register): mark today (or `?date=` a past day never marked) by listing only who is absent, then the four-week grid (`?block=`); `AttendanceRegisterPolicy::mark` |
| PUT | `/attendance/{class}` | `attendance.update` | Permission: `attendance.mark` | `web`, `auth`, `permission:attendance.mark` | Save a day (`SaveRegister::handle`: listed learners absent/late/excused, everyone else present) or one cell of a marked day (`learner` + `status`: `SaveRegister::correct`); school days of the current term only, not in the future; changes recorded with who and when |
| GET | `/attendance/{class}/export` | `attendance.export` | Permission: `attendance.mark` | `web`, `auth`, `permission:attendance.mark` | The register's four-week block as CSV (`?area=`, `?block=`) |
| GET | `/attendance/{class}/print` | `attendance.print` | Permission: `attendance.mark` | `web`, `auth`, `permission:attendance.mark` | The register like the paper book on A4 landscape, to print or save as PDF (`?area=`, `?block=`) |
| GET | `/attendance/{class}/summary` | `attendance.summary` | Permission: `attendance.mark` | `web`, `auth`, `permission:attendance.mark` | One register's totals for this week, month or term (`?area=`): per day, per learner, absence streaks |
| GET | `/classes` | `classes.index` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Class list (own classes in teacher mode; the whole school's in a claimed school) |
| POST | `/classes` | `classes.store` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Add a class (policy decides own vs school class) |
| GET | `/classes/create` | `classes.create` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Add-class form |
| DELETE | `/classes/{class}` | `classes.destroy` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Delete; another school's class answers 404 |
| PUT | `/classes/{class}` | `classes.update` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Save changes |
| GET | `/classes/{class}/edit` | `classes.edit` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Edit form |
| GET | `/learners` | `learners.index` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Learner list, 25 per page, filter by class, search by name or admission number |
| POST | `/learners` | `learners.store` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Add a learner (policy decides own vs school learner) |
| GET | `/learners/create` | `learners.create` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Add-learner form |
| GET | `/learners/import` | `learners.import` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Add many: paste or upload (`LearnerPolicy::create`); a list waiting for review opens that instead |
| DELETE | `/learners/import` | `learners.import.cancel` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Clear the list waiting for review |
| GET | `/learners/import/columns` | `learners.import.columns` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | "Which column is which?" when a spreadsheet's columns weren't recognised |
| POST | `/learners/import/columns` | `learners.import.columns.store` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Use the chosen columns; nothing saved |
| POST | `/learners/import/confirm` | `learners.import.confirm` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Save the ticked rows into the chosen class (`ImportLearners::save`); admission numbers already on the list are skipped, never overwritten |
| POST | `/learners/import/paste` | `learners.import.paste` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Read a typed/pasted list (max 300 lines) into the review; nothing saved |
| GET | `/learners/import/review` | `learners.import.review` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | The review grid: fix, untick, save |
| POST | `/learners/import/swap-names` | `learners.import.swap-names` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Read full names as surname-first (or back) |
| GET | `/learners/import/template` | `learners.import.template` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Download the empty Excel template |
| POST | `/learners/import/upload` | `learners.import.upload` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage`, `throttle:learner-upload` | Read an .xlsx/.csv (max 2 MB, 300 learners, 10 a minute per user); nothing saved |
| GET | `/learners/move` | `learners.move` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Pick a class and tick learners to move |
| POST | `/learners/move` | `learners.move.store` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Move them into another of the user's classes (`LearnerPolicy::update` for each) |
| GET | `/learners/promote` | `learners.promote` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Pick a class to promote to next year |
| POST | `/learners/promote/{class}` | `learners.promote.store` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Ticked learners go to next year's class one grade up (existing or new, same stream); Grade 9 learners are marked as left; another school's class answers 404 |
| DELETE | `/learners/{learner}` | `learners.destroy` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Delete a learner added by mistake; another school's learner answers 404 |
| PUT | `/learners/{learner}` | `learners.update` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Save changes (including status and this year's class) |
| GET | `/learners/{learner}/edit` | `learners.edit` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Edit form |
| GET | `/legal/accept` | `legal.accept` | Signed in | `web`, `auth` | "We've updated our terms"; shown until the current versions are accepted (not for the super admin) |
| POST | `/legal/accept` | `legal.accept.store` | Signed in | `web`, `auth` | Records acceptance of the current terms and privacy notice |
| GET | `/login` | `login` | Guest | `web`, `guest` | Login form |
| POST | `/login` | `login.store` | Guest | `web`, `guest` | Rate-limited in `AttemptLogin`: 5 failed tries/min per account+IP, 20 per IP |
| POST | `/logout` | `logout` | Signed in | `web`, `auth` | Allowed even while a password change is required |
| GET | `/more` | `more` | Signed in | `web`, `auth` | Links that don't fit the bottom bar; each shown only when the user can open it |
| GET | `/password/forgot` | `password.forgot` | Guest | `web`, `guest` | Forgot password: phone number |
| POST | `/password/forgot` | `password.forgot.store` | Guest | `web`, `guest`, `throttle:signup` | Same answer for every number; code sent only to a usable account (not super admins, deactivated users or suspended schools); 10 per IP per hour; shared SMS limits |
| GET | `/password/forgot/new` | `password.forgot.new` | Guest | `web`, `guest` | New password form; needs a verified code in this session |
| POST | `/password/forgot/new` | `password.forgot.update` | Guest | `web`, `guest`, `throttle:signup` | Saves the new password, signs out other devices, signs the teacher in |
| GET | `/password/forgot/verify` | `password.forgot.verify` | Guest | `web`, `guest` | Code form; needs a reset in this session |
| POST | `/password/forgot/verify` | `password.forgot.verify.check` | Guest | `web`, `guest`, `throttle:signup` | Checks the code; 5 wrong tries cancel it |
| POST | `/password/forgot/verify/resend` | `password.forgot.verify.resend` | Guest | `web`, `guest`, `throttle:signup` | New code after 60 seconds |
| GET | `/password/change` | `password.change` | Signed in | `web`, `auth` | Change password form |
| PUT | `/password/change` | `password.change.update` | Signed in | `web`, `auth` | Needs the current password |
| GET | `/planner` | `planner.index` | Permission: `planner.own` | `web`, `auth`, `permission:planner.own` | Quick add, open tasks by due date (25 per page), tasks done this week |
| POST | `/planner/tasks` | `planner.tasks.store` | Permission: `planner.own` | `web`, `auth`, `permission:planner.own` | Add a task (only a title needed; due today by default) |
| DELETE | `/planner/tasks/{task}` | `planner.tasks.destroy` | Permission: `planner.own` | `web`, `auth`, `permission:planner.own` | Delete; another teacher's task answers 404 |
| PUT | `/planner/tasks/{task}` | `planner.tasks.update` | Permission: `planner.own` | `web`, `auth`, `permission:planner.own` | Change a task; the class must be one the teacher works with |
| GET | `/planner/tasks/{task}/edit` | `planner.tasks.edit` | Permission: `planner.own` | `web`, `auth`, `permission:planner.own` | Change-task form |
| POST | `/planner/tasks/{task}/toggle` | `planner.tasks.toggle` | Permission: `planner.own` | `web`, `auth`, `permission:planner.own` | Done / not done; a repeating task makes (or takes back) its next one |
| GET | `/planner/week` | `planner.week` | Permission: `planner.own` | `web`, `auth`, `permission:planner.own` | A week (`?week=` any date in it): each day's lessons beside its tasks |
| GET | `/privacy` | `legal.privacy` | Public | `web` | Privacy notice |
| GET | `/reminders` | `reminders.index` | Signed in | `web`, `auth` | The user's own in-app reminders, 25 per page |
| POST | `/reminders/read` | `reminders.read-all` | Signed in | `web`, `auth` | Mark all the user's reminders read |
| GET | `/reminders/settings` | `reminders.settings` | Signed in | `web`, `auth` | Which reminders, how early, quiet hours, summary email address |
| PUT | `/reminders/settings` | `reminders.settings.update` | Signed in | `web`, `auth` | Save them (`SaveReminderSettings`, the user's own only) |
| GET | `/reminders/{id}/open` | `reminders.open` | Signed in | `web`, `auth` | Mark one reminder read and go to its TEOS page; another user's reminder answers 404 |
| GET | `/scans` | `scans.index` | Permission: `scans.use` | `web`, `auth`, `permission:scans.use` | The teacher's own scans, 25 per page |
| POST | `/scans` | `scans.store` | Permission: `scans.use` | `web`, `auth`, `permission:scans.use`, `throttle:scan-upload` | Send 1–10 photos (JPEG/PNG/WebP, 5 MB each; 6 uploads a minute per user) to be read (`StartScan`); refused while AI isn't set up, over the monthly budget or over the teacher's pages this term |
| GET | `/scans/create` | `scans.create` | Permission: `scans.use` | `web`, `auth`, `permission:scans.use` | Take or pick photos (`?kind=class_list&class=`); says "isn't set up yet" without an AI key |
| GET | `/scans/{scan}` | `scans.show` | Permission: `scans.use` | `web`, `auth`, `permission:scans.use` | "Reading…", then the review grid; another teacher's scan answers 404 |
| DELETE | `/scans/{scan}` | `scans.destroy` | Permission: `scans.use` | `web`, `auth`, `permission:scans.use` | Cancel: photos and what was read are deleted |
| POST | `/scans/{scan}/confirm` | `scans.confirm` | Permission: `scans.use` | `web`, `auth`, `permission:scans.use` | Save the reviewed rows (`SaveScan`, through the same action as typing them) |
| POST | `/scans/{scan}/retry` | `scans.retry` | Permission: `scans.use` | `web`, `auth`, `permission:scans.use`, `throttle:scan-upload` | Read a failed scan again while its photos exist |
| GET | `/scans/{scan}/status` | `scans.status` | Permission: `scans.use` | `web`, `auth`, `permission:scans.use` | JSON `{status, in_progress}` polled by the "Reading…" page |
| GET | `/school/join` | `school.join` | Signed in | `web`, `auth` | A teacher in a personal workspace searches for their real school |
| POST | `/school/join` | `school.join.store` | Signed in | `web`, `auth` | Join it: teacher mode at once; claimed as an unconfirmed member. Their own records come along |
| GET | `/school/join-requests` | `school.join-requests` | Permission: `school.members.approve` | `web`, `auth`, `permission:school.members.approve` | The school admin's list of teachers asking to join (own school only) |
| POST | `/school/join-requests/{joinRequest}/approve` | `school.join-requests.approve` | Permission: `school.members.approve` | `web`, `auth`, `permission:school.members.approve` | Approve; another school's request answers 404 |
| POST | `/school/join-requests/{joinRequest}/decline` | `school.join-requests.decline` | Permission: `school.members.approve` | `web`, `auth`, `permission:school.members.approve` | Decline with a reason the teacher sees |
| GET | `/school-day` | `school-day.edit` | Permission: `school-day.manage` | `web`, `auth`, `permission:school-day.manage` | The school's lesson times; a form only for whoever `SaveSchoolDay::allowed` lets change them |
| PUT | `/school-day` | `school-day.update` | Permission: `school-day.manage` | `web`, `auth`, `permission:school-day.manage` | Save start time, lesson length, lessons, breaks and school days (`SaveSchoolDay`, 403 for others) |
| GET | `/school/claim` | `school.claim` | Permission: `schools.request-claim` | `web`, `auth`, `permission:schools.request-claim` | Ask to manage your own teacher-mode school; one pending request per teacher |
| POST | `/school/claim` | `school.claim.store` | Permission: `schools.request-claim` | `web`, `auth`, `permission:schools.request-claim` | Sends the request (position, optional note) |
| POST | `/school/claim/{claim}/cancel` | `school.claim.cancel` | Permission: `schools.request-claim` | `web`, `auth`, `permission:schools.request-claim` | Cancel your own pending request; someone else's claim answers 404 |
| GET | `/settings` | `settings` | Signed in | `web`, `auth` | Appearance on this device (theme, 3D touches). Choices are browser cookies (`teos_theme`, `teos_3d`); `?theme=` / `?effects=` set them without JavaScript. No database change |
| GET | `/signup` | `signup` | Guest | `web`, `guest` | Signup form (step 1) |
| POST | `/signup` | `signup.store` | Guest | `web`, `guest`, `throttle:signup` | Starts a pending signup and sends the code. Limits: 10 per IP per hour; SMS limits per phone and daily cap |
| GET | `/signup/verify` | `signup.verify` | Guest | `web`, `guest` | Code form; needs a pending signup in this session |
| POST | `/signup/verify` | `signup.verify.check` | Guest | `web`, `guest`, `throttle:signup` | Checks the code; 5 wrong tries cancel it |
| POST | `/signup/verify/resend` | `signup.verify.resend` | Guest | `web`, `guest`, `throttle:signup` | New code after 60 seconds, within the SMS limits |
| GET | `/signup/school` | `signup.school` | Guest | `web`, `guest` | Choose your school; needs a verified signup in this session |
| POST | `/signup/school/create` | `signup.school.store` | Guest | `web`, `guest`, `throttle:signup` | Adds a teacher-mode school and finishes signup; blocks same-name schools, asks about similar ones |
| POST | `/signup/school/own` | `signup.school.own` | Guest | `web`, `guest`, `throttle:signup` | "Start on my own for now": a personal workspace in the chosen county |
| POST | `/signup/school/join` | `signup.school.join` | Guest | `web`, `guest`, `throttle:signup` | Joins an existing (not suspended) school and finishes signup |
| GET | `/signup/school/{school}/join` | `signup.school.confirm` | Guest | `web`, `guest` | Confirm screen before joining (school, place, colleague count); needs a verified signup; 404 for suspended schools; claimed schools can't be joined yet |
| GET | `/signup/school/new` | `signup.school.create` | Guest | `web`, `guest` | Add-your-school form; needs a verified signup |
| GET | `/signup/school/search` | `signup.school.search` | Guest | `web`, `guest`, `throttle:signup-search` | Live search (county + name, max 20, no suspended schools); needs a verified signup; 60 per minute per IP |
| GET | `/sitemap.xml` | `sitemap` | Public | `web` | Sitemap of the public pages for search engines |
| POST | `/support/exit` | `support.exit` | Signed in | `web`, `auth` | Leave support mode (404 when not in support mode) |
| GET | `/terms` | `legal.terms` | Public | `web` | Terms of use |
| GET | `/timetable` | `timetable.today` | Permission: `timetable.own` | `web`, `auth`, `permission:timetable.own` | Today's lessons with times; the lesson on now and the next marked |
| PUT | `/timetable/days/{day}` | `timetable.days.update` | Permission: `timetable.own` | `web`, `auth`, `permission:timetable.own` | Set one day's lessons (`SaveTimetableDay`): only the teacher's own assignments; only school days |
| POST | `/timetable/days/{day}/copy` | `timetable.days.copy` | Permission: `timetable.own` | `web`, `auth`, `permission:timetable.own` | Copy a day over other school days |
| GET | `/timetable/edit` | `timetable.edit` | Permission: `timetable.own` | `web`, `auth`, `permission:timetable.own` | Set the timetable one day at a time (`?day=1`–`6`) |
| GET | `/timetable/week` | `timetable.week` | Permission: `timetable.own` | `web`, `auth`, `permission:timetable.own` | The week: lessons down, days across |
| GET | `/ui-kit` | `ui-kit.index` | Local only | `web`, `local.only` | Component showcase |
| POST | `/ui-kit/demo-save` | `ui-kit.demo-save` | Local only | `web`, `local.only` | Demo for the save-with-retry pattern |
| GET | `/ui-kit/errors/{code}` | `ui-kit.error-page` | Local only | `web`, `local.only` | Previews the 403, 404, 419, 429 and 500 pages; other codes return 404 |
| GET | `/up` | `health` | Public | `web` | Plain-text health check for hosting monitors |

## Package routes

Registered by packages, not by `routes/web.php`.

| Method | URI | Route name | Who can access | Registered by | Notes |
|---|---|---|---|---|---|
| POST | `/_boost/browser-logs` | `boost.browser-logs` | Local only | laravel/boost | Boost registers it only when `APP_ENV=local` or `APP_DEBUG=true`. Production must run with `APP_DEBUG=false` |

Removed: Laravel's `/storage/{path}` routes (`storage.local`, `storage.local.upload`). The `local` disk has `'serve' => false`, so private files (scans) are only ever served through TEOS routes with policies.
