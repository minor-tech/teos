# TEOS — Decisions

Decisions made along the way, newest at the bottom: Kelvoh's own, and (from Phase 1) the ones Claude Code makes on his behalf, marked "(Claude)" so he can review and overrule them. One line each, with the reason.

## Sprint 0.1 — Project setup (2026-09-25)

### Stack and tooling
- **Laravel 13, not 12.** The installed version was 13; it is the current release with the longest support. CLAUDE.md updated.
- **Laravel Boost installed (dev).** Its guidelines sit below the TEOS rules in CLAUDE.md; if they conflict, the TEOS rules win.
- **CLAUDE.md is a copy of AGENTS.md.** Boost writes its guidelines only to AGENTS.md, so after any Boost update, copy AGENTS.md over CLAUDE.md again.
- **Tailwind removed; laravel/pail, laravel/pao, concurrently and @laravel/multiplex kept.** The stack is Bootstrap 5.
- **Laravel's welcome page removed.** Not needed.
- **`/up` is a plain-text health check.** Laravel's built-in page loads fonts and scripts from CDNs.
- **Timezone Africa/Nairobi** (`APP_TIMEZONE`). All users are in Kenya.

### Brand and layout
- **No logo yet: "TEOS" text wordmark and a simple "T" favicon.**
- **Palette** (all in `resources/css/theme.css`): primary deep teal `#1E5F74`, accent marigold `#F4B942`, success `#2E7D4F`, warning `#B45309`, danger `#C0392B`, plus neutrals and dark-mode versions.
- **Muted text darkened from `#6B7885` to `#5F6B78`.** The original failed contrast (4.2:1) on grey card backgrounds.
- **Two places hard-code the primary colour and must be updated by hand if it changes:** `theme-color` in `resources/views/layouts/partials/head.blade.php`, and `public/favicon.svg` / `public/favicon.ico`. Browsers can't read CSS variables there.
- **System font, nothing downloaded.** Fastest on slow connections.
- **Dark mode follows the phone's setting, no toggle.** Simpler; a toggle can come later.
- **Bottom nav with 4 slots on phones; from 768px the same slots move to the top bar.**
- **Designed at 360px first.**

### Behaviour
- **Forms use the safe-form pattern:** background save, typed input stays on screen with a retry button on connection or server failures. No drafts saved in the browser for now (learner data could be left on shared phones).
- **UI kit is local-only through the `local.only` middleware** (returns 404 elsewhere), with previews of the error pages.
- **English only for now; all user-facing text lives in `lang/`** so Kiswahili can be added without rework.
- **Domain, hosting and mail provider not decided.** `.env.example` has placeholders marked "ASK KELVOH".
- **Website first: no PWA or offline work before Phase 5.**

### Testing
- **brianium/paratest installed for parallel tests.** `composer test` runs normally for now because parallel is slower at this size (about 3s against 11–19s); `composer test:parallel` is available. Switch the default when the suite passes about 30s.
- **Strict Eloquent models outside production** (`Model::shouldBeStrict()`): lazy loading, silently dropped attributes and missing attributes throw errors.
- **Base test case uses `LazilyRefreshDatabase`** on in-memory SQLite.
- **Finished sprint branches are pushed and merged through a pull request.**

## Sprint 0.2 — Security and multi-school core (2026-09-25)

### Batch 1: schools and tenancy
- **School type: `public` / `private` for now.** More values only when Kelvoh gives them.
- **School plan: `none` (default) / `school`.** Teacher plans belong to teachers; more values come with billing (3.3, 4.5).
- **County must be one of Kenya's 47 counties**, from the First Schedule of the Constitution (list in `config/teos.php`). Sub-county is free text.
- **Schools have a nullable, unique `knec_code`** to help spot duplicates (0.3) and merge them (0.4).
- **Schools are soft-deleted**, so merges in 0.4 can hide a school instead of erasing it.
- **Status, type and plan are stored as text and checked by PHP enums**, not MySQL `ENUM`, so they work the same on MySQL and SQLite.
- **The school filter never switches itself off.** Super admin code must ask for all schools with `acrossSchools()`. With no current school, school-owned queries return nothing.
- **The users table is not school-filtered** (the signed-in user must load before the school is known); users are protected by policies instead.
- **Saving school-owned data for a different school than the current one throws an error** instead of being silently corrected.

### Batch 2: auth
- **Phone format:** accept 07…, 01…, 2547…, 2541…, +254…, ignoring spaces, dashes and brackets. Stored as +2547…/+2541…, shown as 07…/01…. Rejected: the 9-digit form without 0, and a 0 after 254. All logic in `App\Support\PhoneNumber`.
- **`users.phone` allows empty values in the database but is required by the app**, because SQLite (tests) can't add a required column to an existing table.
- **Email is optional for teachers and unique when given**; required for the super admin.
- **Passwords:** at least 8 characters, not the user's phone number in any format, not the current password. No "leaked password" check (it calls an external service).
- **Login rate limits:** 5 failed tries per minute per account+IP, 20 per IP; blocked users see how many seconds to wait.
- **"Keep me signed in" is ticked by default** (most teachers use their own phone). The normal session lasts 120 minutes of inactivity.
- **Deactivated users are told why only after entering the right password**; otherwise they get the generic message, so accounts can't be discovered.
- **Users of a suspended school can't sign in and are signed out on their next click.** Users without a school (the super admin) are never blocked by school status.
- **`/` needs sign-in;** guests go to `/login`.
- **Changing a password needs the current password** (also in the forced-change flow) and signs out every other device.
- **Forgot password is not in 0.2;** it needs SMS (0.3). Logged in `docs/IDEAS.md`.

### Batch 3: roles and permissions
- **spatie/laravel-permission v8, teams mode off.** Every user belongs to one school, so a role applies within that school.
- **Users may hold several school roles**; `super-admin` is exclusive (no school, no other role).
- **No "super admin can do everything" rule.** The super admin gets an explicit permission list; a new feature is closed until its permission is added.
- **Who manages whom:** the super admin manages any school user (not themselves, not other super admins) and can make someone school admin. A school admin manages only teachers and deputy principals in their own school and gives or removes only those two roles.
- **Roles and permissions come from `php artisan teos:sync-permissions`** (repeatable, never touches users), defined in `App\Enums\Role` and `App\Enums\Permission`. Run it after every deploy that changes them.
- **`teos:create-super-admin --force` adds another super admin** and never changes an existing one. It asks for name, phone, email (required) and password, and never prints the password.
- **Only the super admin has no school:** enforced by the role actions and at sign-in (a user without a school who isn't super admin, or a super admin with a school, can't sign in).
- **Another school's user answers 404, not 403.**
- **Laravel's `/storage/{path}` routes are off** (`'serve' => false` on the local disk). Boost's browser-logs route stays (local/debug only); production must use `APP_DEBUG=false`.

