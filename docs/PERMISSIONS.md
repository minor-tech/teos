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
| `sba.deadlines.manage` | ✅ | | | | Route middleware; `ManageScheduleEntries` / `SaveExtraction` check it again. KNEC's SBA schedule published to every school (official KNEC dates only) |
| `knec-documents.manage` | ✅ | | | | Route middleware; `SaveKnecDocument` / `StartExtraction` check it again. Upload KNEC documents and run "Extract SBA schedule" (AI on documents with no learner data, allowed in test mode) |
| `knec-documents.view` | | ✅ | ✅ | | Route middleware; `KnecLibrary::canSee` (documents for the grades they teach, or for every grade; another grade's answers 404) |
| `forms.use` | | ✅ | ✅ | | Route middleware; `FormAccess`: prepare = class teacher, class owner (no class teacher, or teacher mode) or a claimed school's admin; issue = a claimed school's admin (head of institution), or the class owner in teacher mode |
| `form-templates.manage` | ✅ | | | | Route middleware; `ManageFormTemplates` checks it again. Official templates: upload, detect fields with AI (no learner data), map, switch on |
| `records.use` | | ✅ | ✅ | | Route middleware; each record's policy (behaviour and parent log: the author, the class teacher and school admins only) |
| `lesson-notes.use` | | ✅ | ✅ | | Route middleware; notes are private to their teacher unless shared with colleagues in the same school |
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
| GET | `/admin/extractions/{extraction}` | `admin.extractions.show` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | An extraction: "Reading…" (polls), the review of every schedule row read (shared review grid), or what went wrong |
| DELETE | `/admin/extractions/{extraction}` | `admin.extractions.destroy` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | Discard what was read (`SaveExtraction::discard`) |
| POST | `/admin/extractions/{extraction}/confirm` | `admin.extractions.confirm` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | Save the ticked, checked rows as schedule entries linked to the circular with their page (`SaveExtraction::confirm`; one bad row saves nothing; rows already saved are skipped) |
| POST | `/admin/extractions/{extraction}/retry` | `admin.extractions.retry` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage`, `throttle:scan-upload` | Read again after a failure (`StartExtraction::retry`) |
| GET | `/admin/extractions/{extraction}/status` | `admin.extractions.status` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | JSON: whether the reading is still in progress (for the poll) |
| GET | `/admin/form-templates` | `admin.form-templates.index` | Permission: `form-templates.manage` | `web`, `auth`, `permission:form-templates.manage` | Each form with its template status and official file, templates uploaded, the upload form |
| POST | `/admin/form-templates` | `admin.form-templates.store` | Permission: `form-templates.manage` | `web`, `auth`, `permission:form-templates.manage` | Upload an official template: source, date, PDF, page images (`ManageFormTemplates::upload`) |
| GET | `/admin/form-templates/{template}` | `admin.form-templates.show` | Permission: `form-templates.manage` | `web`, `auth`, `permission:form-templates.manage` | Pages, "Detect fields", the mapping review |
| DELETE | `/admin/form-templates/{template}` | `admin.form-templates.destroy` | Permission: `form-templates.manage` | `web`, `auth`, `permission:form-templates.manage` | Delete a template and its files |
| POST | `/admin/form-templates/{template}/detect` | `admin.form-templates.detect` | Permission: `form-templates.manage` | `web`, `auth`, `permission:form-templates.manage`, `throttle:scan-upload` | Detect fields with AI (queued; no learner data) |
| PUT | `/admin/form-templates/{template}/mapping` | `admin.form-templates.map` | Permission: `form-templates.manage` | `web`, `auth`, `permission:form-templates.manage` | Save each field's mapping; optionally switch the template on (`ManageFormTemplates::map`) |
| GET | `/admin/form-templates/{template}/status` | `admin.form-templates.status` | Permission: `form-templates.manage` | `web`, `auth`, `permission:form-templates.manage` | JSON: whether detection is still running |
| GET | `/admin/knec-documents` | `admin.knec-documents.index` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | KNEC documents, newest first, 25 per page, with each circular's schedule entry count |
| POST | `/admin/knec-documents` | `admin.knec-documents.store` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | Add a document with its PDF (`SaveKnecDocument`) |
| GET | `/admin/knec-documents/create` | `admin.knec-documents.create` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | Add-a-document form: title, issuer, reference, date, type, grades, source link, PDF |
| GET | `/admin/knec-documents/{document}` | `admin.knec-documents.show` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | A document: details, "Extract SBA schedule" on a circular, its schedule entries, the PDF |
| PUT | `/admin/knec-documents/{document}` | `admin.knec-documents.update` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | Correct a document, optionally replacing the PDF (`SaveKnecDocument`) |
| DELETE | `/admin/knec-documents/{document}` | `admin.knec-documents.destroy` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | Delete a document and its PDF; its schedule entries stay without the link |
| GET | `/admin/knec-documents/{document}/edit` | `admin.knec-documents.edit` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | Change form |
| POST | `/admin/knec-documents/{document}/extract` | `admin.knec-documents.extract` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage`, `throttle:scan-upload` | Start "Extract SBA schedule" on a circular: the PDF (a provider that reads PDFs) or page photos (`StartExtraction`; the AI job runs in the queue) |
| GET | `/admin/knec-documents/{document}/file` | `admin.knec-documents.file` | Permission: `knec-documents.manage` | `web`, `auth`, `permission:knec-documents.manage` | The PDF from the private disk (inline, or `?download=1`) |
| GET | `/admin/sba-schedule` | `admin.sba-schedule.index` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | KNEC's SBA schedule entries, latest last-upload date first, 25 per page, "Closed" once past |
| POST | `/admin/sba-schedule` | `admin.sba-schedule.store` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Add an entry by hand (`ManageScheduleEntries`) |
| GET | `/admin/sba-schedule/create` | `admin.sba-schedule.create` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Add-an-entry form: document, section, page, grade or level, grades, tool, learning areas, variants, dates, notes |
| PUT | `/admin/sba-schedule/{entry}` | `admin.sba-schedule.update` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Correct an entry |
| DELETE | `/admin/sba-schedule/{entry}` | `admin.sba-schedule.destroy` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Delete an entry |
| GET | `/admin/sba-schedule/{entry}/edit` | `admin.sba-schedule.edit` | Permission: `sba.deadlines.manage` | `web`, `auth`, `permission:sba.deadlines.manage` | Change form |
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
| GET | `/assessments/{assessment}/evidence` | `assessments.evidence` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Evidence photos of an SBA assessment and the upload form; `AssessmentPolicy::update` (403), another school's 404 |
| POST | `/assessments/{assessment}/evidence` | `assessments.evidence.store` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage`, `throttle:scan-upload` | Add photos (`ManageEvidence::add`: JPEG/PNG/WebP, shrunk, private disk, up to 60 per assessment, optional learner of the class) |
| GET | `/assessments/{assessment}/fill` | `assessments.fill` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Fill marks from paper: mark sheet photo, script cover photos, or a mark list file |
| GET | `/assessments/{assessment}/edit` | `assessments.edit` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Change form |
| PUT | `/assessments/{assessment}/levels` | `assessments.levels.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Save one sub-strand's levels (`SaveResults::levels`) |
| PUT | `/assessments/{assessment}/criteria` | `assessments.criteria.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Save one criterion's levels for an assessment scored with a library rubric (`SaveResults::criterion`; `AssessmentPolicy::update`) |
| GET | `/performance` | `exams.index` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The performance tracker: exams for the classes and learning areas the user records results for, 25 per page |
| GET | `/performance/create` | `exams.create` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Start an exam: class and learning area, name, date, paper and marking scheme (optional) |
| POST | `/performance` | `exams.store` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage`, `throttle:scan-upload` | Start (`ManageExamAnalyses::start`); with a paper, AI reads the questions (queued `ReadExamPaper`, no learner data) |
| GET | `/performance/{exam}` | `exams.show` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Reading, the questions review, or the report (metrics by TEOS, charts with tables, below threshold, insights); another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| GET | `/performance/{exam}/status` | `exams.status` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | JSON while the paper is read or insights are written; another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| GET | `/performance/{exam}/questions` | `exams.questions` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Correct the questions; another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| PUT | `/performance/{exam}/questions` | `exams.questions.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Confirm the questions; makes or updates the exam's assessment (`ManageAssessments`), deletes the paper photos; another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| GET | `/performance/{exam}/marks` | `exams.marks` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Marks per question grid; another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| PUT | `/performance/{exam}/marks` | `exams.marks.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Save marks per question; totals go to the assessment (`SaveResults::marks`); another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| PUT | `/performance/{exam}/threshold` | `exams.threshold` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The "below" threshold (%); another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| POST | `/performance/{exam}/insights` | `exams.insights` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage`, `throttle:scan-upload` | AI insights from the metrics and learner codes only (queued `DraftExamInsights`; follows TEOS_AI_REAL_DATA_ALLOWED); another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| DELETE | `/performance/{exam}` | `exams.destroy` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Delete the analysis (the assessment with the totals stays); another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| GET | `/performance/{exam}/print` | `exams.print` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Printable report; another school's 404; not the user's class and learning area 403 (`ManageExamAnalyses::allowed`) |
| GET | `/cats` | `cats.index` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The user's CATs (assessments of type CAT), 25 per page, and the quick-create form |
| POST | `/cats` | `cats.store` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Create a CAT (`ManageAssessments`, marks; the name "CAT n" when blank) |
| GET | `/rubrics` | `rubrics.index` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The school's rubrics (starters added on first visit), 25 per page, and the AI draft form |
| GET | `/rubrics/create` | `rubrics.create` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The builder, blank or a copy of a school rubric (`?from=`) |
| POST | `/rubrics` | `rubrics.store` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Save a new rubric (`ManageRubrics::save`) |
| POST | `/rubrics/draft` | `rubrics.draft` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage`, `throttle:scan-upload` | Start an AI draft from a task description (queued `DraftRubric`, no learner data) |
| GET | `/rubrics/{rubric}` | `rubrics.edit` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The builder for one rubric (read-only unless `ManageRubrics::canChange`: its author, or the school admin; teacher mode: any teacher); another school's answers 404 |
| GET | `/rubrics/{rubric}/status` | `rubrics.status` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | JSON while AI drafts |
| PUT | `/rubrics/{rubric}` | `rubrics.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Save changes (403 unless `ManageRubrics::canChange`) |
| DELETE | `/rubrics/{rubric}` | `rubrics.destroy` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Delete (403 unless `canChange`; refused while an assessment uses it) |
| GET | `/rubrics/{rubric}/print` | `rubrics.print` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Printable rubric, blank, or filled for `?assessment=` (`AssessmentPolicy::update` on that assessment) |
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
| GET | `/progress` | `progress.index` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Who needs help in a class + learning area the user records results for: learners below a chosen level in each strand, and falling results |
| GET | `/progress/learners/{learner}` | `progress.learner` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | A learner's year: attendance, strand levels and marks per learning area (`AssessmentPolicy::viewProgress`: the learner's owner, a claimed school's admin, or who owns, is class teacher of, or teaches their class; another school's answers 404) |
| GET | `/progress/learners/{learner}/print` | `progress.print` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The same record on A4 (print or save as PDF); same checks |
| GET | `/assignments` | `assignments.index` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | "What I teach": managers see every class they manage; confirmed teachers only the classes they teach |
| POST | `/assignments` | `assignments.store` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Set the learning areas one teacher teaches in one class (`TeachingAssignmentPolicy::create` via `SaveAssignments`) |
| GET | `/assignments/create` | `assignments.create` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Pick class (and teacher in a claimed school), then tick learning areas of that grade |
| DELETE | `/assignments/{assignment}` | `assignments.destroy` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Remove one assignment; another school's answers 404 |
| GET | `/cocurricular` | `cocurricular.index` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | The school's activities with member and achievement counts |
| POST | `/cocurricular` | `cocurricular.store` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Add an activity (`ManageCocurricular::createActivity`) |
| DELETE | `/cocurricular/members/{member}` | `cocurricular.members.destroy` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Remove a member (the activity must be the school's) |
| GET | `/cocurricular/{activity}` | `cocurricular.show` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Members, achievements, add members from one of the user's classes |
| POST | `/cocurricular/{activity}/achievements` | `cocurricular.achievements` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Add an achievement (a member's or the team's) |
| POST | `/cocurricular/{activity}/members` | `cocurricular.members` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Add learners of one of the user's classes with a role |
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
| GET | `/behaviour` | `behaviour.index` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | A class's learners with their positive notes and concerns this year (only those the user may see: `RecordAccess`) |
| DELETE | `/behaviour/{entry}` | `behaviour.destroy` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Delete a note (`ManageBehaviour::delete`: its author or a school admin) |
| GET | `/behaviour/learners/{learner}` | `behaviour.learner` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | One learner's notes the user may see, and the add form; a learner not in their classes 403, another school's 404 |
| POST | `/behaviour/learners/{learner}` | `behaviour.store` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Add a note (`ManageBehaviour::add`: teachers of the learner's class) |
| GET | `/classes` | `classes.index` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Class list (own classes in teacher mode; the whole school's in a claimed school) |
| POST | `/classes` | `classes.store` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Add a class (policy decides own vs school class) |
| GET | `/classes/create` | `classes.create` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Add-class form |
| DELETE | `/classes/{class}` | `classes.destroy` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Delete; another school's class answers 404 |
| PUT | `/classes/{class}` | `classes.update` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Save changes |
| GET | `/classes/{class}/edit` | `classes.edit` | Permission: `classes.manage-own\|classes.manage` | `web`, `auth`, `permission:classes.manage-own\|classes.manage` | Edit form |
| GET | `/homework` | `homework.index` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Homework for a class the user records for, the set-homework form, completion rates |
| POST | `/homework` | `homework.store` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Set homework for a class and learning area the user teaches (`ManageHomework::create`) |
| GET | `/homework/{homework}` | `homework.show` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Tick who didn't submit; `AssessmentPolicy::teaches` (403), another school's 404 |
| DELETE | `/homework/{homework}` | `homework.destroy` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Delete homework (same check) |
| PUT | `/homework/{homework}/missed` | `homework.misses` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Save who didn't submit (`ManageHomework::recordMisses`) |
| GET | `/knec-documents` | `knec-documents.index` | Permission: `knec-documents.view` | `web`, `auth`, `permission:knec-documents.view` | KNEC documents for the grades the teacher teaches, newest first, 25 per page; "New" since the last visit (the visit is recorded) |
| GET | `/knec-documents/{document}` | `knec-documents.show` | Permission: `knec-documents.view` | `web`, `auth`, `permission:knec-documents.view` | A document in the browser's PDF viewer (at `?page=N`), download, and a circular's SBA schedule; another grade's answers 404 |
| GET | `/knec-documents/{document}/file` | `knec-documents.file` | Permission: `knec-documents.view` | `web`, `auth`, `permission:knec-documents.view` | The PDF from the private disk (inline, or `?download=1`); same check as `knec-documents.show` |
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
| GET | `/learners/details` | `learners.details` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Learner record fields from Excel/CSV: template link, upload, preview |
| POST | `/learners/details` | `learners.details.upload` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage`, `throttle:learner-upload` | Read the file into a preview (`ImportLearnerDetails::preview`; learners the user manages) |
| DELETE | `/learners/details` | `learners.details.cancel` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Drop the preview |
| POST | `/learners/details/confirm` | `learners.details.confirm` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | Save the rows without problems (`ImportLearnerDetails::save`) |
| GET | `/learners/details/template` | `learners.details.template` | Permission: `learners.manage-own\|learners.manage` | `web`, `auth`, `permission:learners.manage-own\|learners.manage` | The CSV template's column titles |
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
| GET | `/parent-log` | `parent-log.index` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Follow-ups coming up and recent contacts the user may see; a class's learners to pick from |
| DELETE | `/parent-log/{contact}` | `parent-log.destroy` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Delete a contact (its author or a school admin) |
| GET | `/parent-log/learners/{learner}` | `parent-log.learner` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | One learner's contacts the user may see, and the add form |
| POST | `/parent-log/learners/{learner}` | `parent-log.store` | Permission: `records.use` | `web`, `auth`, `permission:records.use` | Log a contact; a follow-up date adds a planner task (`ManageParentContacts::add`) |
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
| GET | `/evidence/{evidence}` | `evidence.show` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | One evidence photo from the private disk; `AssessmentPolicy::update` on its assessment (403), another school's 404 |
| DELETE | `/evidence/{evidence}` | `evidence.destroy` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Delete a photo and its file (`ManageEvidence::delete`) |
| GET | `/form-templates/{template}/pages/{page}` | `forms.template-page` | Signed in | `web`, `auth` | A blank official template's page image (print background); `FormsController::templatePage` allows `forms.use` or the super admin (403 otherwise) |
| GET | `/forms` | `forms.index` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | The forms for the teacher's grades, each "Official template" or "TEOS template", with counts; the head of institution |
| PUT | `/forms/head` | `forms.head` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Save the head of institution's name (`SaveSchoolDay::allowed`, 403 otherwise) |
| GET | `/forms/documents/{document}` | `forms.document` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | One learner's form: auto values, entries, ticks, AI drafts; `FormAccess::canPrepare` (403), another school's 404 |
| POST | `/forms/documents/{document}/approve` | `forms.document.approve` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | The class teacher approves a termly report once every comment is approved (`ApproveReport`; `FormAccess::canPrepare`, 403) |
| PUT | `/forms/documents/{document}` | `forms.document.update` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Save entries, ticks, texts and approvals of a draft (`PrepareForm::save`; an issued form is locked) |
| POST | `/forms/documents/{document}/correct` | `forms.document.correct` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Start a correction of an issued form, with the reason (`CorrectForm`; issuers only) |
| POST | `/forms/documents/{document}/issue` | `forms.document.issue` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Issue: number, date, lock (`IssueForm`; `FormAccess::canIssue`, 403 otherwise) |
| GET | `/forms/documents/{document}/print` | `forms.document.print` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | The form on A4 (official template when switched on, otherwise the TEOS template) |
| POST | `/forms/documents/{document}/draft` | `forms.document.draft` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use`, `throttle:scan-upload` | Ask AI to draft the form's texts (`DraftForms::one`; queued; first name and records only; refused in production test mode) |
| GET | `/forms/tlar` | `forms.tlar` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | The TLAR week for a class the teacher keeps it for (`FormAccess::canPrepare`), from the timetable |
| GET | `/forms/tlar/print` | `forms.tlar.print` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | The TLAR week on A4 |
| PUT | `/forms/tlar/classes/{class}` | `forms.tlar.save` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Save the class-secretary columns for the week (`SaveTlarWeek::save`; only when the school keeps them in TEOS) |
| PUT | `/forms/tlar/settings` | `forms.tlar.settings` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Keep the class-secretary columns in TEOS or on paper (`SaveTlarWeek::enable`: the school-day rule, 403 otherwise) |
| POST | `/forms/{form}/classes/{class}/draft` | `forms.draft-class` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use`, `throttle:scan-upload` | Ask AI to draft the texts of every draft in the class (`DraftForms::class`) |
| GET | `/forms/{form}` | `forms.show` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | A form's classes (those the teacher prepares for) and each learner's status |
| POST | `/forms/{form}/classes/{class}/learners/{learner}/prepare` | `forms.prepare-learner` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Start one learner's form (`PrepareForm::start`) |
| POST | `/forms/{form}/classes/{class}/prepare` | `forms.prepare-class` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Prepare the form for every learner of the class (`PrepareClassForms`) |
| GET | `/forms/{form}/classes/{class}/print` | `forms.print-class` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | The whole class's forms on A4, one file |
| GET | `/reports` | `reports.index` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Termly reports: the user's learning-area comments per class with progress, and the classes whose reports they prepare |
| GET | `/reports/classes/{class}/areas/{area}` | `reports.comments` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | One area's report comments for a class; starts missing report drafts; `ReportAreas::canComment` (teaches it there, or prepares the class), 403 |
| PUT | `/reports/classes/{class}/areas/{area}` | `reports.comments.update` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use` | Save and approve the area's comments (issued reports unchanged; `canComment`, 403) |
| POST | `/reports/classes/{class}/areas/{area}/draft` | `reports.comments.draft` | Permission: `forms.use` | `web`, `auth`, `permission:forms.use`, `throttle:scan-upload` | AI drafts the area's comments not approved (first names and levels only; `canComment`, 403) |
| GET | `/lesson-notes` | `lesson-notes.index` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use` | The teacher's notes, or notes colleagues in the school shared (`?scope=shared`), 25 per page; search by topic, filter by learning area and strand |
| GET | `/lesson-notes/create` | `lesson-notes.create` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use` | Generate notes: class and learning area taught, strand/sub-strand, topic, remembered preferences, optional material |
| POST | `/lesson-notes` | `lesson-notes.store` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use`, `throttle:scan-upload` | Start generating (`ManageLessonNotes::generate`, queued `GenerateLessonNotes`, no learner data; up to 4 files, PDFs only with a PDF-reading provider) |
| GET | `/lesson-notes/{note}` | `lesson-notes.show` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use` | One note: the owner edits (rich text, sanitised), shares, generates again, deletes; colleagues read a shared note; otherwise 404 (`LessonNote::visibleTo`) |
| GET | `/lesson-notes/{note}/status` | `lesson-notes.status` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use` | JSON while generating (`visibleTo`, 404) |
| PUT | `/lesson-notes/{note}` | `lesson-notes.update` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use` | Save an edit and sharing (owner only, 403) |
| DELETE | `/lesson-notes/{note}` | `lesson-notes.destroy` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use` | Delete the note and its material (owner only, 403) |
| POST | `/lesson-notes/{note}/again` | `lesson-notes.again` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use`, `throttle:scan-upload` | Generate again with other preferences, as a new note (owner only, 403) |
| GET | `/lesson-notes/{note}/print` | `lesson-notes.print` | Permission: `lesson-notes.use` | `web`, `auth`, `permission:lesson-notes.use` | Printable notes, A4 (`visibleTo`, 404) |
| GET | `/grades` | `grades.edit` | Permission: `school-day.manage` | `web`, `auth`, `permission:school-day.manage` | The grades the school uses (PP1 to Grade 9; a form only for whoever `SaveSchoolDay::allowed` lets change them) and the grades the teacher teaches |
| PUT | `/grades` | `grades.update` | Permission: `school-day.manage` | `web`, `auth`, `permission:school-day.manage` | Save the school's grades (`SaveGrades::school`, 403 for others; a grade with classes this year stays) |
| PUT | `/grades/mine` | `grades.mine.update` | Permission: `school-day.manage` | `web`, `auth`, `permission:school-day.manage` | Save the grades the signed-in teacher teaches (`SaveGrades::mine`, always their own) |
| GET | `/sba` | `sba.index` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | SBA tracker: a card per KNEC schedule entry of this year that applies to a class and learning area the teacher records results for (integrated entries: the class teacher or owner); status, countdown, learners scored; filters `?status=` and `?grade=`; the "match KNEC's learning areas" prompt; `?view=past`: earlier years' schedules (closed), by year, for the user's grades or `&grades=all` |
| GET | `/sba/links` | `sba.links` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | KNEC learning area names in this year's schedule not matched to the school's own, in the teacher's grades |
| PUT | `/sba/links` | `sba.links.update` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Link each name to one of the school's learning areas in that grade, or "we don't teach this" (`LinkLearningAreas`; kept for the whole school) |
| GET | `/sba/{entry}/{class}` | `sba.show` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | One card (`?area=`): what to do now, countdown, the linked SBA assessment, learners missing a score, KNEC portal. `SbaTracker::canWork` (403 otherwise); another school's class or area 404; an entry that doesn't apply 404 |
| GET | `/sba/{entry}/{class}/keying-sheet` | `sba.keying-sheet` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Keying sheet for the KNEC portal (print, PLACEHOLDER layout; levels 4–1 with EE/ME/AE/BE); same checks as `sba.show` |
| GET | `/sba/{entry}/{class}/export` | `sba.export` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | The keying sheet as CSV; same checks as `sba.show` |
| PUT | `/sba/{entry}/{class}/link` | `sba.link` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Link (or `unlink=1`) an SBA assessment of this class and learning area to the entry (`LinkSbaAssessment`) |
| PUT | `/sba/{entry}/{class}/uploaded` | `sba.uploaded` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Mark as uploaded to KNEC with the date (`MarkKnecUpload`: only who may work on the card; not a future date) |
| DELETE | `/sba/{entry}/{class}/uploaded` | `sba.uploaded.destroy` | Permission: `assessments.manage` | `web`, `auth`, `permission:assessments.manage` | Take the "uploaded" mark back (`MarkKnecUpload`) |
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