### Batch 4: route coverage and audit log
- **One `audit_logs` table holds both sign-in history and key actions** (who, what, which record, which school, when, IP, small details).
- **Recorded:** sign-in (including automatic "Keep me signed in" sign-ins, marked `remembered`), refused sign-in with the reason, sign-out, password change, role given/removed, activation/deactivation, school status and plan changes. Creating a super admin from the console is recorded with no actor and no IP.
- **A refused sign-in stores what was typed** in stored form (+254… or lowercase email) and the reason; never the password.
- **Tries blocked by the rate limit are not recorded** (the log can't be flooded).
- **Audit rows can't be edited or deleted by the app,** and are written immediately (not queued).
- **Retention not decided yet;** to decide in Sprint 3.0 (logged in `docs/IDEAS.md`).
- **The route coverage test reads `docs/PERMISSIONS.md`:** every route needs a row, every row a route (except "Local only"), and each route must have the middleware its row claims. Keep the tables' column order: Method | URI | Route name | Who can access | ….

### Batch 5: security tests
- **Friendly 429 page** ("Too many tries") for future rate limits on normal page loads. Login keeps its inline "wait N seconds" message so typed input stays on screen.
- **Our every-request checks run before Laravel resolves route records** (`prependToPriorityList` before `SubstituteBindings` in `bootstrap/app.php`). Without this, school pages would look up records before the current school is known and always answer 404.
- **A test checks every model in `app/Models`:** none may make `school_id`, `status`, `plan`, `is_active`, `must_change_password`, `roles` or `permissions` mass-assignable.
- **`tests/Feature/Security/README.md` maps each security rule to the test that proves it.**

## Sprint 0.3 — Teacher-first accounts (2026-09-25)

### Batch 1: signup and phone verification
- **SMS provider not chosen yet.** One `SmsSender` interface; the `log` driver writes SMS to the log (never for production). The real provider plugs in later.
- **SMS limits:** 3 codes per phone per hour, 5 per day; 10 signup attempts per IP per hour; 500 SMS per day across TEOS (`TEOS_SMS_DAILY_CAP`). A backstop of 30 requests per minute per IP on the signup form routes shows the 429 page.
- **Signup is a pending signup until the school is chosen** (Batch 2); it lives server-side for 60 minutes, its id only in the session. Expired ones are deleted daily (`teos:prune-pending-signups`).
- **Code:** 6 digits, valid 10 minutes, stored hashed, 5 wrong tries cancel it, a new code after 60 seconds.
- **A phone that already has an account is revealed only after its code is verified,** then the person is sent to sign in.
- **TSC number:** optional, digits only, up to 10, stored as text, not unique (until Kelvoh confirms the real format).
- **One password field with a Show button** (no retyping). Same rules as elsewhere.
- **No email at signup.**
- **Forgot password by SMS:** still in `docs/IDEAS.md`; ask again at the end of Sprint 0.3.
- **Terms and privacy:** a placeholder draft for Kelvoh's review in Batch 4.

### Batch 2: find or create your school
- **Privacy (applies from Sprint 0.5):** in a teacher-mode school each teacher's own records (classes, learners, marks) are private to that teacher; the school link only groups colleagues. In a claimed school a school admin approves who joins, and only approved members see shared school data (approval screens in 0.4). School-owned records will carry an owner as well as a school.
- **Search:** county first, then at least 2 letters of the name; up to 20 results; suspended schools hidden; only for a verified signup in the session; 60 searches per minute per IP. Works without JavaScript too.
- **Duplicates:** names are compared in the same county after simplifying (lowercase, no punctuation, ignoring `school, junior, secondary, primary, comprehensive, jss, js, mixed, day, boarding, the` — editable in `config/teos.php`). Same simplified name: blocked, with "join it instead". Close name (contains, or 1–2 letters different): "Did you mean…?", can still add after confirming. A KNEC code already in use: blocked.
- **New school fields:** name, county, sub-county (optional), type (public/private, required), KNEC code (optional, stored uppercase). New schools start in teacher mode with no plan; `created_by` records who added it.
- **Finishing signup:** creates the user with the `teacher` role, TSC number and phone-verified time, deletes the pending signup, signs the teacher in with "Keep me signed in", and lands on home with a welcome message.

### Batch 3: join flow and colleagues
- **A confirm screen before joining** a school (school, place, colleague count), so a mis-tap doesn't put a teacher in the wrong school. "Did you mean…?" suggestions lead to the same screen.
- **Colleague count** (active users in the school, not counting yourself) shows in search results, on the confirm screen and on the teacher's home. Only a number, never names. None on the super admin's home.
- **Claimed schools can't be joined yet** ("managed by a school admin, ask them to add you"); the request-and-approve flow comes in Sprint 0.4.
- **Changing school after signup** is not self-service; logged in `docs/IDEAS.md` for Sprint 0.4.

### Batch 4: terms and privacy
- **Placeholder drafts** in `resources/legal/en/` (`terms-v1-draft.md`, `privacy-v1-draft.md`), marked "DRAFT: not yet reviewed by a lawyer" on every page. Facts TEOS can't know are left as `[TO CONFIRM]` for Kelvoh (company name, address, contacts, providers, retention, ODPC registration).
- **One consent checkbox** at signup step 1 (before any SMS is sent), never ticked by default, linking to both documents and saying learner data is held on the school's behalf. Two acceptance rows are stored (one per document, with version, time and IP).
- **Versions** live in `config/teos.php` (`v1-draft`). Changing one makes every signed-in user except the super admin accept again before continuing; signing out and reading the documents stay possible. Everyone who accepts the draft will be asked again when the final text arrives (Sprint 3.0).
- **The super admin is never asked.**
- **Documents are Markdown per language**, rendered with Laravel's built-in Markdown (raw HTML escaped); public at `/terms` and `/privacy`.

### Batch 5: school claims
- **A teacher can ask to manage their own school** while it's in teacher mode. The form asks for their position (principal, deputy principal, other staff) and an optional note; the super admin checks the request (e.g. by phone) and approves or rejects it in Sprint 0.4. Nothing changes at the school until then.
- **One pending request per teacher;** several teachers may ask for the same school; a teacher can cancel their own pending request.
- **A claim is visible only to the teacher who made it and the super admin;** anyone else gets 404.
- **New permission `schools.request-claim`** for the teacher role. Run `php artisan teos:sync-permissions` after deploying.
- **No alert to the super admin yet;** the 0.4 console will show pending claims.
- **Policies use Spatie's `checkPermissionTo()`,** which answers "no" when a permission hasn't been created yet, instead of `hasPermissionTo()`, which crashes the page.
- **Forgot password by SMS becomes Sprint 0.3 Batch 6.**

### Batch 6: forgot password
- **Forgot password by SMS code:** phone → code → new password → signed in on home; every other device is signed out and a forced password change is cleared.
- **Same answer for every number** ("If this number has a TEOS account, we've sent a code") and the same screens; for a number without a usable account no SMS is sent and every code is "not right".
- **No SMS reset for super admins** (SIM-swap risk), deactivated users, suspended schools or accounts not set up. A super admin reset command is in `docs/IDEAS.md`.
- **Limits:** the same code rules as signup (10 minutes, 5 tries, 60 seconds between codes); SMS limits per phone and the daily cap are shared with signup; 10 resets per IP per hour; a reset must be finished within 30 minutes; expired resets deleted daily.
- **After a reset the teacher is signed in without "Keep me signed in"** (the reset may be done on a borrowed phone).
- **One shared code service (`App\Services\Sms\OneTimeCode`)** for signup and reset; shared messages in `lang/en/otp.php`.
- **Fix:** the audit log now marks a sign-in as "remembered" only when the "Keep me signed in" cookie did it (it used to mark signup sign-ins too).

## Sprint 0.4 — Super admin console (2026-09-25)

### Batch 1: console, schools list and detail, demo data
- **The console lives at `/admin`;** the super admin's `/` goes there. Console home shows pending claims, schools created in the last 7 days, and this week's new teachers and schools. Full platform numbers come in Batch 5.
- **First real navigation (super admin only):** Home and Schools, with text labels and small inline icons (no icon package). Claims and Support are added in later batches. Teachers keep placeholder slots.
- **New permission `admin.console`** for the console home. Run `teos:sync-permissions`.
- **Schools list:** newest first, search by name, filter by county and status, 25 per page, teacher and pending-claim counts in one query.
- **School detail:** facts, setup (school admin yes/no, teachers; classes and learners from 0.5), teachers with last sign-in (one query), claims (read-only until Batch 2), status and plan.
- **Status is only suspended/unsuspended by hand.** Suspending needs a reason (in the audit log) and signs the school's users out. Unsuspending goes back to claimed if the school has a school admin, otherwise teacher mode. "Claimed" is set only by approving a claim.
- **Pagination uses Bootstrap 5 styles** (Laravel's default is Tailwind).
- **`teos:demo-data` (local only):** 8 "[Demo] …" schools (one suspended, one near-duplicate pair), 27 teachers on phones +2547009xxxxx, 3 pending claims; one password for all demo teachers, asked for and never printed. `--remove` deletes only users who are in demo schools *and* in the demo phone range, so a real teacher with a similar number is safe.

### Batch 2: approving and turning down claims
- **Approving a claim** (one transaction): the claimant gets the school-admin role and keeps the teacher role; the school becomes claimed; other pending claims for the school are turned down automatically ("Another claim for this school was approved"). Only for a pending claim on a teacher-mode school. This is the only way a school becomes claimed.
- **Turning down needs a reason,** which the teacher sees. They can ask again.
- **The teacher sees the outcome on home for 7 days** (in-app only; no SMS until reminders/SMS are set up).
- **Claims in the console:** a Claims nav item with a waiting count; pending claims oldest first; a claim screen with a tap-to-call link so the super admin can check by phone.
- **New permission `schools.approve-claims`** for the super admin. Run `teos:sync-permissions`.
- **Roadmap change:** join requests for claimed schools (teacher asks, school admin approves) inserted as Sprint 0.4 Batch 3; merge, support mode and platform numbers move to Batches 4–6.

### Batch 3: join requests for claimed schools
- **Signing up to a claimed school creates the account "waiting for approval"** and a pending join request. The teacher can sign in but only reaches the waiting screen, the terms pages and sign-out; the current school is never set for them, so they see no school data.
- **Only the school admins of that school approve or decline.** Declining needs a reason the teacher sees; the teacher can then choose another school (a teacher-mode school joins at once; a claimed one sends a new request). The super admin sees pending requests read-only on the console.
- **The school admin sees a home card** ("N teachers are asking to join") linking to `/school/join-requests`, with tap-to-call.
- **Approved teachers go straight in** and see "You've been approved" on home for 7 days. No SMS yet.
- **Waiting teachers aren't counted** as colleagues or teachers anywhere.
- **`users.awaiting_approval` defaults to false** (no backfill needed); the User model has the same default so a user created in the same request has it.
- **New permission `school.members.approve`** for school admins. Run `teos:sync-permissions`.

### Batch 4: merging duplicate schools
- **A duplicate is merged into the school to keep:** all users and every school-owned record move; the duplicate is soft-deleted and marked `merged_into_id`, so it disappears from search and signup but stays for history. Audit rows are not rewritten.
- **Status rules:** if either school is claimed, the kept school is claimed (school admins come along) and any waiting claims on both schools are turned down ("This school was merged"). If the kept school ends up in teacher mode, waiting teachers become members. Suspended schools can't be merged (unsuspend first); a school can't be merged into itself.
- **KNEC code:** copied when only the duplicate had one; when both differ, the kept school's code stays and the other is recorded in the audit log.
- **Preview first:** counts of what moves, warnings (different counties, both claimed, different KNEC codes), blockers; a reason is required. No undo button, but the `school.merged` audit row lists every moved user and record id.
- **"Similar schools in this county"** on each console school page (same close-name check as signup), with a merge link.
- **`App\Support\SchoolOwnedModels`** lists every school-owned model; a test fails if a `BelongsToSchool` model is missing, so later data (classes, learners, marks) is never left behind.
- **New permission `schools.merge`** for the super admin. Run `teos:sync-permissions`.

### Batch 5: support mode
- **The super admin can sign in as an active teacher or school admin** of a working school (not super admins, deactivated users or suspended schools; never nested), from the teacher's row on the console school page. A reason is required.
- **A bright banner on every page** with Exit; the top bar's Sign out becomes Exit support; signing out in support mode only ends support.
- **Blocked in support mode:** password change, accepting terms, sending or cancelling a claim (the user's own decisions). The forced password-change and new-terms screens are skipped so support sees the app as the user does. Everything else is allowed.
- **Logged:** `support_sessions` (who, whom, reason, start, end, how it ended, IP) plus `support.started` / `support.ended` audit rows; every audit row written during support carries `support_by`. Account switches are not recorded as normal sign-ins.
- **Support ends automatically after 60 minutes.**
- **The user is told:** "TEOS support signed in to your account on … to help you" on their home for 7 days.
- **New permission `support.impersonate`** for the super admin. Run `teos:sync-permissions`.

### Batch 6: platform numbers
- **Console home shows number tiles:** teachers (active, with a school, not waiting; deactivated shown separately), schools (split by teacher mode, claimed, suspended; merged schools not counted), active this week (teachers with a sign-in in the last 7 days, counted once), new teachers and schools this week, pending claims, and support sessions in the last 30 days. No charts.
- **Scans used shows "From Sprint 1.2"** rather than a misleading 0.
- **No cache for now;** one count query per number. Add a short cache in Sprint 3.0 if the numbers get slow.
- **Parallel tests are no faster on this PC** (67.6 s vs about 66 s), so `composer test` stays a normal run.

### Batch 7: instant join and personal workspaces (replaces the Batch 3 approval flow)
- **Joining a claimed school is instant.** Until the school admin confirms them, the teacher uses TEOS but sees only their own records (home says so). The admin page is "New teachers to confirm", with Confirm and Remove. The waiting screen, its blocking check and "Choose another school" are gone.
- **"Own records only" is one central rule:** `CurrentSchool` can carry an owner, `SchoolScope` then adds "and it's mine", and each school-owned model names its owner column (`ownerColumn()`, default `user_id`). It applies in teacher-mode schools, personal workspaces and to unconfirmed members; school admins and confirmed members of claimed schools see the whole school.
- **Removed by a school admin:** the teacher moves to a personal workspace with their own records and sees the reason.
- **Personal workspaces:** "Start on my own for now" at signup creates a private "school" ("Amina's classes") in the county they searched in. Never searchable, never in duplicate checks, never claimable, no colleagues; shown on the console with a badge and filter, counted separately.
- **Joining the real school later:** a home card "Join your school". Teacher-mode school: member at once; claimed school: unconfirmed member. Their own records move with them (`MoveTeacher`), their waiting claims are cancelled, and the empty workspace is marked merged and removed.
- **Teacher records vs school records:** `config('teos.teacher_records')` lists models whose rows belong to a teacher and move with them (Sprint 0.5 adds classes, learners, marks). Claims and join requests are school records and stay.
- **Database:** `schools.is_personal` (default false) and `schools.type` nullable. `users.awaiting_approval` now means "not yet confirmed" (column name kept).

### Closing Sprint 0.4 (2026-09-25)
- **Kelvoh chose to close Sprint 0.4 without the phone checks.** The database showed no approved claims, join requests, merges, support sessions or personal workspaces, so the phone checks for Batches 2–7 were **skipped**. These screens are covered only by the automated tests (420 passing); nobody has tried them on a real phone yet. Try them before real teachers use TEOS.

## Sprint 0.5 — School structure (2026-09-25)

### Batch 1: academic years and terms
- **One national calendar,** kept by the super admin on the console (Calendar). Every school and workspace uses it; not school-owned. Per-school dates are in `docs/IDEAS.md` until a school needs them.
- **No invented dates:** the calendar starts empty. Kelvoh enters the Ministry of Education term dates (and half-terms) each year.
- **Each year has exactly 3 terms** with open/close dates and an optional half-term; checks refuse a term closing before it opens, a half-term outside its term or incomplete, and overlapping or out-of-order terms.
- **"Current" is worked out from the dates,** not stored flags: the current term contains today; the current year contains today or is the latest started; between terms it is "School holidays: Term N opens on …".
- **Home shows a line** ("Term 2, week 5", "half-term break", or holidays), only when a calendar exists.
- **Shared school settings:** `BelongsToSchool::ownerColumn()` may return null, meaning the whole school sees that model even in teacher mode (grades, streams, learning areas later); teacher records keep an owner.
- **New permission `calendar.manage`** for the super admin. Run `teos:sync-permissions`.
- **Fix:** the audit helper only reads `school_id` from records that have that column.

### Batch 2: grades, streams, classes
- **Grades are fixed at 7, 8 and 9** (a code enum, not a table). Junior School only.
- **Streams are a shared school setting** (no owner): typed freely with suggestions, reused ignoring case, never duplicated. Renaming and deleting streams is in `docs/IDEAS.md`.
- **A class is grade + optional stream + year** ("Grade 7 East, 2026"). The year defaults to the current calendar year, or this year when no calendar exists.
- **Classes are teacher records** (owner column `owner_id`) and move with the teacher when they join their real school.
- **Teacher-mode schools, workspaces and unconfirmed members:** each teacher adds their own classes and is automatically their class teacher. Two teachers may each have their own "Grade 7 East".
- **Claimed schools:** only the school admin adds, edits and deletes classes and picks the class teacher, who must be a confirmed, active teacher or admin of that school (or nobody). Confirmed teachers see the school's classes but cannot change them. Each class exists once per school.
- **Merging schools** moves the classes and merges streams by name; moving a teacher remaps their streams into the new school.
- **New permissions `classes.manage-own` (teacher) and `classes.manage` (school admin).** Run `teos:sync-permissions`. The classes routes accept either.
- **Deleting a class** has no learner check yet; it comes with learners in Batch 5.
- **Route coverage** now understands `\|` in `docs/PERMISSIONS.md` as "either permission".

### Batch 5: learners (done before Batches 3–4, which wait for the curriculum source)
- **Required:** admission number, first name, last name, gender, class. Middle name is optional. Status (active, transferred, left) starts as active and is changed on the edit screen.
- **Gender is Male / Female,** as KNEC records it.
- **Admission numbers are text,** so leading zeros are kept. They are unique per school in a claimed school, and per teacher for own learners (two teacher-mode colleagues can each have the same learner). The check ignores case and surrounding spaces.
- **Same split as classes:** own learners in teacher-mode schools, workspaces and for unconfirmed members; the school admin manages all learners in a claimed school, and confirmed teachers only see them. Shared rule: `Policies\Concerns\SplitsSchoolAndOwnRecords`. New permissions `learners.manage-own` (teacher) and `learners.manage` (school admin).
- **Class history:** one class per learner per year (`learner_classes`). Choosing a class of another year adds a row; choosing another class of the same year replaces that year's row. Moving learners and promoting classes stay in Sprint 1.1.
- **Deleting:** a learner can be deleted (for mistakes) with their history; the normal way out is the status. A class with learners can't be deleted. Later sprints block deleting learners who have attendance or marks.
- **Learners are teacher records:** they move with the teacher (with their classes) when the teacher joins their real school.
- **Merging schools** is refused when the kept school will be claimed and both schools use the same admission number; the preview lists up to 5. Teacher-mode merges allow them (learners stay private per teacher).

### Batch 6: setup checklist
- **"Get started" card on the home page:** 1. Add your classes → 2. Add learners → 3. Set your timetable. The next step is bold with a Start button; done steps are ticked.
- **The timetable step shows "coming soon"** until Sprint 1.3 builds it.
- **Shown to whoever can add classes** (own-records teachers, claimed-school admins); confirmed teachers in a claimed school and the super admin never see it.
- **Disappears by itself** once classes and learners exist (two quick "exists" queries). No dismiss button, so no new column or route.

### Batch 3: learning areas, strands, sub-strands (structure only)
- **No curriculum content in the code.** The tables start empty; Kelvoh loads the real list from his source with `php artisan teos:import-curriculum file.csv` (`--dry-run` to check first). Tests use made-up names only.
- **CSV, not Excel** (no new package). Template: `docs/curriculum-template.csv` with columns `grade, learning_area, strand_number, strand, sub_strand_number, sub_strand`. One row per sub-strand; a strand without sub-strands leaves the last two empty. Excel's byte-order mark is accepted.
- **All or nothing:** every line is checked first (grade 7–9, required names, numbers like 1.0 / 1.1, the same number always with the same name); any error lists the line numbers and nothing is saved.
- **Re-running is safe:** learning areas match by grade + name (ignoring case), strands and sub-strands by number; a new name for the same number renames it. Nothing is ever deleted by an import.
- **Numbers are text as KICD writes them** ("1.0", "1.1"); order follows the file.
- **One national list,** kept by the super admin (new permission `curriculum.manage`): Curriculum on the console to browse by grade and correct single entries (add, rename, renumber). No delete yet. Per-school edits and delete are in `docs/IDEAS.md`.
- **Lesson allocations are not stored** here; they come with Sprint 4.1.

### Batch 4: teacher assignments
- **One teacher per learning area per class** (unique on class + learning area). In a claimed school, assigning another teacher takes it over; the form shows "now: <name>" next to areas someone else teaches.
- **Same permissions as classes** (`classes.manage-own`, `classes.manage`); assignments are part of setting up a class. No new permission.
- **Pick a class, then tick several learning areas at once.** Only that grade's learning areas are listed and accepted. Saving sets exactly the ticked list for that teacher in that class (unticked ones they had are removed). No JavaScript: the class (and teacher, in a claimed school) are chosen with a plain GET step.
- **Owner follows the class owner:** an own-class assignment belongs to the teacher and moves with them; in a claimed school it belongs with the school's classes.
- **Who sees what:** own-records teachers and claimed-school admins see every class they manage ("What I teach", nav "Teaching"); confirmed teachers in a claimed school see only the classes and learning areas they teach, read-only.
- **Deleting a class removes its assignments** (database cascade); the `class.deleted` audit row lists them.
- **Setup checklist** gains step 2 "Choose what you teach": classes → what you teach → learners → timetable (coming soon).
- **`SchoolTeachers`** is the one query for "confirmed, active teachers and admins of a school" (class teacher and assignments).
- **Unique key changed from the plan:** (class, learning area) instead of (class, learning area, owner). A class has one owner, so this is the same rule in teacher mode and stricter (correct) with several school admins.

### Batch 7: teacher-provided curriculum per school (change of plan, Kelvoh 2026-09-25)
- **Curriculum source for now = teacher-provided, per school. There is no central source.** Kelvoh will not import a central file. The Sprint 0.5 "Done when" item "curriculum data matches Kelvoh's source" is replaced by "teachers can add their school's curriculum in minutes".
- **Curriculum belongs to the school,** not the teacher: `learning_areas.school_id` (shared school setting, no owner filter), so colleagues see and reuse the same list, including unconfirmed members (like streams).
- **No duplicates:** one learning area per school, grade and name (ignoring case and surrounding spaces); one strand per number per learning area; one sub-strand per number per strand. Quick-adding an existing name says "already on your school's list" and creates nothing.
- **Quick add:** grade tab + name, a few seconds, no strands needed (they matter only from Phase 2).
- **Upload:** download the template as .xlsx (all columns formatted as text), fill, upload .xlsx or .csv (max 2 MB, 3,000 rows, 10 uploads a minute per teacher). The preview lists bad rows (highlighted, with reasons) and what will be added per learning area; **nothing is saved until the teacher confirms**. Confirm saves the good rows and skips bad ones (the teacher is told). The file itself is never kept; the checked rows wait in the session.
- **Uploads only add:** an existing learning area gets only its missing strands and sub-strands; existing names are never changed by an upload.
- **Excel numbers:** a strand number typed as 1 (Excel drops ".0") is read as "1.0"; sub-strand numbers should be typed as text (the template's columns are text) because Excel would turn 1.10 into 1.1.
- **No new package:** .xlsx is read and written with PHP's built-in zip and XML extensions (`App\Support\Curriculum\SimpleXlsx`). **Server requirement: PHP `ext-zip`** (Laragon has it).
- **Who may change what:** anyone at the school who sets up classes (`classes.manage-own` or `classes.manage`) can view and add. Editing or deleting an entry: the teacher who added it (`created_by`) and the school admins of a claimed school. This applies in claimed schools too (confirmed teachers can add but not change a colleague's entries).
- **Deleting:** a learning area used in teaching assignments can't be deleted. A teacher can't delete their entry if it holds strands or sub-strands a colleague added; a school admin can.
- **No new permissions:** the curriculum routes use the class permissions, like assignments.
- **Moving and merging:** a personal workspace's whole curriculum is copied to the real school when the teacher joins it; from a real school, only the learning areas their assignments use are copied. Same-named learning areas are reused and only missing strands added. A school merge merges learning areas by grade and name and repoints assignments.
- **The super admin's central list stays** (`teos:import-curriculum`, console Curriculum) as rows with no school, for a possible future central curriculum. It is not shown to schools; using it as a starting list is in `docs/IDEAS.md`. The import now also accepts .xlsx.
- **Database:** migration 000019 adds `learning_areas.school_id` (nullable = central) and `created_by` on learning areas, strands and sub-strands; the unique key becomes (school, grade, name).

### Closing Sprint 0.5 (2026-09-25)
- **Closed on Kelvoh's instruction** after Batch 7, with all tests passing. Migration 000019 and the phone checks for Batch 7 (and the Teaching screen) are still to be done by Kelvoh; see the Phase 0 summary.

## Way of working (2026-09-25)
- **Work runs one whole phase at a time** on one branch (`phase-<n>-<name>`), with a commit per sprint. Claude Code decides anything not blocked and logs it here; blockers (keys, curriculum/KNEC data, money, legal text) get marked placeholders. CLAUDE.md, AGENTS.md and ROADMAP.md updated. Kept "Laravel 13" in CLAUDE.md (the pasted text said 12; 13 is installed).

## Phase 1 — The teacher's day (decided by Kelvoh, 2026-09-25)

### General
- **Curriculum is teacher-provided per school.** Nothing in Phase 1 depends on a central curriculum.
- **Website only, no PWA/offline.** Every save that can fail keeps the input on screen with a retry button (the Sprint 0.1 form pattern).

### Sprint 1.1 — Learners
- **Excel import takes .xlsx and .csv**, detects common column names (Adm No, Admission Number, Name, Full Name, Gender, Sex…) and lets the teacher map columns in the preview when detection is unsure.
- **A single "Full name" column is split** into first/middle/last automatically, shown in the preview for correction.
- **Duplicate admission numbers within the school are skipped** and listed in the preview, never overwritten.

### Sprint 1.2 — AI scan pipeline
- **Anthropic API through Laravel's HTTP client** (no SDK package). Current vision-capable Claude model, name in `config/teos.php`. API key is an `.env` placeholder.
- **Without a key, scanning shows "Scanning isn't set up yet"** instead of failing; tests use mocked responses.
- **Scan allowance per teacher per term:** config value, placeholder 200 pages.
- **Test images are synthetic** (typed and hand-style lists) made by Claude Code.
- **The review screen is reusable** for mark sheets, script covers and registers in Phase 2.

### Sprint 1.3 — My timetable
- **Default school day:** 8:00 start, 40-minute lessons, 8 lessons, short break after lesson 2, longer break after lesson 4, lunch after lesson 6, Monday–Friday. Editable per school; any teacher at a teacher_mode school can set it, and it's shared with colleagues.
- **A teacher's timetable only uses classes and learning areas from their teaching assignments.**

### Sprint 1.4 — Today screen and reminders
- **Channels: in-app and email.** SMS off (the engine can add it later). No web push.
- **Default reminders on:** next lesson (10 minutes before, in-app only), attendance not marked by 10:00, scans waiting for review, planner tasks due. Email only for a daily morning summary, which the teacher can turn off.
- **Quiet hours default 18:00–06:00**, no reminders sent.
- **Reminders run on Laravel's scheduler and queue.** Cron and queue worker setup goes in the phase summary.

### Sprint 1.5 — My planner
- **Tasks only:** title, optional note, due date/time, optional class, repeat (none/daily/weekly/weekdays), done. No checklists.

### Sprint 1.6 — One-tap attendance
- **One daily register per class per school day**, not per lesson. The class teacher marks it; any teacher assigned to the class can mark or correct it; every change is recorded with who and when.
- **Statuses: present, absent, late, excused.** Default present; the teacher taps only the exceptions.
- **No register on weekends or outside the current term's dates.**
- **Printable register:** one class, one month, learners down, days across, with totals, A4 landscape.
- **Scanning a paper register** reuses the Sprint 1.2 pipeline and review screen.

## Phase 1 — decisions Claude made for Kelvoh to review

### Sprint 1.1 — Learners without typing (Claude)
- **One review grid for everything TEOS reads for the teacher** (`<x-review-grid>`): pasted lists, spreadsheets, scans (1.2), paper registers (1.6) and later mark sheets. Why: one screen to learn, and one place to get "nothing saved without review" right.
- **Pasted lines are read in any order:** the admission number is the first part containing a digit, the gender an M/F/Male/Female/Boy/Girl word, the rest is the name; list numbers ("1.", "12)") are dropped. Why: teachers paste whatever they have.
- **Full names are split first word / middle words / last word.** A "surname is written first" tick box (paste and column screens) and a "swap first and last names" link on the review fix lists written surname-first. Why: both orders are common in Kenyan class lists.
- **ALL-CAPS names become Title Case** ("AMANI OTIENO" → "Amani Otieno"); mixed-case names are kept as typed. Why: many school lists are typed in capitals.
- **Gender columns also accept B/G (boy/girl).** Why: common on class lists.
- **Duplicate check uses the same list as adding one learner:** a teacher's own list in teacher mode, the whole school in a claimed school. Why: in teacher mode a colleague's private learners aren't visible, so checking against them would block a teacher for no visible reason.
- **Rows with a problem must be fixed or unticked before saving;** nothing is half-saved. Rows already on the list are shown as skipped. Why: predictable result, no silent loss.
- **An import goes into one class** chosen first; any "Class" column in the file is ignored. Max 300 rows, 2 MB, 10 uploads a minute. Why: a teacher loads one class list at a time.
- **Spreadsheet columns:** the header row is looked for in the first 10 rows (titles above it are fine); when the admission number and names are found by their headers, the review opens directly, otherwise the teacher picks the columns. "Surname" + "Other names" columns are combined. CSV with ";" and Windows-1252 encoding are accepted.
- **No phone numbers are imported:** TEOS keeps no learner or parent phone numbers (no parent features yet).
- **Moving learners** sets their class for the target class's year; earlier years stay as history.
- **Promoting:** Grade 7/8 learners go to next year's class one grade up (an existing class, or a new one with the same stream and class teacher); unticked learners stay behind (repeating). Grade 9 learners are marked "Left" (no new "completed" status). Why: Junior School ends at Grade 9.
- **Class rosters on the move/promote screens are not paginated:** a class is small and every learner needs a tick box.
- **The setup checklist's "Add learners" step now opens "Add many at once".** Why: faster than one by one.
- **What was read waits in the session** (rows only, never the file) until saved or cleared.

### Sprint 1.2 — AI scan pipeline and class list scan (Claude)
- **Model: `claude-opus-5`** (`TEOS_AI_MODEL`), effort `medium` (`TEOS_AI_EFFORT`). Why: Anthropic's recommended default model, and reading handwriting needs care rather than deep reasoning. `claude-sonnet-5` costs 2.5× less and can be set in `.env` if pilot readings are good enough.
- **Answers are forced into a JSON schema** (structured outputs, `output_config.format`) and then checked by the feature's reader before anything is shown. Why: no free-text parsing, and a bad answer fails cleanly.
- **Server-side refusal fallback is on** (`fallbacks: "default"`, `TEOS_AI_FALLBACKS`). Why: if the model declines a photo, Anthropic re-runs it on its recommended model in the same call instead of failing.
- **Costs are logged in millionths of a US dollar** in `ai_calls` (every call, including failures), counting every attempt; a model not in the price list is priced like the most expensive listed, so cost is never under-reported.
- **Monthly AI budget: a PLACEHOLDER of $50** (`TEOS_AI_MONTHLY_BUDGET_USD`); once reached, new scans are refused with "paused for the rest of this month" and the type/paste fallback.
- **Scan allowance: 200 pages per teacher per term** (placeholder, as instructed). Pages count once read (or while being read); a scan that failed before reading doesn't count. "This term" starts at the start of the latest term that has begun (1 January without a calendar).
- **Up to 10 photos per scan, 5 MB each, 6 uploads a minute.** The browser shrinks photos to 1600 px (JPEG) before upload; the server shrinks and turns them upright again, so uploads without JavaScript work too.
- **Photos are deleted as soon as they are read.** A failed scan keeps its photos for "Try again" until the hourly `teos:prune-scans`, which deletes photos older than 7 days and also closes scans nobody reviewed within 7 days, deleting what was read (learner names).
- **Busy AI (429/5xx/529, connection lost): tried again after 30 s and 2 min, then marked failed.** Other failures, refusals and bad answers fail at once with a clear message and three ways on: try again, take a new photo, or type the list.
- **A scan is private to the teacher who took it** (others get 404, even the school admin); what was read is cleared once saved. New permission `scans.use` for teachers and school admins.
- **Saving a scan goes through the same action as pasting a list** (`ImportLearners::save`), so the same checks and duplicate rules apply.
- **Test photos are synthetic** (`tests/Fixtures/scans`, made-up names, typed and hand-style); every test fakes the AI, none calls Anthropic.

### Sprint 1.3 — My timetable (Claude)
- **Break lengths for the default day:** short break 10 min, long break 30 min, lunch 60 min (Kelvoh gave where the breaks go, not how long). The default day runs 08:00–15:00.
- **The school day is stored on the school** (`schools.school_day`, empty = defaults) as start time, lesson length, number of lessons, three breaks (after which lesson, how long) and school days (Monday–Saturday). Lesson times are worked out from it, so changing the lesson length moves every time at once. Why: simplest thing a teacher can edit on a phone.
- **All lessons are the same length.** Schools with different lengths per lesson are in `docs/IDEAS.md`.
- **Who may change the school day:** in a claimed school only its school admin; in a teacher-mode school or workspace, any teacher there except one waiting for approval. New permissions `timetable.own` (teachers) and `school-day.manage` (teachers and school admins, narrowed by that rule).
- **The timetable is set one day at a time,** with a dropdown per lesson listing only the teacher's own teaching assignments ("Grade 7 East · Mathematics"; empty = free), saved per day, then "copy this day to" other days. Why: a full week in about two minutes on a phone.
- **Lessons beyond the school's number of lessons are ignored; a lesson on a day that isn't a school day is refused.**
- **Deleting a class or learning area removes its lessons** from timetables.
- **No clash checks between colleagues' personal timetables** (e.g. two teachers putting the same class in the same lesson). Why: these are personal timetables; clash checks come with the school timetable generator in Phase 4.
- **Setup checklist:** "Set your timetable" is now a real step, for users who keep a timetable.

### Sprint 1.4 — Today screen and reminders (Claude)
- **Home is the Today screen for teachers:** the lesson on now and the next one, then a short "Waiting for you" list (scans to check; planner tasks and registers join in 1.5 and 1.6). When nothing waits it says so in one line; no charts. The tagline and "coming soon" placeholder are gone.
- **New bottom bar for teachers: Today · Timetable · Learners · More** (Planner and Attendance join in 1.5/1.6). A school admin who doesn't teach sees Classes instead of Timetable. **"More"** lists everything else (classes, teaching, curriculum, scans, lesson times, reminders, school, account, sign out), showing only what the user can open.
- **A bell in the top bar** shows unread in-app reminders; the Reminders page lists them (25 per page), opening one marks it read. Read reminders are deleted after 30 days, unread after 90 (`teos:prune-reminders`).
- **One engine, pluggable sources** (`config('teos.reminders.sources')`): each source says what is due; the engine applies the teacher's settings, quiet hours and "never twice" (`reminder_logs`), then sends queued Laravel notifications. Adding SMS later = one more channel.
- **The engine runs every minute; a reminder whose minute was missed is still sent up to 5 minutes late, never after.** Why: a slow scheduler shouldn't drop reminders, and a late "next lesson" reminder is useless.
- **Lesson and attendance reminders only on the school's days, in term and not at half-term** (national calendar). Without any calendar loaded, every school day counts.
- **"Scans waiting" is sent once per scan, 15 minutes after it was read** (the teacher is often still on the page).
- **The morning summary email is skipped when there is nothing to say** (no lessons and nothing waiting) and on non-school days. It goes to an address chosen in reminder settings, else the account email; teachers without either don't get it (the settings page says so). The address in settings is only for reminders; it doesn't change the login email.
- **"How early" choices for the lesson reminder: 5, 10, 15, 20 or 30 minutes.**

### Sprint 1.5 — My planner (Claude)
- **Adding a task needs only a title;** it's due today unless a date is picked. Time, note, class and repeat sit under "Note, class, repeat". Why: under 10 seconds to add.
- **A repeating task makes its next task when it's ticked done** (daily +1 day, weekdays = next Monday–Friday day, weekly +7 days); unticking takes that next task away again if it hasn't been ticked. Why: no endless list of future copies, and a mistaken tick is easy to undo.
- **Open tasks are listed by due date, grouped** Overdue / Today / Tomorrow / then by date (25 per page); tasks done in the last 7 days sit in a folded "Done this week" list.
- **The class on a task is one the teacher owns, is class teacher of, or teaches.**
- **Task reminders (in-app): at the task's time, or at 07:00 on the day for a task without a time,** every day (not only school days: it's the teacher's own planning).
- **The Today screen shows the number of tasks due today or overdue;** the morning email lists them too.
- **Bottom bar: Today · Timetable · Planner · Learners · More.** New permission `planner.own` for teachers and school admins; tasks are private to their teacher.

### Sprint 1.6 — One-tap attendance (Claude)
- **Register screen:** one row per learner with four big buttons (P A L E); everyone starts present, "Everyone present" resets all; live counts. Saved through the shared safe form, so marks stay on screen with "Try again" if the connection drops.
- **Who marks:** the class teacher; any teacher who teaches the class (teaching assignment); the class's owner (teacher mode); a claimed school's admin. New permission `attendance.mark` for teachers and school admins.
- **Which days:** Monday–Friday (Kelvoh: no weekends, even at a school that sets Saturday lessons), not in the future, in the class's year, inside the *current* term's dates and not at half-term. **During the holidays no register can be marked or corrected** (there is no current term). **Without any national calendar loaded, every past weekday is allowed** so the pilot isn't blocked while the Ministry term dates are pending.
- **Every change after the first save is recorded** (learner, from, to, who, when) and shown under the register; the first save records who marked it and when.
- **Totals** (this week / month / term): per learner P/A/L/E, attendance rate = (present + late) ÷ days marked, per-day counts, school days not yet marked. **Absence streak: 3 or more absences in a row** (on marked days) is highlighted.
- **Printed register:** one class, one month, A4 landscape, learners down, days across, letters P/A/L/E (blank = not marked), totals per learner and present/absent per day, with the school name and class teacher. **Export is CSV** (opens in Excel), same layout.
- **Paper register scan:** the teacher picks the class and the day; only the photo and the day number go to the AI (never the class list). What was read is matched on TEOS's side by admission number (leading zeros ignored), then by name; learners the photo didn't show stay "present" but are highlighted, and unmatched rows are listed. Saved through the same action as the screen register.
- **Reminder and Today item go only to the class teacher** (or the owner of a class without one), not to every teacher of the class. Why: one person is responsible; no spam. Registers are left out of the 06:30 email (nothing can be marked yet).
- **A learner in any register can't be deleted** (their status changes instead).
- **Bottom bar: Today · Attendance · Timetable · Planner · More;** Learners moved to More.

### AI providers (Kelvoh asked, 2026-09-26; choices by Claude)
- **Three providers, switched by `TEOS_AI_PROVIDER`:** `nvidia` (default, Kelvoh), `gemini`, `anthropic`. Scanning is the same with each: same readers, same JSON checks, same review screen.
- **One OpenAI-compatible driver covers NVIDIA and Gemini** (both offer `POST …/chat/completions`; Gemini at `generativelanguage.googleapis.com/v1beta/openai`). **A separate Anthropic driver** keeps Claude's own API (structured outputs, refusal fallback). Why: two drivers instead of three, and each provider's differences live in config.
- **How the JSON answer is asked for is a per-provider setting:** Gemini and Anthropic enforce the JSON schema; NVIDIA's free vision models get the schema written into the instructions, and TEOS then finds the JSON even inside ```json fences or surrounding words. Why: schema enforcement isn't reliable across NVIDIA's free models. Either way, each reader checks every value before the review screen.
- **NVIDIA model: `meta/llama-3.2-90b-vision-instruct`** (`TEOS_NVIDIA_MODEL`). It's the largest general vision model on NVIDIA's free endpoints (checked against their model list on 2026-09-26: also offered are `google/gemma-4-31b-it`, `llama-3.2-11b-vision`, `gemma-3-12b-it`, `nemotron-3-nano-omni`). It reads printed and handwritten text well. It takes **one photo per request**, so multi-page scans are read page by page and joined in page order (`TEOS_NVIDIA_IMAGES_PER_CALL=1`). To be confirmed against Gemma 4 on the sample photos once the key is in.
- **Gemini model: `gemini-2.5-flash`** (`TEOS_GEMINI_MODEL`), fast and vision-capable, priced $0.30 / $2.50 per million tokens. The price list in `config/teos.php` should be checked against Google's page before billing starts.
- **Anthropic default model is now `claude-sonnet-5`** (was `claude-opus-5`), 2.5× cheaper.
- **Cost logging for every provider:** tokens always logged; estimated cost from the provider's price list; NVIDIA is marked free (cost 0). `ai_calls` now records the provider (migration 000025). `php artisan teos:ai-usage` shows calls and tokens per provider and model (last 30 days), to watch NVIDIA's free credits.
- **Real-data safety switch `TEOS_AI_REAL_DATA_ALLOWED` (default false).** While false: a "Test mode: use sample images only, no real learner data" banner on every scan screen, and **in production scanning is refused** (with the manual fallback offered). Why: free tiers (NVIDIA's free endpoints, Gemini without billing) may use what they're sent; learner data must not go there. **Set it to true only once Gemini billing is on or a paid provider (Anthropic) is used.**
- **Default max output tokens is now 8000** (was 16000): enough for a class of 60 as JSON, and within what NVIDIA's free models accept.
- **Update after the first real NVIDIA calls (2026-09-26): the NVIDIA model is now `meta/llama-3.2-11b-vision-instruct`.** With Kelvoh's key, `llama-3.2-90b-vision`, `gemma-4-31b-it` and `kimi-k3` accepted requests but never answered (timed out: no free capacity), `gemma-3-12b-it` isn't available to the account, and `nemotron-3-nano-omni` was over its request limit. The 11B model answered in 6–20 seconds. Try the 90B again later by setting `TEOS_NVIDIA_MODEL`.
- **For "prompt" providers the request is shaped for small vision models:** one user message with the photo first, the instructions, and an **example of the exact JSON shape** at the end (not the schema, which the model echoed back; no system message, which it ignored). NVIDIA's `guided_json` and `json_object` modes were tried and had no effect on this model.
- **When such a model answers in prose, TEOS makes one text-only follow-up** asking it to turn its own answer into that JSON (no photo re-sent, a few hundred tokens). Both calls are logged. Why: the 11B model gives JSON about half the time; its reading is right either way.
- **Placeholder notes ("None", "N/A") are dropped** so they don't show on the review screen.
- **Real test on the synthetic samples: 4 reads (typed and hand-style list, twice each), 24 of 24 learners correct** — every admission number (leading zeros kept), name and gender. About 6,700 input and 200–350 output tokens per page.

## Demo data for every screen (Kelvoh asked, 2026-09-26; choices by Claude)
- **Every demo row is registered in `demo_records`** (table, id, scope; migration 000026). `--remove` deletes exactly those rows, newest first, and nothing else; demo rows the developer's own data has come to depend on are kept and counted rather than breaking that data. Rows TEOS writes by itself about demo people (their roles, sign-in audit rows, in-app reminders, AI log rows, marks the developer made for a demo learner) go with them. Demo audit rows are deleted with a direct query (the audit model refuses deletes).
- **Scopes make a second run add nothing:** `standalone`, `teacher:{id}`, `school:{id}` (a school's DEMO curriculum, shared by its teachers). A scope that already has rows is skipped.
- **Options:** no option = the standalone demo schools; `--existing` = those plus demo records for every existing teacher; `--teacher=<phone>` = one existing teacher only (no standalone schools); `--fresh` = remove, then create again with the same options; `--remove`. Local only, as before.
- **"Existing teachers"** = accounts with the teacher role and a school, active, in a school that isn't suspended, that the demo didn't create; never the super admin. The 27 teachers made earlier by the old command (untracked "[Demo] …" schools) count as existing accounts: `--existing` fills them and `--remove` leaves them.
- **In an existing school:** DEMO learning areas for Grades 7–9 (made up, labelled DEMO: "DEMO Mathematics" with "DEMO strand 1" / "DEMO sub-strand 1.1"), and for each teacher two classes with stream "DEMO" (Grade 7 and 8, plus last year's Grade 7 for the class history), 28 learners each (admission numbers "DM…", one transferred, one left). A class or learning area the school already has with that name is reused, and only demo records are added to it; it stays on `--remove`. The school's settings (name, lesson times, status) and the teacher's reminder settings are never changed; timetables only fill free lessons.
- **Per teacher:** teaching assignments, timetable, a register for every register day of the term up to yesterday (today is left unmarked so "not marked" shows), with absences, lates, excused, a 3-day absence streak and two recorded corrections; planner tasks overdue / today / tomorrow / next week / repeating / done / made by a repeat; in-app reminders of every kind, read and unread; scans reading / ready to check / saved / failed (no photos, so demo scans never reach the AI) with their AI log rows (NVIDIA, cost 0).
- **Standalone schools ("DEMO — …", phones +2547008xxxxx):** Mwangaza Junior School (claimed, its own lesson times, 4 teachers: the principal is school admin and teacher, approved claim, everyone class teacher of one class and teaching in a colleague's class, custom reminder settings, sign-in history); Tumaini Junior School (pending claim) and its near-duplicate Tumaini JS (for merges); Baraka Junior School (rejected claim); Pwani Junior School (suspended). All their teachers get full records.
- **The national calendar** is made for the current year only when none exists (placeholder dates, removed with the demo data); an existing calendar is never changed.
- **The command's own "demo.created" audit row stays** after `--remove`: it's a record of the run, not demo data.
- **CLAUDE.md (and AGENTS.md):** a phase isn't done until `teos:demo-data` covers its new screens.

## Phase 2 — decisions Claude made for Kelvoh to review

### Sprint 2.1 — Assessments and rubric entry (Claude)
- **Levels are EE / ME / AE / BE** (the roadmap's four). **The marks-to-level mapping is a SAMPLE placeholder** (EE from 75%, ME 50%, AE 25%, BE below) until Kelvoh gives the official one; each school can set its own on "Levels and positions", and results pages say when the SAMPLE mapping is in use. Who may change it: same rule as the school day (claimed school's admin; any confirmed teacher in teacher mode).
- **Positions are off by default** (CBE reports levels, not ranks); a school can switch them on. Ties share a place (1, 2, 2, 4).
- **Who records results:** the teacher who teaches that class and learning area (a teaching assignment), the class's owner (teacher mode), a claimed school's admin. New permission `assessments.manage` for teachers and school admins.
- **Creating an assessment:** pick class + learning area (from what you teach), then name, type (exam / CAT / SBA / project), date (today), and either marks out of X (default 100) or the rubric's sub-strands. The term is found from the date. Scoring can't change once created; "out of" can't go below a mark already entered; sub-strands with levels stay.
- **Marks grid:** one box per learner, decimals allowed (2 places, "20,5" read as 20.5), blank = not entered, an "absent" tick; above the maximum is refused with the learner's row pointed out; Enter jumps to the next learner.
- **Rubric grid: one sub-strand at a time** with big EE/ME/AE/BE buttons (and "–" to clear), saving goes on to the next sub-strand. Why: a full learners × sub-strands table doesn't fit a 360px phone.
- **Worked out automatically:** % and level per learner, class average (of %), highest and lowest mark, how many at each level; rubric: an overall level per learner = the average of its sub-strand levels (EE 4, ME 3, AE 2, BE 1; ≥3.5 EE, ≥2.5 ME, ≥1.5 AE).
- **A learner with results, a learning area with assessments, and a sub-strand an assessment covers can't be deleted.**
- **Bottom bar: Today · Attendance · Assessment · Planner · More.** Timetable moved to More (Today shows the lesson on now and the next one).

### Sprint 2.2 — Scan to fill (Claude)
- **Three ways to fill marks from paper, one review:** a photo of the mark sheet, one photo per script cover (up to 60 per scan; each counts against the scan allowance), or the mark list file. All end on the same review grid, listing every learner of the class, and save through the same action as the marks grid.
- **Matching is done by TEOS, never sent to the AI:** admission number first (leading zeros ignored), then name (same words in any order); ambiguous or already-matched rows are left for the teacher and listed as "didn't match anyone". Only the photos and the maximum mark are sent.
- **Highlighted for checking:** the reader wasn't sure (it's told to flag 1/7, 4/9, 3/8, 5/6 and rewritten marks), the mark isn't a number or is above the maximum, it would change a mark already entered, or no row matched the learner (their current mark is kept, not wiped).
- **"38/50" is read as 38; "ABS", "absent", "A", "X" or "-" mean absent.**
- **Excel/CSV mark lists are read by TEOS (no AI, no scan allowance):** admission number and name columns found as for class lists; the mark column is titled Mark/Marks/Score/Total/Points/Result or the assessment's name, otherwise the last mostly-numeric column. **PDF mark lists are read by AI only with a provider that reads PDFs (Anthropic);** otherwise the teacher is asked for Excel or a photo.
- **Accuracy log:** each saved scan records who read it (provider and model, or "file") and how many values were read and changed by the teacher (class lists: each name part and gender; registers: each mark; mark lists: each mark). The super admin sees it per kind and model on "Scan accuracy" (last 90 days).
- **The register matcher became a shared learner matcher** used by registers and mark lists.
- **Real test (NVIDIA, 11B model) on the new synthetic photos:** the hand-style mark sheet (6 learners, with an ABS) and a script cover (41/50) were both read exactly right.

### Sprint 2.3 — SBA tracker (Claude)
- **SBA = assessments of type "SBA".** A learner has an SBA score in one when they have a mark (not absent) or at least one rubric level. CATs, exams and projects don't count.
- **Deadlines are published only by the super admin** (new permission `sba.deadlines.manage`), on "SBA deadlines" in the console: title, grade (or all), learning area by name (or all, matched ignoring case, since each school has its own learning area rows), due date, how many SBA scores each learner needs, notes. **No KNEC dates or requirements are filled in by TEOS** — the list is empty until Kelvoh adds official ones; tests use SAMPLE dates.
- **One screen, "SBA tracker"** (from Assessment): each class + learning area taught this year, soonest deadline first, with SBA assessments given, "N more SBA assessments to give" and learners missing a score. While assessments are still to be given, every learner counts as missing. Tapping a row lists who is missing which assessment. A deadline stays on screen 14 days after it passes (marked red if scores are still missing).
- **Reminders at 07:00, 7 days and 2 days before a deadline** ("Grade 8 East Integrated Science: 12 learners missing an SBA score (due 14 Oct)"), only to the teacher of that class and learning area (or the class owner), only when learners are still missing a score. New reminder type "SBA deadlines", on by default, can be switched off.
- **Today** shows one line when a deadline within 14 days has learners missing ("SBA: 2 classes still have learners missing a score").
- A claimed school's admin sees every class in the tracker (as for assessments) but is only reminded for what they teach.

### Sprint 2.4 — KNEC-ready export (Claude)
- **Keying sheet = PLACEHOLDER layout** until Kelvoh sends screenshots of the KNEC portal entry screens: school, class, learning area and deadline at the top; then # · admission number · learner · one column per SBA assessment · an empty "Keyed ✓" column to tick while typing. Learners in admission-number order (the order the portal lists them is not known yet). Printed from the SBA detail screen.
- **Each cell shows what TEOS has, nothing invented:** "15/20 EE" for marks (level from the school's mapping, SAMPLE until set), "ME" for rubric (the overall level), "ABS" for absent, blank for no score. No combined SBA score is worked out: how KNEC combines SBA scores is not known yet.
- **Export = CSV with the same columns** (Excel opens it). No KNEC upload file format is built until the portal's accepted formats are known.
- **"Uploaded to KNEC"**: the teacher marks a class + learning area as keyed in, with the date (today or earlier, within a year), for the deadline that applies (or none). One mark per class, learning area and deadline; marking again changes the date; it can be taken back. Once marked, the tracker shows "Uploaded to KNEC" and it counts as done: no more reminders or Today line for it. New table `knec_uploads` (a teacher record: it moves with the class's owner).

### Sprint 2.5 — Learner progress view (Claude)
- **"Who needs help"** (from Assessment): pick a class + learning area you record results for; per strand, the learners below a chosen level (default "below ME", can be below EE or AE), lowest first; then learners with falling results; then every learner. One tap from a strand's list to the learner.
- **A strand's level = the average of the learner's rubric levels in its sub-strands this year** (EE 4 … BE 1, same rounding as an assessment's overall level). Marks assessments don't count toward strands (they aren't tied to sub-strands).
- **"Falling"** = the latest mark is at least 10 percentage points below the average of the learner's earlier marks in that learning area this year (needs two or more marks). A signal for the teacher only; nothing is decided about the learner.
- **Learner page:** attendance for the year (rate = present + late over marked days, as on the attendance summary), then per learning area the strand levels and every mark in date order with % and level, flagged "Falling" when it applies. Opened from "Who needs help", the results page and the SBA missing list.
- **Who sees a learner's progress:** the learner's owner, a claimed school's admin, or whoever owns, is class teacher of, or teaches the learner's current class (as for registers). Another school's learner answers 404.
- **Print:** the same record on A4 from the browser ("Save as PDF" gives a file). No server-side PDF (no new package).

### Phase 2 — demo data (Claude)
- **`teos:demo-data` now covers every Phase 2 screen:** in each teacher's first class (DEMO learners only), three CATs with some learners falling and one absent, an SBA with scores missing and an SBA rubric project over the DEMO sub-strands (the tracker, results, "Who needs help" and learner pages), and in a second learning area two complete SBAs marked uploaded to KNEC. A mark sheet scan ready to check (one doubtful mark, one row matching nobody) and a saved one with accuracy counts. Mwangaza has its own DEMO marks-to-level mapping with positions shown.
- **Two DEMO SBA deadlines** ("DEMO — …", 10 and 40 days ahead) are added once for every school; they are removed with `--remove`.
- **`--remove` also deletes results a developer entered for DEMO learners**, as it already did for their attendance marks, so no demo learner is left behind.

## Phase D — Full redesign (Claude)

### Sprint D1 — Design audit and system (2026-09-26)
- **Branch `phase-d-design` starts from `phase-2-assessment`, not master.** Phase 2 was not merged into master (locally or on GitHub), and the brief redesigns Phase 2 screens. Merging `phase-d-design` brings Phase 2 with it. Your uncommitted edit to `database/migrations/2026_09_26_000030_create_knec_uploads.php` (index name) was left untouched and is not in any Phase D commit.
- **Brief saved as `docs/DESIGN_BRIEF.md`.** The roadmap and CLAUDE.md point to it.
- **Token file is JSON (`resources/design/tokens.json`), not Sass.** Sass (via `vite.config.js`), PHP (`App\Support\DesignTokens`, for the browser `theme-color`) and the icon/favicon script all read the one file, so no colour value exists anywhere else.
- **Primary scale:** 500 = `#1F5FD6` (brief), 700 = `#1547A8` (primary-strong). **Light blue scale:** 400 = `#4FB3F6` (brief), 100 = `#E6F4FE` (soft). Cool blue-grey neutrals from ink `#0F1B33` to background `#F6F9FD`.
- **Success text is `#166534`, success fill `#15803D`** (not the brief's `#16A34A`): `#16A34A` is 3.3:1 on white, below AA for text and for white button labels. Warning text is `#B45309` while the warning fill stays `#F59E0B` with ink text (8:1). Danger text `#C81E1E`, fill `#DC2626` (4.8:1 with white).
- **Dark theme:** background `#0B1426`, cards `#111D35`, primary lightened to `#76A6F7` with dark text on filled buttons. Every token pair checked: all body text ≥ 4.5:1 in both themes.
- **Form control borders use the `subtle` token (3.6:1 light, 4.6:1 dark)** so inputs meet the 3:1 rule for UI controls; hairline dividers stay the lighter `border` token.
- **Level colours:** EE deep blue, ME light blue, AE amber, BE red, always with the level text. Blue/amber/red differ in both hue and lightness, so they stay apart for the common colour-blind types. 8-level variants (`level-ee-1` … `level-be-2`) are defined as lighter/darker steps for later.
- **Attendance:** present = green, absent = red, late = amber, excused = light blue, as the brief says; letters P/A/L/E always shown.
- **Fonts: Manrope (headings) + Geist (body and UI)**, both `@fontsource-variable`, Latin files about 25 and 29 KB. Geist has clear digits and tabular figures for marks; Manrope is calm and trustworthy for headings. Inter was avoided on purpose (the taste skill's advice, and it would look like every other app).
- **Icons: Phosphor** (`@phosphor-icons/core`, MIT), regular weight plus filled for the active nav item, built into one cached sprite `public/icons.svg` (107 icons, 46 KB, about 12 KB gzipped) by `npm run icons`. One request for all icons, no inline SVG paths in views.
- **Bootstrap compiled from Sass with only the parts TEOS uses**, theme colours limited to the six in use, and utilities not responsive except `display`. CSS went from Bootstrap's full bundle to 176 KB raw / 29 KB gzipped; more trimming in D7.
- **Theme choice is a cookie per device (`teos_theme`, `teos_3d`), not a database column.** The server reads it, so the page is right from the first paint (no flash), and no migration is needed. The two cookies are excluded from encryption because the browser writes them. `/settings?theme=` sets them without JavaScript.
- **New Settings page (`/settings`)** with theme (Same as phone / Light / Dark) and the 3D switch, linked from the top bar, More and the sidebar.
- **Navigation:** phones keep the same 5-item bottom bar; tablets (768–1199px) get an icon rail; desktops (≥ 1200px) get a full sidebar with the five items, every More link grouped under them, and the account with sign-out at the bottom. The grey "coming soon" placeholder slots are gone. Sign-out moved from the top bar to More (phones) and the sidebar (larger screens); the top bar holds reminders and settings.
- **Assessments nav item stays active on SBA and Progress pages**, which are reached from it.
- **Saved without leaving the page → toast** at the bottom (3.5 s, paused while the tab is hidden) instead of an inline alert that pushed content down. **Failed save → sticky inline banner** with the message and a retry button; nothing typed is touched.
- **Cards:** white on a blue-grey page, 14px radius, soft navy-tinted shadow. Radius rule: chips and grid cells 6px, buttons and inputs 10px, cards 14px, sheets and the lesson card 20px, badges fully round.
- **Motion tokens:** press 120ms, fast 160ms, base 220ms, page 320ms; ease-out `cubic-bezier(0.23, 1, 0.32, 1)`. All durations become 0 under reduced motion. Attendance and rubric taps change colour instantly (tapped 45 times in a row); only the 0.97 press scale moves.
- **Dev QA tooling:** `playwright` and `@axe-core/playwright` as dev dependencies, with `scripts/qa.mjs` (`npm run qa`) for screenshots at 360/768/1280 in both themes, console errors, horizontal-scroll check and axe. `sass` added for the Bootstrap build.
- **Scrollable grids get `tabindex="0"`, `role="region"` and a label**, so keyboard users can scroll them (axe `scrollable-region-focusable`).

### Sprint D1, redone after review (2026-09-26)
- **Phase 2 merged into master, then master into `phase-d-design`** (Kelvoh's instruction). The `knec_uploads` index-name change (`..._idx`) was committed on `phase-2-assessment` first, as part of Phase 2; the full suite passed there (625 tests) before the merge. Nothing pushed to GitHub.
- **The four Figma references now decide the look** (teacher app, admin, sign-in, public site); what came from each is written in `docs/DESIGN.md`. All four files were read with the Figma MCP (the landing file's full layer list was too large to read in one call, so it was read from a screenshot of its Home frame and its section list).
- **Light is always the default; dark only by choice.** The phone's dark setting is no longer followed. Settings offers Light and Dark only ("Same as phone" removed). Dark tokens are unchanged.
- **One font, DM Sans, replaces Manrope + Geist.** The references use geometric sans faces (Poppins, DM Sans, Roboto); DM Sans matches that feel, has tabular figures and an optical-size axis for small labels, and one family is lighter on mobile data.
- **Radii from the references:** buttons and inputs 8px, cards 12px, sheets and the sign-in card 16px. Shadows softened. Sign-in fields 46px (the reference's 45px, rounded up to the touch minimum).
- **Input border `control` token `#8792A8` (3.1:1)**, lighter than before but still meeting the 3:1 rule for controls; the reference's `#DADADA` (1.4:1) would fail it.
- **Shell:** a white sidebar from 992px (not 768px; tablets get the bottom bar, which suits a hand-held tablet), grouped as Menu / Classes and learners / Marks and SBA / School / Account. **One menu source (`App\Support\Navigation`)** draws the sidebar, the bottom bar and the More sheet, so nothing is listed twice.
- **Bottom bar:** Today, Attendance, Assessments, Planner, More (the same five as before; Learners takes the Assessments slot for users who can't assess). **More opens a sheet**; the `/more` page stays for phones without JavaScript.
- **Top bar:** the section title (the active menu item), reminders with a count, and the account menu (avatar, name, chevron) with Settings, Change password and Sign out. **"Profile" is the Settings page** (there is no separate profile page yet); logged in `docs/IDEAS.md` as a later item if teachers ask for one.
- **Flash messages are toasts** (top-right on desktops, top on phones). Success and info fade after 4 seconds; warnings and errors stay until closed. Save errors stay inline in the form.
- **Page header:** the main action sits on the right on larger screens and comes first, full width, on phones; `compact-actions` keeps secondary header buttons side by side on phones (used on the register, whose main action, Save, is at the bottom).
- **Today is a dashboard:** four number cards (present today, scans to check, SBA gaps, tasks due) from a new `App\Support\Today\TodayStats`; the lesson card; "Get started" as a progress card ("2 of 4 done", a bar, the next step as a button, done steps ticked, never crossed out); "Waiting for you" with an action button on each row; "Attendance this week" (this week against last, Monday to Friday, with an insight title and a table); quick actions on desktops (hidden while getting started). "Present today" counts the registers the teacher keeps (class teacher, or owner in teacher mode).
- **Charts:** Chart.js 4 through one helper (`resources/js/shared/charts.js`), loaded only on pages with a chart, coloured from the tokens, styled like the teacher reference. Charts reload with the new colours if the theme is switched.
- **Sign-in pages** use a new auth layout from the sign-in reference: on desktops a white card with the form on the left and a light-blue brand side on the right (the promise, three benefits and a CSS picture of a circle behind frosted glass showing a register); on phones a white page with the small picture on top. The sign-in heading is "Welcome back" (the page title stays "Sign in"). Sign-up shows a three-step bar.
- **`/` is public now:** guests get the landing page, signed-in teachers get Today, the super admin the console. `docs/PERMISSIONS.md` updated. The landing hero follows the landing reference: a blue band, "90%" underlined by hand, a white "Start free" button, and a preview built from the app's own components (not a screenshot). The rest of the landing page (how it works, time saved, questions) is Sprint D2; links to those sections are left out until they exist.
- **Learners list** is a table on larger screens and cards on phones, with the filters side by side in one card. **Register** is one column (max 46rem), runs edge to edge on phones, with a solid sticky count bar and "All present" on phones ("Everyone present" on larger screens).
- **QA logins** are read from `.env` (`TEOS_QA_TEACHER_*`, `TEOS_QA_ADMIN_*`) by `scripts/qa-env.mjs`; never printed or saved. `scripts/compose.mjs` builds the side-by-side comparison images.

### Sprint D2 — Public website (2026-09-26)
- **Landing page sections, each a different layout** (as the taste skill asks): the blue hero; "What TEOS does" as a bento of four cells, each with a small piece of the real screen built from app components (no fake screenshots, no stock photos); "How it works" as three joined steps; "Time back in your week" as a split with three number cards; questions as an open two-column list (no accordion to tap through); a blue closing band. Hero primary button "Start free", secondary "Try the demo".
- **Time saved numbers are labelled "Example numbers"** with a note that real numbers come after the pilot: 1 h 20 min registers, 2 h mark lists, 1 h 30 min SBA a week. They are illustrative, not measured.
- **FAQ answers on cost and privacy are careful:** cost says "start free, a small amount per term by M-Pesa, prices shown before you pay" (no price, since money is Kelvoh's decision); privacy repeats the product rules (school's behalf, never sold, scans deleted).
- **The 3D hero:** paper sheets drifting at the edges of the blue hero (three.js, colours from the tokens, 55% opacity, kept away from the headline). Loaded as its own file after the page is idle, and only with WebGL, no reduced motion, no data saver, a 4G connection, at least 2 GB of memory and 4 cores, and 3D touches on in Settings. It pauses off screen and when the tab is hidden. Only the three.js parts used are bundled: 527 KB, 131 KB gzipped; the page is complete without it.
- **Guest demo = four screens with fixed sample data** (`App\Support\Site\GuestDemo`: a made-up teacher, "Sample Junior School", common Kenyan names), never the database. Tapping works (register counts, rubric levels) but nothing posts: there are no form tokens or POST forms, and every Save opens a sign-up sheet (a link to /signup without JavaScript). Pages are cacheable for an hour (`Cache-Control: public, max-age=3600`). Signed-in users can open it too. The demo's own nav: Today, Register, Rubric, Progress.
- **Demo banner text** avoids a dash: "You are viewing a demo with sample data. Start free to use TEOS with your own classes."
- **Contact form:** name, phone (must be a Kenyan number), email and school optional, message (10-2,000 characters). A hidden honeypot field (`website`) quietly drops bots; 5 messages per hour per network (`throttle:contact`, `teos.contact.per_hour`). Saved in a new `contact_messages` table (platform-wide, not school-owned; `fillable` empty, filled only by `SaveContactMessage`) and emailed as plain text to `TEOS_CONTACT_EMAIL` when set; a mail failure never loses the message. Phone and WhatsApp numbers come from `.env` and show "PLACEHOLDER" until set.
- **Admin Messages screen** (`/admin/messages`, `admin.console` permission): newest first, unread first-class (tinted, "New"), an Unread filter, opening marks read, and call / WhatsApp / email buttons. The menu shows the unread count. The count is 0 (not an error) until the `contact_messages` migration has been run.
- **`teos:demo-data` adds four DEMO contact messages** (two unread) on any run, once, removed by `--remove`.
- **Terms and Privacy use the public layout** (header, footer, a readable card) for everyone, signed in or not; the DRAFT banner stays.
- **Error pages** each get an icon (403 lock, 404 search, 419 timer, 429 hourglass, 500 warning), a "Go to home" and a "Go back" button, and a new **503 maintenance page** ("Back in a few minutes; nothing you saved is lost").
- **SEO:** each public page has its own title and description, Open Graph and Twitter card tags, a canonical link, and a share image (`public/og-image.jpg`, 1200 x 630, 64 KB, built from the tokens by `scripts/build-og-image.mjs`); `/sitemap.xml` lists the public pages. `robots.txt` still allows everything.
- **Public pages load `public.scss` (3 KB gzipped) on top of the app CSS**; the app never loads it.
- **Website nav:** What it does, Demo, About, Contact (a menu on phones), Sign in and Start free; signed-in visitors see "Open TEOS" instead. Footer: Product (What it does, How it works, Demo, Sign in) and Company (About, Contact, Privacy, Terms).
- **"Profile" link and login history / audit log screens are not in this phase:** the brief lists login history and audit log among super admin screens to redesign, but they don't exist yet (Sprint 3.0 builds the audit log review screen). Not added here, to keep the phase to design.

### Sprint D3 — Teacher app (2026-09-26)
- **Every page uses the shared page header** (back link, title, one line of context, main action on the right or first on phones). 56 views were converted by a one-off script (`scripts/convert-headers.py`) and checked by screenshot; the rest by hand.
- **Section tabs** (Today / Week / Set, Tasks / Week, Enter / Results / Change, grade tabs) use the quiet segmented tabs instead of button groups. Wide tables scroll in their own keyboard-reachable box with a sticky header and name column.
- **Attendance:** a card per class (Mark / Open register, Totals, Print). **Totals** gets the brief's two charts early (from D5): attendance by day over the period (line, with the lowest day named) and who is absent most (horizontal bars), both with the numbers as text too.
- **Register on phones runs edge to edge** so names get room; the count bar is solid and sticky; "All present" on phones, "Everyone present" on larger screens; Save stays in thumb reach.
- **Rubric grid on desktops:** entry for one sub-strand on the left, the whole class across every sub-strand on the right (the current sub-strand tinted). The controller now also sends every level entered for that grid (one extra query, display only).
- **Results:** number cards, a level-spread bar (the brief's "stacked bar", drawn in CSS with the counts written beside it, no chart library needed), level chips in the table.
- **Scan review (where teachers decide whether to trust the AI):** a summary on top of every review (rows read, to check, will be saved, updating as rows are ticked) and a colour key in words (amber: TEOS was not sure; red: needs a fix; grey: skipped). Rows with a doubtful box get an amber edge.
- **SBA tracker:** a card per class and learning area with a completion bar ("33 of 45 learners have every score").
- **Learner progress:** attendance as a bar, strand levels as chips, and per learning area a marks-over-time line with the level bands shaded behind it (bands from the school's marks-to-level mapping). The printed record keeps plain tables.
- **Planner:** "Add task" opens a bottom sheet (`?add=1` opens it without JavaScript); tasks grouped under small labels; the tick is an icon. **Timetable today** reads like a day planner (times left, lessons right, the lesson on now in blue, breaks as dashed separators).
- **Forms with fields on narrow pages sit on a white card** automatically (CSS `:has()`), except forms that already hold cards or rows.
- **More page** lists everything as grouped rows with icons (the same list as the More sheet). **Reminders:** unread ones are tinted with a blue dot; settings is a header button.
- **"What I teach"** is a card per class with a Remove button per learning area; **Classes** is a table (cards on phones).
- **Print pages** scroll sideways on a phone screen; paper still prints the whole A4 sheet.
- **Blade `@php(...)` one-liners in files that also use `@php ... @endphp` blocks were changed to blocks**: Blade can mis-compile the mix (it broke the planner once).

### Sprint D4 — School admin and super admin screens (2026-09-26)
- **Console home follows the admin reference:** number cards for the platform numbers, then four charts from the brief (teachers and schools joining, teachers active each week, AI cost per week in US$, scan correction rate), each with an insight line and a table, then "Needs your attention" and new schools. The eight weeks of numbers come from a new `App\Actions\Admin\PlatformTrends` (one small query per series, grouped in PHP so MySQL and SQLite behave the same). "Active" means a teacher signed in that week (audit log `user.login`).
- **AI cost shows in US$**, as the AI calls are logged (millionths of a dollar); converting to shillings needs a rate Kelvoh chooses.
- **Schools list** is a filter card (search, county, status side by side on desktops) and a table (cards on phones). **A school's page** is grouped into cards: facts and setup first, then teachers (with "Sign in as"), join requests, claims and possible duplicates, then plan and status. On desktops the lists sit left and facts and actions right. Suspending is an outline red button; unsuspending stays green.
- **Scan accuracy** is a table (cards on phones) with the corrected share as a number and a small bar (amber from 10%).
- **Older detail pages** (claim, merge, suspend, support sign-in, calendar and deadline forms) get the card look through the shared `.teos-section` and form-card styles rather than one by one.
- **School admin screens** (teachers asking to join, claim, school day, levels and positions) use the same page header, cards and forms as the teacher app; they need nothing of their own.
- **Login history and the audit log screen don't exist yet** (Sprint 3.0), so there is nothing to redesign; they will follow `docs/DESIGN.md` when built.
- **Chart labels stay flat**; on narrow phones some are skipped instead of tilted.

### Sprint D5 — Charts and the Today 3D element (2026-09-26)
- **"Who needs help" gets a strand chart:** horizontal bars of learners below the chosen level per strand, with a one-line insight (the strand needing most help). The strand list under it is the table alternative: each strand opens to show the learners and their levels. Falling results sit beside it on desktops.
- **Today's attendance ring** is a CSS conic ring in place of the card icon (no chart library for one number). The number beside it says the same, so the ring is hidden from screen readers.
- **"This week so far"** (Today, beside the list): registers marked each school day against the teacher's classes, plus planner tasks due this week that are done. Flat CSS bars always render; on capable devices with 3D touches on, three.js draws the same bars as blocks that rise once (700 ms) and then stay still (450 ms after D6). It uses an orthographic camera so the blocks line up with the day labels. It is the same gate as the landing page (reduced motion, data saver, slow connection, low memory and Settings all turn it off) and loads after the page is idle.
- **The 3D gate and three.js parts moved to `resources/js/shared/`**, since two features now use them.
- **Today's numbers now count registers correctly on SQLite:** the date range ends at the end of the day. SQLite stores dates with a time, so "today" alone missed them. MySQL behaved already; the index is still used.
- **Vertical chart bars are wider** (flex, up to 18px) so the week chart reads at desktop sizes; horizontal bars stay 12px.

### Sprint D6 — Motion polish (2026-09-26)
Audited with the improve-animations and find-animation-opportunities skills (Emil Kowalski's rules). The motion was mostly right already: custom ease-out, drawer and ease-in-out tokens, press scales, toasts and sheets entering through `@starting-style`, no `transition: all`, no `scale(0)`, and an instant register by design. Changes:
- **Reduced motion is gentler, not off:** fades stay (120–160 ms) while slides, pops and growth are removed (toasts, menus, sheets, the retry banner, level bars). Before, every duration was 0.
- **The account menu opens with a transition** (`@starting-style`, 160 ms, from its top-right corner) instead of a keyframe, so a quick open and close reverses smoothly.
- **Sections that open on demand grow open** (strand learners, "view as table", done tasks): height and opacity over 220 ms using `::details-content`. Browsers without it open them at once.
- **Today's attendance ring fills once** as the page appears (480 ms). It uses a registered `@property`; without it the ring is just filled.
- **The week blocks rise in 450 ms** (was 700 ms), because Today opens many times a day.
- **The website's link-arrow nudge only runs where hover is real** (`hover: hover` and a fine pointer), so a tap on a phone doesn't leave it stuck.
- **Considered and not done:** staggered entrances on Today, because the screen opens tens of times a day. Motion on the attendance register, because repeated fast taps stay instant. Chart draw-in, because teachers are reading the numbers. Moving the other toasts smoothly when one leaves: they jump up one slot. That is rare, and fixing it needs JS measuring, so it goes in `docs/IDEAS.md`.
- The review-animations skill can only be started by you (`/review-animations`); the audit above used the other two.

### Sprint D7 — Quality pass (2026-09-26)
- **Two contrast fixes from the axe sweep:** the group labels on the More page now use the muted grey; the subtle grey failed on the page background. Unread reminders, unread notification rows, the rubric grid's current column and the attendance ring's track now use the theme-aware soft blue; the fixed light shade turned light-on-light in dark mode.
- **Removed Bootstrap's button-group CSS**, which no screen uses.
- **No colour literals remain** in Sass, JS or views; the favicon is generated from the tokens.
- **Figma "TEOS — Design v1"** was created in Kelvoh's Figma drafts but is still empty. Capturing pages into it needs Figma's capture script, and the project's no-CDN rule keeps that script out of the layout. Injecting it at runtime from a script needs Kelvoh's go-ahead.
- **Before/after:** the "after" screenshots are in `storage/app/qa/final` (landing, Today, register, rubric grid at 360 and 1280). No "before" render was made in D7. The D1 checkpoint compare images are the side-by-side record.

### Phase D polish — sidebar, Today, corners and green (2026-09-27, branch `phase-d-polish`)
**Sidebar**
- **Main list (no label):** Today, Attendance, Assessments, Timetable, Planner, Learners, in that order.
  - Assessments' sub-items (All assessments, SBA tracker, Progress) show only inside the section.
  - The sub-item is called "Progress", as asked. Its page keeps its title, "Who needs help".
- **No "KNEC export" sub-item.** There is no page of its own for it: the KNEC export and keying sheet live on each SBA subject page, which the SBA tracker opens. A KNEC export page is in `docs/IDEAS.md`.
- **School setup:** Classes, Teaching, Curriculum, **and School day.** Teachers manage their own school day too, and it is setup, not daily work.
- **Admin group:**
  - School admins get "Teachers asking to join".
  - The super admin gets SBA deadlines, Curriculum and Scan accuracy. The super admin's main list is Home, Schools, Claims, Messages and Calendar.
- **Items moved out of the sidebar:**
  - My scans: now a top-bar button next to the bell, with a count of scans waiting for review.
  - Reminders: already the bell.
  - Levels and positions: reached from the link on the Assessments page (it counts as inside Assessments).
  - Claim your school and Join your school: moved to the profile menu and the More sheet's Account group.
  - Settings: pinned at the bottom.
  - Change password: stays in the profile menu.
- **Remembering open groups and Collapse:**
  - Kept in a plain cookie, `teos_nav`, holding "<user id>:<flags>", read by the server so the sidebar is right from the first paint (no flash).
  - The user id means teachers sharing one computer don't get each other's choices.
  - No database column is needed.
- **Tablets (768–991px):** the sidebar becomes the icon rail and replaces the bottom bar. It is the same menu in the same order, with labels as tooltips; the groups show as icons between thin lines.
- **Link height:** sidebar links are 40px tall on tablets and desktops (mouse and trackpad), so the whole menu fits 1280×720. Phones keep 44px in the More sheet.
- **Group open and close:** 160ms (height and fade), instant under reduced motion.

**Today**
- **Header:** the page title is a hidden heading ("Today") for screen readers; on screen there is only the date and term line, plus a normal-size Take attendance button (no longer full width on phones).
- **Present today:**
  - It shows the rate, the learners and registers, and bars for the last five school days (Monday to Friday, today's in blue).
  - Its trend is the average of those days against the five school days before, in points.
  - Days with no register (holidays, weekends) are left out, and there is no trend unless both sides have data.
- **Small cards' history:**
  - It comes from a new `daily_stats` table (one row per teacher per day, written when Today opens, updated later the same day).
  - The trend compares with the last saved day ("since yesterday", or "since Thu").
  - The history can't be rebuilt for SBA gaps, and a trend is never guessed, so without an earlier row there is no sparkline and no trend.
  - Before the migration is run, Today works with no trends.
- **Sparklines** are inline SVG, not Chart.js. With the week chart gone, Today no longer loads Chart.js at all.
- **Waiting for you, button colours:** Review = solid blue with a solid blue icon tile; Open (tasks) = light blue with a light blue tile (the tasks tile was amber); See gaps = soft red; Mark (an unmarked register, not in the request) = soft amber, matching its amber tile.
- **Icon tiles:** Present today is green; a small card's tile turns green when its number is 0.
- **Removed:** the "This week so far" card with its 3D bars and task count, and the "Attendance this week" chart.
  - **The Today 3D element is removed.**
  - The 3D setting in Settings now only affects the website's landing page, and its help text says so.
  - `week-scene.js` is deleted, and the three.js helpers moved back into `features/site/`.
- **Guest demo Today and UI kit:** both use the same bento with fixed sample numbers and trends.

**Corners and green (whole app)**
- **Radius tokens:**

  | Token | Before | Now | Used for |
  |---|---|---|---|
  | `sm` | 6px | 4px | Cells, bars, tooltips |
  | `md` | 8px | 6px | Buttons, inputs, menu items |
  | `lg` | 12px | 8px | Cards, toasts, menus |
  | `xl` | 16px | 12px | Sheets, modals, the sign-in card |

  - Bootstrap's own radius variables match.
  - Large buttons use 6px.
  - The website's bento cells and closing banner use the card radius (8px).
  - Fully round stays only for small pills.
- **Green tokens:** `green` #4ADE80, `green-soft` #EAF8EF and `green-strong` #15803D (dark theme: #4ADE80, #10301F and #4ADE80). `success-soft` now equals `green-soft`, and success text stays #166534.
- **Where green is used:**
  - positive trend chips;
  - complete progress bars (the SBA tracker and setup checklist when finished);
  - icon tiles for Present today, a zero count and every third quick action;
  - "Schools" in the console's joining chart, with the matching legend dot;
  - `btn-soft-success`.
  - Never as text on white.
- **New QA scripts:** `scripts/qa-viewport.mjs` (one exact viewport) and `scripts/qa-nav.mjs` (checks the sidebar's scrollbar, fit, active item and scan badge at 1280×720 and 1440×900).

### Attendance redesign — registers like the paper book (2026-09-27, branch `phase-d-attendance-register`)
**How registers work**
- **A register** is a class plus one learning area (`attendance_books`), or no learning area for the class teacher's **Class register**.
  - The row is made on the register's first save, so every class and learning area a teacher teaches has a register from the start.
  - Each marked day is still an `attendance_registers` row, now linked to its register. Marks and the change history are unchanged.
- **Who keeps which register:**
  - A learning area's register: the teacher of that learning area in that class (the teaching assignment).
  - The Class register: the class teacher, or the class's owner when there is none.
  - School admins can open every register. In teacher mode the owner can open every register of their own classes.
  - Other teachers of the class can no longer open the Class register, and nobody else can open a colleague's learning-area register.
- **Moving the old records** is a separate, re-runnable command (`php artisan teos:attendance-books`, with `--check` to count first), not part of the migration. Per CLAUDE.md, backfills are manual steps.
  - Every old daily register becomes a day of its class's Class register.
  - Making `attendance_book_id` required waits for a later migration, after you confirm.
- **Only Class registers count** for Today's attendance card, the "register not marked" reminder and item, and the attendance on a learner's progress record. Otherwise a learner would be counted once per lesson.
  - Learning-area registers have their own totals and print.
  - Reminding subject teachers per lesson (from the timetable) is in `docs/IDEAS.md`.

**The register page and grid**
- **Rows are in admission-number order**, with numbers of different lengths in number order (99 before 100). The rest of the app still lists learners by name.
- **Week numbering:**
  - Week 1 is the week the term starts in.
  - With no calendar loaded, it is the week of 1 January.
  - On holiday, the grid shows the last term that started this year.
- **Blocks and totals:**
  - The grid shows four weeks at a time (1–4, 5–8…), opening on the block with today in it.
  - "Back to this week" appears only when you are on another block.
  - TOTAL counts days present *or late* (both were in school); excused doesn't count.
  - A week with nothing marked has no total.
  - The bottom row counts learners present or late each day.
- **Marking a past day that was never marked:** you open that day for marking (the same absent-list panel, "Marking Wednesday 23 September").
- **Correcting a cell** is only for days already marked; each change is recorded with who and when, as before.
- **"Everyone is present"** is a second small form on the page, so it saves with nothing on the list. The safe form now touches only its own buttons (`form.elements`), so the two buttons don't both show "Saving…".
- **Print / Download PDF** uses the browser's "Save as PDF" on an A4 landscape page. Making PDFs on the server would need a new package.
- **REG NO** is the teacher's TSC number from their profile, blank when not set. For a learning-area register the teacher is the one who teaches it; for the Class register it is the class teacher.

**Everywhere else**
- **Paper-register scans** now ask "Which register?" (the teacher's registers). The scan remembers the class and learning area.
- **The public demo register and the landing page's preview** now show the absent-list way of marking. The landing copy no longer says "one-tap".
- **Demo data:**
  - Each demo teacher gets a Class register for their first class and one register per class and learning area they teach.
  - Every school day this term is marked, except a few past days left unmarked, with absences, lates and excused.
  - One learner is absent three days running, two corrections are recorded, and today is left unmarked.

**Checking it**
- **QA clock:** a new local-only `TEOS_QA_NOW` setting runs the app as if it were that moment, so a school-day screen can be checked on a weekend. It is ignored unless `APP_ENV=local`.
- **Throwaway database for screenshots:** the Playwright checks and screenshots ran on a throwaway SQLite database in my scratch folder, migrated and filled with demo data, on a second local server. Your MySQL was not touched.
- **`scripts/qa.mjs --as=teacher`** signs in for pages given as plain paths.
- **Reference image:** `docs/design-references/attendance-register.png` isn't in the repo, so the layout follows the written description of the paper register.


## Phase K — KNEC documents and the SBA tracker rebuilt (Claude, 2026-09-27, branch `phase-k-knec-sba`)

Built on the two official documents in `docs/knec/`: the KNEC CBA Framework for Early Years Education (2021) and circular KNEC/GEN/TD/CIR/CBA/2024/001 (6 March 2024). The branch starts from `phase-d-attendance-register`, which isn't on master yet.

### Sprint K1 — Every grade, and levels per grade band
- **Scope change (Kelvoh's instruction, 2026-09-27):** TEOS supports PP1, PP2 and Grades 1–9, because most Junior Schools are in comprehensive schools. CLAUDE.md, AGENTS.md and the roadmap's "Scope now" are updated. The public website's copy still says "Junior School teachers"; changing marketing copy was left for Kelvoh.
- **How grades are stored:** PP1 = −1, PP2 = 0, Grade 1–9 = 1–9. The `grade` columns on `school_classes` and `learning_areas` become signed. The grades sort in order and "next grade" is still +1, so PP2 promotes to Grade 1. Existing 7–9 values don't change.
- **A school's grades** are `schools.grades`. Null means Grades 7–9, so existing schools behave as before and nothing needs backfilling.
  - They are changed on a new **Grades** screen (School setup), by the same people who may change the school day.
  - Class and curriculum lists offer only these grades.
  - A grade with classes this year can't be removed.
  - Promotion stops at the school's last grade: its learners are marked as left, as Grade 9's were.
- **A teacher's grades** are the grades of this year's classes they own, are class teacher of or teach in, plus any they tick under "Grades I teach" (`users.grades`). With none of those, they get the school's grades. They decide which KNEC documents and SBA dates the teacher sees.
- **The curriculum template** accepts "PP1", "PP2", "Grade 7" or "7" in the grade column.
- **Levels:** PP1–Grade 6 use the 4-level scale from the framework's section 5.2.3 (printed page 26). The level names now follow its wording (Exceeding / Meeting / Approaching / Below Expectation, Levels 4–1), and "Levels and positions" shows the scale with its source. The PLACEHOLDER label is removed for the scale only: the marks-to-level ranges stay SAMPLE.
- **Grades 7–9 have no 8-level option yet.** You asked for "the school's existing choice (4 or 8 levels)", but TEOS never had an 8-level choice: only EE/ME/AE/BE was built.
  - An 8-level scale (EE1…BE2) is KNEC data I must not invent, so Grades 7–9 keep the 4 levels.
  - The band setting (`config('teos.assessment.bands')`, "school" for Junior School) is ready for an 8-level scale once you give its official descriptors.

### Sprint K2 — KNEC documents library
- **Documents are platform records, not school records.**
  - `knec_documents` holds the PDF on the private disk (`knec-documents/`), served only through TEOS routes.
  - `knec_document_grades` makes "documents for my grades" one indexed query; no grades means every grade.
  - The super admin manages them (new permission `knec-documents.manage`); teachers and school admins read them (`knec-documents.view`).
- **Who sees what:** a teacher sees the documents for the grades they teach (K1's teacher grades), newest by issue date first. Another grade's document, and its PDF, answers 404.
- **"New" badge:** documents added after the teacher's last visit (`users.knec_documents_seen_at`). A first visit counts the last 30 days (`config('teos.knec.new_days')`). The count shows on the "KNEC documents" menu item under Assessments.
- **In-app viewer:** the browser's own PDF viewer in an `<object>`, opened at `#page=N`, from 768px. Phones use "Open full screen" / "Download PDF", since Chrome on Android can't show a PDF inside a page. A bundled viewer (pdf.js) would need a new package (see IDEAS).
- **The first two documents** load with `php artisan teos:knec-documents --load` (`--check` to look first), from the PDFs in `docs/knec/` (now committed). Details are as printed:
  - **The framework:** "Competency Based Assessment Framework for Early Years Education (CBAF-EYE)", KNEC, framework, PP1–Grade 3 (Early Years Education).
    - Its issue date is not printed (only ©2021). I used the PDF's own creation date, **17 June 2021; please confirm**.
  - **The circular:** "Administration of the year 2024 Competency Based Assessments", KNEC/GEN/TD/CIR/CBA/2024/001, 6 March 2024, circular, Grades 3–5.
  - **Source links are left empty:** I don't know the official URLs and didn't guess them.
- **`sba_schedule_entries` replaces `sba_deadlines`.** One row per tool and set of dates, with:
  - the document, section and page it came from;
  - the grade or level as written, and the TEOS grades;
  - the tool type, the learning areas as KNEC names them, and the learner variants;
  - the opening day and the last upload date.

  `sba_deadlines` and `knec_uploads.sba_deadline_id` stay until you confirm; dropping them is a later migration. The old deadline screens, action and model are removed.
- **The 2024 entries follow section 12.0 exactly (9 entries):**
  - 12.2 and 12.3 are split by their two date groups.
  - The SNE levels (12.4, 12.6) have no TEOS grade, so no class gets a card.
  - 12.1 is an integrated assessment with no learning areas.
  - 12.5's "Mathematics and English Activities" is saved as two learning areas, with a note quoting the circular.
  - The circular's "Visually Impairment" is saved as "Visual Impairment".

### Sprint K3 — SBA schedule read from circulars
- **No-learner-data exception (logged, as asked):** KNEC documents may be read by AI even while `TEOS_AI_REAL_DATA_ALLOWED=false`, production included.
  - `AiRequest` has a `learnerData` flag; only the schedule reader sets it to false.
  - The monthly budget still applies, and every call is logged in `ai_calls`: feature `knec.sba_schedule`, no school, the super admin as user.
  - Only the super admin can start it.
- **Two ways to read, one review:**
  - The whole PDF, with a provider that reads PDFs (Claude). The option is disabled otherwise, with the reason shown.
  - Photos or screenshots of the schedule pages, with any provider. You give the first photo's page number. Photos are deleted once read.
  - Readings run as a queued job (`ExtractSbaSchedule`) with the scan retries; the page polls.
- **Page numbers:** a row's page must fall inside the photos sent in that call. When the reader gives the printed page number instead, TEOS uses the photo's page; with one photo per call this is exact.
- **Review on the shared review grid.**
  - Highlighted: what the reader was unsure of, plus what TEOS thinks looks wrong: learner groups read as learning areas, an integrated tool with learning areas (or another tool with none), a page past the end of the document.
  - Red, so the row can't be saved: impossible values.
  - Ticked rows are checked again on save; one bad row saves nothing. Rows already saved from the document are skipped.
  - Manual fallback: "Add an entry" on the SBA schedule screen, also offered when a reading fails or finds nothing.
- **Real check against the circular (QA database, NVIDIA, 2026-09-27; only an NVIDIA key is set).**
  - The configured `llama-3.2-90b-vision` timed out at 180 s.
  - `llama-3.2-11b-vision` read pages 3–4 in 86 s:
    - **Right:** every date.
    - **Wrong:**
      - It merged 12.2's and 12.3's date groups.
      - It gave the wrong tool type for 12.1 and 12.2.
      - It put learner groups in 12.1's learning areas.
      - It split names that contain commas.
      - It listed 2 of 12.7's 9 learning areas.
      - It gave "Section 12" instead of 12.x.
  - After I tightened the instructions, a second run (11 s) read 12.7 fully with the right page, but gave page 3 as a single row.
  - **Conclusion:** the free small model isn't reliable for this table. The review caught every error in these runs, but use Claude (reads the PDF directly) or Gemini for extraction.
  - The automated tests check the review flow with the exact section 12.0 rows.
- **Learning area matching:**
  - Names are compared ignoring case, "&"/"and", punctuation and a trailing "Activities", plus a config alias list (`config('teos.knec.learning_area_aliases')`: CRE/IRE/HRE, Science & Technology, KSL, Maths…).
  - A name that still doesn't match shows once as a banner on the tracker, linking to "Match KNEC's learning areas". There the teacher picks the school's learning area in that grade, or "We don't teach this".
  - The answer is kept per school and grade (`learning_area_links`), shared by colleagues, and moved with a school merge (the kept school's answer wins).

### Sprint K4 — The SBA tracker, following the circular
- **Cards:** one per entry of this year × this year's class × learning area the teacher records results for, when the entry covers the class's grade and one of its KNEC names matches.
  - An integrated entry is one card per class, for the class teacher (or the owner when there is none).
  - Earlier years' entries are a collapsed "Earlier KNEC schedules" list, all "Closed".
- **Statuses, checked in order:**
  1. **Uploaded to KNEC:** marked uploaded.
  2. **Not open yet:** before the opening day (with a countdown).
  3. **Overdue:** after the last upload date.
  4. **Scores in TEOS:** an SBA assessment is linked (x of y scored).
  5. **Open: administer and score:** otherwise.

  The last upload date itself still counts as open. "Scored" means a mark (not absent) or a rubric level in every linked assessment.
- **Linking scores:** "Create the SBA assessment" opens the usual form with the entry attached (`assessments.sba_schedule_entry_id`). An existing SBA assessment of that class and learning area can be linked or unlinked. Changing the type away from SBA drops the link.
- **"Uploaded to KNEC"** is per entry, class and learning area. `knec_uploads.learning_area_id` is now nullable for integrated entries.
- **Circular text on the card:** the CBA portal (https://cba.knec.ac.ke, `config('teos.knec.cba_portal')`), and that the headteacher downloads the tools with the school login in PDF or digital format (sections 2.0 and 4.0). The source is cited "KNEC circular KNEC/GEN/TD/CIR/CBA/2024/001, p.3" and opens the document at that page.
- **Reminders** (the existing "SBA deadlines" setting) go out at 07:00 on the day the tools open, then 14, 7, 3 and 1 days before the last upload date (`config('teos.knec.reminder_days_before')`). Only the card's teacher gets them, and only until it's marked uploaded: "all scored but not uploaded" still counts as work left.
- **Today and filters:**
  - Today's "SBA gaps" counts cards that are open, being scored or overdue.
  - The to-do line appears for such work due within 14 days or overdue, linking to the overdue filter when something is late.
  - The tracker filters by status (with counts) and by grade.
- **Evidence (storage decision):** photos on an SBA assessment, in a new "Evidence" tab, optionally for one learner, with a short note.
  - Same rules as scans: JPEG/PNG/WebP, 5 MB, shrunk to 1600px, turned upright.
  - Stored on the private local disk, `sba-evidence/<school>/`, one `sba_evidence` row each (a teacher record, like assessments).
  - Shown only through TEOS to whoever records results for the assessment; another school gets 404.
  - Never auto-deleted (`teos:prune-scans` leaves them). They go only when the teacher deletes them or the assessment. Up to 60 per assessment.
- **Keying sheet:** the 4-level grades show "4 EE / 3 ME / 2 AE / 1 BE", with a legend citing section 5.2.3. The layout is still PLACEHOLDER.
- **Phones:** a long status chip wraps under the card title instead of squeezing it.

### Sprint K5 — Demo data and checks
- **KNEC data:** `teos:demo-data` loads the two documents and the 2024 entries through the same loader. If you loaded them yourself with `teos:knec-documents --load`, they are reused and kept on `--remove`.
- **Seven DEMO entries**, labelled "DEMO — …", with no document and "Not a KNEC date", dated from today so every status shows for Grades 4, 5 and 7–9:
  - not open yet;
  - open (it also names "DEMO Creative Arts & Sports", which shows the matching banner);
  - being scored ("DEMO SBA 1", with gaps and two DEMO evidence photos);
  - uploaded (the English SBAs);
  - overdue;
  - a Grades 4–5 project (matched through "&" = "and");
  - a Grade 3 integrated assessment.
- **Mwangaza is now comprehensive:** all grades, DEMO primary learning areas, and Grade 3, 4 and 5 East classes. The Grade 3 teacher is class teacher; Grade 4 has an SBA project being scored.
- **`--remove`** also deletes the demo's files (KNEC PDFs, evidence photos).
- **QA and screenshots** ran on a throwaway SQLite database in my scratch folder, on a second local server; your MySQL was not touched. The files written to `storage/app/private` during QA were deleted. Screenshots are in `docs/design-screenshots/phase-k/`.
- **Commits:** the five sprints were built together (routes, permissions and language files are shared), so they are committed as one Phase K commit, not one per sprint.

## Phase F — Forms, records and AI teaching tools (Claude, 2026-09-28, branch `phase-f-forms-ai`)

Brief: `docs/FORMS_AND_AI_BRIEF.md` (saved from Kelvoh's message, since it wasn't in the repo). Before starting, `phase-k-knec-sba` (with the Phase D polish and attendance-register commits) was merged into master at Kelvoh's request, and this branch starts from master.

**The official templates are missing:** `docs/templates/` doesn't exist, so the KJSEA and KPSEA certificates and the TLAR print on TEOS layouts labelled "TEOS template", built from the fields in the brief. The Kenyan coat of arms is never drawn by TEOS. When the files arrive, the super admin uploads them on "Form templates" (below) and they replace the TEOS layout.

**Not included:** the Ministry of Health child clinic card. It is a health record for under-fives, filled by health workers, and TEOS doesn't store children's health data.

### Sprint F1 — Learner record and the forms engine
- **Learner record:** UPI, date of birth, birth certificate number, KNEC assessment number, KPSEA index number, date and grade admitted, date and grade left, plus **parent/guardian name and phone**.
  - The brief says the birth certificate number and parent details already exist; they didn't, so all of these are new optional columns on `learners`.
  - They are edited in a "Learner record" section of the learner form (only people who can edit the learner see it), and are listed in `Learner::SENSITIVE`. The AI drafting in later sprints never reads them.
  - A form that doesn't send them leaves them unchanged.
- **Excel/CSV upload of these fields** is a separate screen ("Upload learner details" on Learners): a template, then a preview, then save.
  - It works for learners already in TEOS, found by admission number; the class-list import is unchanged.
  - A blank cell changes nothing.
  - Dates are accepted as YYYY-MM-DD, day/month/year or Excel date numbers; impossible dates are flagged.
- **Head of institution:** a new `schools.head_name`, set on the Forms page by whoever may change the school day. It is printed on certificates and reports.
- **The forms engine:**
  - `FormCatalog` defines each form's fields. Auto fields come from a named data source (`FormData`); teacher input, tick boxes and AI-drafted text are the other field types.
  - A form document (`form_documents`) is a draft until issued.
  - **Issuing:**
    - Every AI-drafted text must first be approved (or cleared).
    - The auto values are snapshotted.
    - The form gets a number (`KJSEA-2026-0007`) and a date, and is locked.
  - **A correction** is a new version (a draft with the old content) recording who asked and why. Issuing it gives the same number with `-V2` and marks the old version "Superseded"; until then the old version stays issued.
- **Who prepares and who issues** (`FormAccess`):
  - Prepare: the class teacher, the class's owner when it has none, or a claimed school's admin.
  - Issue: a claimed school's admin (head of institution).
  - **In a teacher-mode school there is no school admin in TEOS, so the class's owner issues** (their certificates say "Prepared with TEOS"). Otherwise a teacher working alone could never finish a certificate.
- **Official templates:** TEOS can't turn PDF pages into images without a new package, so the super admin uploads the PDF (kept as the source) and an image of each page.
  - "Detect fields" asks AI for each blank's label and position. A blank template has no learner data, so this runs even in test mode.
  - The mapping screen assigns each field one piece of TEOS data, an entry, an AI text or one tick box, and the template is then switched on.
  - Printing then places each value on the page image.
  - The label is "Official template · source, date" only when a mapped template is switched on; otherwise "TEOS template".
- **Printing:** A4 portrait HTML pages printed with the browser's "Save as PDF", one learner or a whole class in one file. There is no server-side PDF (it would need a new package). Drafts carry "DRAFT — not issued".
- **Menu:** a new collapsed "Records" group (Forms first; the other records follow in F3). The super admin gets "Form templates" under Admin.
- **Suggested ticks** (marked ★, the teacher confirms): results this year at "Meeting Expectation" or better suggest *Critical thinking* and *Learning to learn*. Classroom records extend this in F3.

### Sprint F2 — Official forms
- **KJSEA School Leaving Certificate (Grade 9)** and **KPSEA Transition Leaving Certificate (Grade 6)** share the forms engine:
  - Open the class, then "Prepare for the class" (one draft per learner), "Draft the texts with AI for the class", then finish, approve and issue each learner, and print one learner or the whole class.
  - KPSEA's "Course completed" is a short entry the teacher types; TEOS doesn't guess it.
- **AI drafts** (`DraftFormTexts`, queued, one call per learner):
  - The AI gets only `LearnerFacts`: first name, grade, the overall level in each learning area, the attendance rate and (from F3) the classroom records.
  - It never gets the surname, admission number, UPI, date of birth, assessment numbers or parents; a test checks the request.
  - The instructions: plain and warm, only the facts given, one practical next step, never labels about the learner as a person.
  - A text the teacher already approved is never overwritten. An edited draft loses its "AI draft" mark.
  - Drafting follows `TEOS_AI_REAL_DATA_ALLOWED`: refused in production test mode, and the teacher writes the texts by hand.
- **TLAR:**
  - It fills itself from every teacher's timetable for the class: school, class, year, term, week number (week 1 is the week the term starts, as for registers), dates Monday to Friday, and each lesson's time, learning area and teacher.
  - The class secretary's columns stay blank for writing unless the school switches on "Keep them in TEOS" (the school-day rule). Then the week screen records taught, time in, time out and assignment given, for days up to today and only for timetabled lessons.
  - "Assignment given" also shows Yes when homework was set in TEOS that day (F3).
  - The deputy head's analysis shows lessons scheduled, taught and not taught, the last two only when entries exist.
- **Who keeps the TLAR:** the class teacher (or class owner / school admin), the same people who prepare forms.
- **Menu:** Forms is the entry point; "Teacher Lesson Attendance Register" opens from the Forms list.

### Sprint F3 — Classroom records
- **All four follow the attendance pattern:** open the class, the learners are already listed, record only the exceptions. They sit in the "Records" group after Forms. Who records: teachers of the class (by teaching assignment), its class teacher or owner, and a claimed school's admin (`RecordAccess`).
- **Homework:**
  - Set for a class and learning area you teach (title, set on, due on). Then tick only who didn't submit; everyone else counts as submitted once the homework is checked.
  - Completion rates (per learner and class, this year) count checked homework only.
  - Homework set on a day makes the TLAR's "Assignment given" Yes for that learning area's lesson that day.
- **Behaviour:**
  - Positive is the default. Categories are participation, effort, leadership, kindness, responsibility, respect, punctuality, conduct and other; a national value can be linked.
  - Visible only to the author, the class teacher (the class owner when there is none) and school admins; other teachers see only their own. Only the author or a school admin deletes.
- **Parent log:**
  - Date, parent or guardian (from the learner record when left empty), channel (call, SMS, WhatsApp, meeting, letter), reason, summary, outcome.
  - A follow-up date creates a planner task for the author on that day ("Follow up with Amani's parent: …"; first name only, in their own planner).
  - Same restricted visibility as behaviour.
- **Co-curricular:**
  - The school's clubs, sports, societies and events are school records that every teacher sees. Members are added from one of your classes with a role (member, captain, chairperson, secretary, treasurer, other).
  - Achievements (a member's or the team's) have a level: school, zone, sub-county, county, national.
- **What the forms take from them** (suggestions still need the teacher's tick):
  - Values: each national value on a positive note this year.
  - Competencies:
    - a club or society → communication;
    - a leading role or an achievement → self-efficacy;
    - positive notes: participation → communication; kindness, respect or responsibility → citizenship; leadership → self-efficacy;
    - homework completion of 80% or more (3+ checked) → learning to learn.
  - AI drafts get activity names with roles, achievement levels with the activity, note counts by category, and homework completion. They never get the text of notes or achievement titles (free text may name other people).

### Sprint F4 — CBC rubrics
- **Rubrics are school records**, shared by every teacher of the school:
  - Anyone who records results can build one or save a copy.
  - Only its author, or the school admin, changes or deletes it. In a teacher-mode school every teacher counts as its admin, as for the levels mapping.
  - The starter rubrics are changed by the admin only.
  - Names are unique per school (any case).
- **Three starter rubrics**, added the first time a school opens Rubrics or picks a rubric, all labelled "TEOS template, aligned to the KNEC CBA Framework" and never "official":
  - Oral: criteria from the framework's section 3.5 communication indicators.
  - General CBC: knowledge, application, communication, and a core-competency row.
  - Project: planning, process and collaboration, materials, creativity, product, presentation, reflection.
  - The descriptors are TEOS's own wording on the framework's 4 levels (section 5.2.3).
- **Every criterion needs a descriptor for all four levels.** A criterion can name one core competency (optional). There are at most 12 criteria. To remove one, clear its name. The builder always offers two blank criteria under "Add a criterion", so no script is needed.
- **Scoring with a library rubric is a third scoring type, "criteria":**
  - The assessment has a level per learner per criterion, entered one criterion at a time like sub-strand levels, with that criterion's descriptors one tap away.
  - The overall level is the average of the criteria points (EE 4 … BE 1), as for sub-strands.
  - Once levels are entered, the rubric can't be switched. Changing the rubric keeps its criteria rows in order (the wording updates), and criteria already scored are never deleted.
- **Where criteria levels count:** results, the learner's progress record (the overall level per assessment), the SBA tracker "scored" count, and form suggestions and AI facts (as level points).
  - They don't feed the "who needs help per strand" view, because criteria aren't curriculum strands.
- **AI drafts a rubric from the teacher's task description only**, with no learner data, so it is allowed in test mode. The draft stays "AI draft" and can't score an assessment until a teacher reviews and saves it. A failed draft keeps the rubric with a message, so the teacher can fill it by hand.
- **Printing:**
  - The blank rubric prints on A4 landscape with a tick box per level and a learner name line.
  - The filled version is the class sheet: each learner's level per criterion and overall, then the rubric as the key. It is portrait, one sheet for the class instead of 45 separate pages.

### Sprint F5 — CATs and termly report forms
- **CATs:** a "CATs" page under Assessments with a quick-create preset: class and learning area, marks out of (default 30), date.
  - The name is optional. When blank it becomes "CAT n", counting that class and learning area's CATs this term.
  - A CAT is an ordinary assessment (type CAT, marks), so the marks grid, "Scan it or upload it instead" and the results are the assessment's own.
- **The termly report's learning areas** are those assigned to a teacher in the class, plus any with results this year.
  - Each shows the learner's level for the term (every mark and level averaged as points), the average marks % where marks were used, and a comment of at most 250 characters.
  - An issued report keeps the results it was issued with (`area_results`). A correction works them out again.
- **Who writes and approves what:**
  - Each subject teacher writes and approves the comment for their own learning area, under Assessments → Reports.
  - Opening that page starts any missing report drafts for the class, so subject teachers never wait for the class teacher.
  - The class teacher can also edit any comment, and approves the whole report once every comment (and their own) is approved or empty.
  - Any later change clears that approval.
  - The head issues the report, and only after the class teacher's approval. In teacher mode, the class owner issues, as for the other forms.
- **AI drafts the area comments.** They are positive with one next step, at most 250 characters.
  - A subject teacher's "Draft with AI" asks only for their own area's comments that aren't approved.
  - The class teacher's "Draft the texts with AI for the class" drafts every text not yet approved.
  - Both use first names and levels only (LearnerFacts).
- **Progress** on the class's report list reads "31 of 45 comments approved" (reports × learning areas) plus "reports approved by the class teacher". Each subject teacher sees their own "x of y" per class.
- **Menu:** Assessments gained "CATs" and "Reports" (after Rubrics).

### Sprint F6 — Lesson notes (AI)
- **Choosing the lesson:**
  - The teacher picks one of the class and learning area pairs they teach, the same list as for assessments. The page then reloads with that area's strands and sub-strands in one grouped list.
  - The sub-strand is optional ("the whole learning area") and the topic is typed.
  - The class is kept on the note for reference only.
- **Preferences** (summary or detailed, simple for learners or full for the teacher, examples, activities, questions with answers, short/medium/long) are saved on the teacher (`users.lesson_note_preferences`) every time they generate.
- **How AI builds the notes:**
  - AI answers in a fixed structure: sections (with "from material"), examples, activities, questions and answers.
  - TEOS builds the HTML itself, escaping every text, so no AI-written HTML is ever shown.
  - Sections based on the teacher's material carry "(From your material)", and the note says so.
- **Material:**
  - Up to 4 photos (or PDFs when the AI service reads PDFs, as with mark lists), 10 MB each, on the private disk.
  - Deleted after 7 days by `teos:prune-teaching-materials` (daily), so "Generate again" can use it for a week.
  - When the AI service reads one page per call, only the first page is sent, so the notes don't come back split in pieces.
- **Editing:**
  - A small rich-text editor (bold, italic, heading, bullet and numbered lists) on a contenteditable area. Without JavaScript it is a plain text box.
  - The server keeps only p, h2, h3, lists, bold, italic, underline, line breaks and blockquote, without attributes. The HTML is cleaned again when shown.
  - "AI-drafted" lasts until the teacher saves a change to the text or topic. Only sharing or saving unchanged keeps the mark.
- **Sharing:**
  - Notes are private to the teacher.
  - "Share with colleagues at my school" lets the school's teachers read and print a finished note, in a "Shared by colleagues" tab. Only the author changes, deletes or generates it again.
- **"Generate again"** with other preferences creates new notes, so nothing the teacher edited is overwritten.
- **Output:** printing is the browser's "Save as PDF" on A4, as for forms. No PDF package was added.
- **Menu:** the main menu gained "Lesson notes" after Planner, with a new book icon in the local sprite.

### Sprint F7 — Student performance tracker
- **An exam analysis belongs to one class and learning area the teacher records results for.**
  - Its totals live in an ordinary assessment (type exam, marks). That assessment is made when the questions are confirmed, out of the total marks rounded up.
  - So results, progress, reports and the SBA tracker all see the exam.
  - Deleting the analysis keeps that assessment and its totals.
- **Reading the paper:**
  - AI reads the paper photos (and the marking scheme, optional; PDFs only with a PDF-reading AI service) into questions: number, marks, what it asks, and a sub-strand chosen from the teacher's curriculum list. Unknown sub-strand ids are dropped.
  - An exam paper holds no learner data, so this works in test mode.
  - Without photos, or when reading fails, the teacher types the questions: 10 blank rows, or 3 extra.
  - Marks are whole or half marks, at most 60 questions.
  - The photos are deleted as soon as the questions are confirmed, and after 7 days at most (`teos:prune-teaching-materials`, which replaces the lesson-notes-only prune command).
- **Marks:**
  - Marks per question are entered in a grid where the name column stays in view while it scrolls sideways.
  - Each learner's total is written to the exam's assessment through SaveResults, so it is checked like any mark.
  - "Totals only" uses the assessment's own marks page, which already has typing, Excel/CSV upload and scan-to-fill. There is no per-question Excel import for now.
- **Metrics, all computed by TEOS:**
  - Mean, median, highest and lowest as % of the exam's marks. Levels use the school's mapping (SAMPLE until set).
  - Facility of a question is the average score on it as % of its marks. A strand's performance is the marks scored on its questions as % of the marks possible (learners with marks per question).
  - Comparison is against the class's last 3 marked assessments in the learning area before the exam (class mean %).
  - Below threshold uses a teacher-set %, default 50 (config).
- **Insights:**
  - AI gets only those numbers plus learner codes (L01… in class-list order) with each code's % per strand. It never gets names, admission numbers or other fields.
  - Codes are mapped back to names on screen and on paper only. Codes AI invents are dropped.
  - Because they are learner results (even when coded), insights follow TEOS_AI_REAL_DATA_ALLOWED and are refused in production test mode.
  - Insights are marked AI-drafted.
- **Report:**
  - Stat cards, the level spread, a questions chart and a strands chart (the shared chart theme, each with a table view), earlier assessments, learners below the threshold (linked to their progress) and insights.
  - Printable on A4.
  - The learner's progress record links an exam's marks row to its analysis.
- **Menu:** Assessments gained "Performance tracker" first among the new sub-items, then Rubrics, CATs and Reports, as the brief orders them.

### Demo data fix (after Phase F, 2026-09-27)
- **What "demo activity" is.** Rows that TEOS or the demo teachers wrote while the demo was used are removed with the demo, before the demo rows themselves: terms accepted, sign-in logs, Today's daily numbers, register books and registers marked on demo classes. A row counts as demo activity when it belongs to a demo school or a demo teacher and none of its user columns names a real user. Found by reading the schema's foreign keys, so new tables are covered without a list.
- **Real users' rows are never touched.** A demo row one of them still uses (for example a real account that joined a demo school) is kept. `--fresh`/`--remove` now print a table of each kept demo row and the real rows that use it.
- **Completion marks replace "has any rows".** A step (the standalone schools, each teacher, each school's DEMO curriculum, the KNEC documents) counts as done only when it finished. Kept rows no longer make the command think the demo is already there. Demo data made before this change counts as done when a step has 15 or more rows.
- **Kept rows are reused.**
  - A kept demo school (same name) is reused.
  - A kept demo teacher keeps their phone and gets the new password.
  - A kept DEMO learning area gets its strands back.
  - Demo phones are fixed again (+2547008000**01**... in the same order), skipping any number a real account uses.
- **Weekends and holidays.**
  - On a day without a register (the weekend, a holiday in term), Today lists the most recent school day's unmarked class register ("register for Friday 25 Sep not marked yet"). This applies to all users, not only the demo, because it is real work left.
  - In the holidays it lists none.
- **Weekend note.** On a day without lessons, Today shows "No lessons today: it's the weekend." (or "no school") where the lesson card would be.
- **Demo dates.**
  - The demo leaves the most recent school day's class register unmarked when today isn't a school day. On a school day, today's own register is the one waiting.
  - Demo assessments, the exam and homework fall on school days (a weekend date moves to the Friday before).
  - Tasks keep their overdue, today and upcoming dates.
- **SBA tracker "Past years".** A "This year / Past years" toggle (`?view=past`) replaces the collapsed history. Past years lists earlier years' schedules (such as the 2024 circular) grouped by year. The toggle shows whenever any past-year schedule exists. Past years starts with "Your grades"; "All grades" shows every earlier schedule (KNEC dates, nothing private), so a Junior School teacher can still read the 2024 circular's schedule, which only covers Grades 3–5 and SNE levels.

## SBA tools rebuild — Batch 1: data and checks (2026-09-28)

- **SBA tools are their own platform data** (`sba_tools` → `sba_tool_parts` → `sba_tool_tasks` → `sba_tool_criteria`), not school rubrics. A tool is KNEC's document: never invented, never school-owned, versioned by replacing a draft.
- **Three scoring methods, as KNEC's tools use them:** level bands with a mark range per level (Creative Arts Execution skill: EE 7–8 … BE 1–2), checklists (1 mark per skill observed, with optional level bands for the total, as in the PHE tasks) and points per descriptor (the ICT marking guide).
- **Criteria are numbered straight through the tool** (1–11), matching the score sheet's columns. A repeated criterion number can't be stored, so it stops the save; every other inconsistency is a warning.
- **The checker only reports, never corrects:** sums (criteria → task → part → total), bands (every level once, no gaps or overlaps, top = maximum), range tables (also must start at 0), checklist sums and repeated skill numbers, points, criterion numbering, score sheet columns. The super admin decides.
- **A criterion's lowest band may start at 0 or 1** (Execution skill's BE is "2–1 mark", the sprint checklists' BE is "0–2"): both are how KNEC writes them, so neither is flagged. A range table must start at 0 so every total has a level.
- **SBA levels come only from the tool's own range table** (45–60 EE, 30–44 ME, 15–29 AE, 0–14 BE for Creative Arts Grade 4), never from the school's placeholder level mapping.
- **"Not done" is a flag with 0 marks,** shown as not done rather than as a 0 score.
- **The 4-level scale only.** A tool declaring 8 levels is stored as such, but its bands are checked against the 4 levels until an official 8-level SBA tool exists to model.
- **Test fixture:** the real Creative Arts Grade 4 (2025) tool typed from the PDF (`tests/Fixtures/sba/creative-arts-grade-4-2025.php`). The checker finds exactly one mistake in it: Task 10's checklist numbers two skills "5".
