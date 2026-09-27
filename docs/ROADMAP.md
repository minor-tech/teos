<!-- docs/ROADMAP.md -->
# TEOS — Roadmap

**Promise:** TEOS does 90% of a teacher's paperwork.
**Scope now:** PP1 to Grade 9 (pre-primary, primary and Junior School; schools and teachers choose their grades), teachers only. Website first; the mobile app comes in Phase 5. (Changed 2026-09-27 from Junior School only, see Phase K.)
**Rules:** see `CLAUDE.md`. Work runs one whole phase at a time.

Each sprint lists: **Goal**, **Batches** (the order of work inside the sprint), **Done when**, and **Check with Kelvoh**. For "Check with Kelvoh" items: decide yourself and log it in `docs/DECISIONS.md`, unless it's a blocker type listed in `CLAUDE.md` (credentials, curriculum/KNEC data, money, legal text), in which case use a marked placeholder and list it in the phase summary.

Status: ⬜ not started · 🟡 in progress · ✅ done (with date)

---

## PHASE 0 — Foundation

### ✅ Sprint 0.1 — Project setup (done 2026-09-25)
**Goal:** a clean, fast, mobile-first Laravel project ready for features.

**Batches**
1. Project basics: confirm Laravel 13 / PHP 8.3 / MySQL setup, `.env.example` with every key TEOS will need (documented), `config/teos.php`, Pint, git ignore rules.
2. Frontend: Bootstrap 5 + jQuery bundled with Vite (no CDNs), one shared responsive, mobile-first website layout (360px first), TEOS colours and typography as CSS variables, light/dark support, standard components (buttons, forms, alerts, empty states, loading states), friendly error pages (403, 404, 419, 500).
3. Testing setup: in-memory SQLite, parallel tests, a base test case with helpers, `Model::preventLazyLoading()` outside production.
4. Docs skeleton: `docs/PERMISSIONS.md` (empty table), `docs/IDEAS.md`, `docs/DECISIONS.md` (for decisions Kelvoh makes along the way).

**Done when:** the app runs locally, the layout looks right at 360px, tests pass, no external CDN requests on any page.

**Check with Kelvoh:** brand colours/logo, domain, hosting server, whether Kiswahili is needed for teacher screens now.

---

### ✅ Sprint 0.2 — Security and multi-school core (done 2026-09-25)
**Goal:** every later feature is safe by default.

**Batches**
1. `schools` table (name, county, sub-county, type, status: teacher_mode / claimed / suspended, plan). `BelongsToSchool` trait with global scope and auto-fill of `school_id`.
2. Auth: login by phone number (normalised to one format) or email, password rules, rate limiting, `is_active`, `must_change_password` flow (blocks every page until changed; new password can't equal the phone number).
3. Roles and permissions (Spatie): super-admin, school-admin, teacher (deputy-principal defined now for Phase 4, no screens). `docs/PERMISSIONS.md` filled in. Policies plus route middleware.
4. Route coverage test (fails if any route has no permission rule), login history (user, time, IP, success/fail), basic audit log for key actions.
5. Tests: cross-school access returns 404, request can't set school_id/role/plan, deactivated users are logged out, rate limits work.

**Done when:** all security tests pass and the route coverage test is in place.

**Check with Kelvoh:** how to create the first super admin account safely (not hard-coded), phone number format to standardise on.

---

### ✅ Sprint 0.3 — Teacher-first accounts (done 2026-09-25)
**Goal:** a teacher can start using TEOS alone in under two minutes.

**Batches**
1. Teacher signup: name, phone, password, TSC number (optional), school. Phone verification by OTP.
2. Find or create school: search existing schools by name and county before creating, to avoid duplicates. A new school starts in `teacher_mode`.
3. Join flow: a teacher who picks an existing school joins it. Show "X colleagues from your school use TEOS".
4. Terms and privacy acceptance at signup, including that learner data is held on the school's behalf (stored with version and date).
5. School claim request: a school admin can request to claim a school; it waits for super admin approval (screens in 0.4).

**Done when:** a new teacher can sign up, verify their phone, find or create their school and land on an empty home screen; duplicates are hard to create by accident.

**Check with Kelvoh:** SMS provider and credentials for OTP, SMS cost limits, terms and privacy text (or whether to draft a placeholder for his review).

---

### ✅ Sprint 0.4 — Super admin console (done 2026-09-25; phone checks for Batches 2–7 skipped)
**Goal:** Kelvoh can run the platform without touching the database.

**Batches**
1. Schools list and detail: status, teachers, setup progress, claim requests.
2. Approve or reject school claims (with reason). Approving makes the requester school-admin.
3. Join requests for claimed schools: a teacher asks to join, the school admin approves or declines (added 2026-09-25).
4. Merge duplicate schools (move teachers and data, with a preview before confirming).
5. Support mode: "log in as" a teacher or school admin, visible banner, exit button, every session logged, password/phone changes blocked in support mode.
6. Platform numbers: teachers, schools, active this week, scans used.

**Done when:** every admin task Kelvoh needs is possible from screens, and support sessions are logged.

**Check with Kelvoh:** what he wants to see first on the super admin home.

---

### ✅ Sprint 0.5 — School structure (done 2026-09-25; curriculum is teacher-provided per school, no central source)
**Goal:** the school data every feature depends on.

**Batches**
1. Academic years (single year, e.g. 2026, current flag) and terms (3 per year, dates, current flag) with Kenyan defaults, editable.
2. Grades 7–9, streams, classes (grade + stream + year), class teacher.
3. Learning areas → strands → sub-strands for Junior School, loaded from a source Kelvoh provides, editable per school.
4. Teacher assignments: teacher + learning area + class. A teacher in teacher_mode can create their own classes and assignments.
5. Learners: admission number (unique per school), names (first, middle, last), gender, status (active, transferred, left), class history per year.
6. Setup checklist on the teacher home ("Add your classes → add learners → set your timetable").
7. (Change of plan) Curriculum added by teachers per school: quick add by name, Excel/CSV template upload with preview and confirm, shared with colleagues without duplicates.

**Done when:** a teacher can set up their classes and learning areas in a few minutes, and ~~curriculum data matches Kelvoh's source~~ teachers can add their school's curriculum themselves (decision 2026-09-25: no central source for now).

**Check with Kelvoh:** the curriculum source file for learning areas/strands/sub-strands (never invent it), whether teachers can edit strands or only school admins, which fields are required for learners.

---

## PHASE 1 — The teacher's day

### ✅ Sprint 1.1 — Learners without typing (manual and Excel) (done 2026-09-25)
**Goal:** a class list in TEOS in under a minute.

**Batches**
1. Quick add: type or paste many learners at once (one per line).
2. Excel import: template download, upload, preview with errors highlighted, admission numbers and phones read as text (leading zeros kept), confirm.
3. Move learners between classes; promote a whole class to the next year.

**Done when:** a teacher can load 45 learners from an existing Excel list without retyping.

**Check with Kelvoh:** the Excel formats schools commonly have, so the importer handles them.

---

### ✅ Sprint 1.2 — AI scan pipeline and class list scan (done 2026-09-25; tested with a faked AI until the API key is added)
**Goal:** the reusable "photograph → AI reads → teacher reviews → save" pipeline.

**Batches**
1. AI service (`app/Services/Ai/`): config-driven model, structured JSON output with validation, retries, cost logging per call, scan allowance per teacher.
2. Upload flow: take or pick photos from the phone's browser (several at once), compress in the browser before upload, clear progress and retry on slow connections, images deleted after processing (max 7 days).
3. Reusable review screen: rows read by AI, doubtful values highlighted, unmatched items to resolve, edit inline, confirm to save.
4. First use: scan a printed or handwritten class list into learners.
5. Tests with sample images and mocked AI responses.

**Done when:** a photo of a class list becomes learners after one review, and every AI call's cost is recorded.

**Check with Kelvoh:** Anthropic API key, monthly AI budget and scan allowance per teacher plan, sample photos of real class lists and mark sheets for testing.

---

### ✅ Sprint 1.3 — My timetable (done 2026-09-25)
**Goal:** the teacher's personal timetable in two minutes.

**Batches**
1. School day setup: periods, times, breaks (defaults, editable per school).
2. Quick grid: tap a slot, pick class and learning area. Copy a day to another day.
3. Views: today, week.

**Done when:** a teacher's full week is entered in about two minutes on a phone.

**Check with Kelvoh:** typical Junior School period times to use as defaults.

---

### ✅ Sprint 1.4 — Today screen and reminders (done 2026-09-25)
**Goal:** the teacher opens TEOS and knows what to do.

**Batches**
1. Today screen: current and next lesson, pending items (attendance not marked, scans waiting for review, upcoming deadlines).
2. Reminder engine: one central engine for all reminders (in-app and email now; SMS only if Kelvoh approves the cost; app push notifications added in Phase 5).
3. Reminder settings per teacher: which reminders, how early, quiet hours.

**Done when:** the today screen shows only what matters, and reminders arrive on time without spamming.

**Check with Kelvoh:** which reminders should be on by default, whether SMS reminders are allowed.

---

### ✅ Sprint 1.5 — My planner (done 2026-09-25)
**Goal:** the teacher plans their own work in one place.

**Batches**
1. Tasks: title, due date/time, optional class, done/not done, repeat (daily, weekly).
2. Tasks and reminders appear on the today screen.
3. Week view of tasks alongside the timetable.

**Done when:** a teacher can add a task in under 10 seconds and gets reminded.

**Check with Kelvoh:** whether the planner needs notes/checklists or tasks only.

---

### ✅ Sprint 1.6 — One-tap attendance (done 2026-09-25)
**Goal:** a class register in seconds.

**Batches**
1. Register screen: "mark all present", tap to mark absent/late/excused, save. If the save fails, marks stay on screen with a retry button.
2. Automatic totals: daily, weekly, term, per learner and per class; absence streaks highlighted.
3. Printable register in the format schools use, and export.
4. Optional: scan a paper register through the 1.2 pipeline.

**Done when:** marking a class of 45 takes under 30 seconds and totals need no manual work.

**Check with Kelvoh:** whether attendance is per day or per lesson, and the paper register format to print.

---

## PHASE 2 — Assessment and SBA

### ✅ Sprint 2.1 — Assessments and rubric entry (done 2026-09-26; marks-to-level mapping is a SAMPLE placeholder)
**Goal:** recording results takes minutes, not hours.

**Batches**
1. Create an assessment in seconds: name, type (exam, CAT, SBA, project), learning area, class, term, date, scoring (marks out of X, or rubric levels).
2. Rubric grid: learners down the side, EE/ME/AE/BE per sub-strand, tap to set. Entries never lost on a failed save.
3. Marks grid: keyboard-friendly, rejects marks above "out of". Entries never lost on a failed save.
4. Automatic calculations: totals, averages, levels from marks (mapping configurable), positions, simple class summary.

**Done when:** a teacher records a full class's rubric levels or marks faster than on paper, and never calculates anything by hand.

**Check with Kelvoh:** the marks-to-level mapping to use (with source), whether positions should be shown at all under CBE.

---

### ✅ Sprint 2.2 — Scan to fill (done 2026-09-26; tested on synthetic sheets until real ones arrive)
**Goal:** teachers never type a mark list again.

**Batches**
1. Scan a mark sheet (handwritten or printed) into an assessment via the 1.2 pipeline: match learners by admission number and name, flag doubtful values (e.g. 1/7, 4/9, marks above the maximum).
2. Scan script covers in a batch: one photo per script, read learner and total, fill the list.
3. Upload Excel or PDF mark lists: same match and review flow.
4. Accuracy log: how often teachers correct AI readings, to improve prompts.

**Done when:** a 45-learner mark list is captured with one review in about 2 minutes.

**Check with Kelvoh:** real sample mark sheets and script covers from his school, acceptable error rate before the pilot.

---

### ✅ Sprint 2.3 — SBA tracker (done 2026-09-26; no official KNEC deadlines entered yet)
**Goal:** no more KNEC deadline panic.

**Batches**
1. SBA progress per class and learning area: which learners are missing which scores.
2. KNEC deadlines calendar, published centrally by the super admin so every teacher gets them.
3. Reminders before deadlines ("Grade 8 Integrated Science: 12 learners missing a score").

**Done when:** a teacher can see in one screen what's missing for SBA and gets warned in time.

**Check with Kelvoh:** the current KNEC SBA requirements and deadlines, with the official source.

---

### ✅ Sprint 2.4 — KNEC-ready export (done 2026-09-26; keying sheet layout is a PLACEHOLDER until the KNEC portal screens are checked)
**Goal:** the KNEC portal upload takes minutes.

**Batches**
1. A keying sheet laid out in the same order and format as the KNEC portal screens.
2. Export files where the portal accepts uploads.
3. Mark an SBA as "uploaded to KNEC" with date, so the tracker shows it as done.

**Done when:** keying a class into the KNEC portal from TEOS is faster than from paper.

**Check with Kelvoh:** screenshots of the KNEC portal entry screens and any accepted upload formats.

---

### ✅ Sprint 2.5 — Learner progress view (done 2026-09-26)
**Goal:** the teacher sees who needs help without digging.

**Batches**
1. Per learner: levels per strand and marks over time, attendance summary.
2. Per class: learners below a level in a strand, learners with falling results.
3. Print or export a learner's record.

**Done when:** a teacher can answer "who needs help in this strand?" in one tap.

**Check with Kelvoh:** what teachers most want to see first on a learner's page.

---

## PHASE D — Full redesign (design system, public website)

Brief: `docs/DESIGN_BRIEF.md` (where it disagrees with earlier visual decisions, the brief wins). Functionality from Phases 0–2 stays; every page is redesigned, and the public website, guest demo and admin Messages screen are added. Branch `phase-d-design`. The design system is written down in `docs/DESIGN.md`; every later phase follows it.

### ✅ Sprint D1 — Design audit and system (done 2026-09-26; redone from the Figma references after review)
**Batches**
1. Audit every page (`docs/DESIGN_AUDIT.md`).
2. Tokens (colour, type, spacing, radius, shadow, motion) in one place, self-hosted fonts, one icon set, dark mode with a manual choice in Settings, Bootstrap fully re-themed through Sass.
3. Component library and the UI kit page. **Checkpoint:** UI kit screenshots (light and dark, phone and desktop) approved by Kelvoh.

**Done when:** no colour value exists outside the token file, the UI kit shows every component, axe finds no serious or critical issues on it.

### ✅ Sprint D2 — Public website (done 2026-09-26; contact numbers and admin email are PLACEHOLDER until set)
**Batches**
1. Landing page with a light 3D hero, about, contact (with the admin Messages screen), privacy and terms as documents.
2. Guest demo: Today, Attendance, Rubric grid and Learner progress with fixed sample data, read-only.
3. Auth pages and error pages redesigned; SEO basics (titles, descriptions, Open Graph image, sitemap).

**Done when:** a teacher on a phone can read what TEOS does, try the demo and sign up; nothing in the demo can be saved.

### ✅ Sprint D3 — Teacher app (done 2026-09-26)
Every teacher screen redesigned, starting with Today, then Attendance, Timetable, Planner, Learners, Classes and curriculum, Assessments (rubric grid, marks grid, scan review), SBA, KNEC, progress, reminders and settings.

**Done when:** every teacher screen works at 360px in both themes with no console errors.

### ✅ Sprint D4 — School admin and super admin screens (done 2026-09-26)
Staff, school settings, school day, level ranges; schools, claims, merges, support banner, platform numbers, AI costs, scan accuracy, KNEC calendar, contact messages, login history and audit log.

### ✅ Sprint D5 — Charts and the Today 3D element (done 2026-09-26)
Chart.js with one shared TEOS theme helper and a "view as table" alternative for every chart; the optional Today week-progress 3D visual with a flat fallback.

### ✅ Sprint D6 — Motion polish (done 2026-09-26)
Review and improve animations with the animation skills; fix what they flag.

### ✅ Sprint D7 — Quality pass (done 2026-09-26)
Full Playwright and axe sweep, performance numbers on slow 4G, no leftover colours outside the tokens, Figma export if available, final docs.

---

## PHASE K — KNEC documents and the SBA tracker rebuilt

Built on the official KNEC documents: the CBA Framework for Early Years Education (2021) and circular KNEC/GEN/TD/CIR/CBA/2024/001 (6 March 2024). Branch `phase-k-knec-sba`.

### ✅ Sprint K1 — Every grade, and levels per grade band (done 2026-09-27; Grades 7–9 stay on 4 levels until an 8-level source is given)
**Batches**
1. PP1, PP2 and Grades 1–9; each school chooses its grades, each teacher the grades they teach.
2. Performance levels per grade band: the 4-level scale (framework section 5.2.3) for PP1–Grade 6; the school's choice for Grades 7–9.

**Done when:** a comprehensive school can set up PP1–Grade 9 classes and curriculum, and the 4-level scale shows its source.

### ✅ Sprint K2 — KNEC documents library (done 2026-09-27; source links and the framework date to confirm)
**Batches**
1. The super admin uploads KNEC PDFs with title, issuer, reference, date, type, grades and source link.
2. Teachers see the documents for their grades, newest first, with an in-app viewer, download and a "New" badge.
3. The framework and the 2024 circular loaded as the first documents.

**Done when:** a teacher opens the 2024 circular on their phone from TEOS.

### ✅ Sprint K3 — SBA schedule read from circulars (done 2026-09-27; tested with a faked AI; the free NVIDIA model misreads the table, use Claude or Gemini)
**Batches**
1. "Extract SBA schedule" on a circular: AI reads the schedule table (scanned pages too) into rows with the page they came from.
2. The super admin checks and corrects the rows on the review screen, then saves them as schedule entries linked to the circular.
3. Learning area names matched to each school's own (aliases, and links a teacher sets once).

**Done when:** the 2024 circular's section 12.0 becomes schedule entries after one review.

### ✅ Sprint K4 — The SBA tracker, following the circular (done 2026-09-27; keying sheet layout still PLACEHOLDER)
**Batches**
1. A card per schedule entry, class and learning area: status (not open yet, open, scores in TEOS, uploaded to KNEC, overdue), countdowns, learners missing a score, source link.
2. Reminders when tools open and 14, 7, 3 and 1 days before the last upload date, only to teachers with work left.
3. Evidence photos on SBA assessments; Today's SBA card and the tracker filters use the statuses; the keying sheet shows levels 1–4.

**Done when:** a teacher sees in one screen where each SBA stands and what to do next.

### ✅ Sprint K5 — Demo data and checks (done 2026-09-27)
Demo classes in Grades 3–5, the two KNEC documents, the 2024 entries (closed) and DEMO entries in every status; tests; Playwright at 360 and 1280px; screenshots.

---

## PHASE F — Forms, records and AI teaching tools

Brief: `docs/FORMS_AND_AI_BRIEF.md`. Every form fills itself from data TEOS already has; the teacher adds only what TEOS can't know, and AI drafts the written parts for the teacher to approve. Branch `phase-f-forms-ai`.

### ✅ Sprint F1 — Learner record and the forms engine (done 2026-09-28; the official template files aren't in docs/templates yet: TEOS templates used)
Learner fields (UPI, date of birth, birth certificate number, KNEC assessment number, KPSEA index, admitted/left dates and grades, parent/guardian), sensitive and never sent to AI; the forms engine (auto, teacher input and AI-draft fields; official templates with "Detect fields" and field mapping; A4 print output; issued forms locked with versions); the Forms area.

### ✅ Sprint F2 — Official forms (done 2026-09-28; TEOS templates until the official files are uploaded)
KJSEA School Leaving Certificate (Grade 9), KPSEA Transition Leaving Certificate (Grade 6), TSC Teacher Lesson Attendance Register (TLAR).

### ✅ Sprint F3 — Classroom records (done 2026-09-28)
Homework tracker, behaviour tracking sheet, parent communication log, co-curricular activity tracker.

### ✅ Sprint F4 — CBC rubrics (done 2026-09-28)
Rubric builder (criteria × the 4 KNEC levels), starter rubrics aligned to the KNEC CBA Framework, rubric scoring in assessments, AI-drafted rubrics.

### ✅ Sprint F5 — CATs and termly report forms (done 2026-09-28)
CAT quick-create; the termly report per learner with AI-drafted comments, approvals and bulk class flow.

### ✅ Sprint F6 — Lesson notes (AI) (done 2026-09-28)
Notes generated from the curriculum and uploaded material, edited, saved, printed and shared.

### ✅ Sprint F7 — Student performance tracker (done 2026-09-28)
Exam upload with AI question extraction and strand mapping, per-question marks, metrics calculated by TEOS, AI insights in plain language.

---

## PHASE 3 — Pilot and teacher launch

### ⬜ Sprint 3.0 — Pre-pilot readiness
**Batches**
1. Automated daily backups, with a tested restore procedure written for Kelvoh.
2. Error monitoring and alerts.
3. Audit log review screen for the super admin.
4. Final privacy notice and terms in the app.
5. AI cost dashboard per teacher and school.

**Done when:** a backup has been restored successfully on a test server and errors reach Kelvoh.

**Check with Kelvoh:** hosting details, backup storage location, where error alerts should go.

---

### ⬜ Sprint 3.1 — Pilot tooling and pilot
**Goal:** prove the 90% paperwork promise with real numbers.

**Batches**
1. Time measurement: how long each task takes in TEOS (register, mark list, scan review, SBA check), stored anonymously.
2. Pilot feedback button on every screen.
3. Pilot report screen: minutes per task, scan correction rate, weekly active teachers.
4. Run the pilot at Kelvoh's school (teachers only).

**Done when:** there are before/after numbers per task from real teachers.

**Check with Kelvoh:** how many teachers are in the pilot, and the "before" times measured on paper.

---

### ⬜ Sprint 3.2 — Pilot fixes
Only what the pilot showed. No new features. Ideas go to `docs/IDEAS.md`.

---

### ⬜ Sprint 3.3 — Teacher billing
**Batches**
1. Plans: free trial, teacher plan per term, scan allowance per plan.
2. M-Pesa payment through Kelvoh's existing gateway (TEOS as a downstream app), with receipts.
3. Plan status, expiry reminders, grace period, what happens when a plan expires (read-only, never data loss).

**Done when:** a teacher can pay by M-Pesa and their plan activates automatically.

**Check with Kelvoh:** prices, trial length, gateway integration details (BillRefNumber format, callback URL, credentials).

---

### ⬜ Sprint 3.4 — Staffroom growth
**Batches**
1. Invite a colleague by link or SMS, with the school pre-filled.
2. Show colleagues from the same school using TEOS.
3. Optional referral reward (e.g. free weeks) if Kelvoh wants it.

**Done when:** a teacher can bring a colleague in with two taps.

**Check with Kelvoh:** whether to offer a referral reward and what it is.

---

## PHASE 4 — School timetable generator (school plan)

### ⬜ Sprint 4.1 — Timetable setup
**Batches**
1. School periods and breaks, teachers with maximum loads and unavailable periods.
2. Lesson allocations per learning area per grade (Junior School defaults from Kelvoh's source, editable).
3. Rooms and labs, and which learning areas need them.

**Check with Kelvoh:** official lesson allocations source, deputy-principal access rules.

---

### ⬜ Sprint 4.2 — Generator engine
**Batches**
1. Hard rules: no teacher, class or room in two places at once; required lessons met; loads respected.
2. Soft preferences: spread learning areas across the week, avoid long runs, respect preferred periods.
3. Runs as a queued job with progress shown; results saved as a draft.

**Check with Kelvoh:** engine approach — propose options (e.g. a PHP solver vs a small separate service using a proven constraint solver) with trade-offs, and wait for his choice.

---

### ⬜ Sprint 4.3 — AI timetable assistant
**Batches**
1. Describe constraints in plain words; AI turns them into settings for review.
2. When no timetable satisfies everything, AI explains the conflict and offers options.

---

### ⬜ Sprint 4.4 — Edit and publish
**Batches**
1. Manual adjustments with instant clash checks.
2. Publish: every teacher's personal timetable (Sprint 1.3) updates automatically, with a notification.
3. Print views: whole school, class, teacher, room.

---

### ⬜ Sprint 4.5 — School plan billing
**Batches**
1. School plan through the M-Pesa gateway.
2. When a school subscribes, teacher plans at that school stop billing (with fair handling of time already paid).

**Check with Kelvoh:** school plan price and how to credit teachers' unused time.

---

## PHASE 5 — Mobile app

### ⬜ Sprint 5.1 — API layer
**Batches**
1. Versioned API (Laravel Sanctum tokens) reusing the existing actions/services, with the same permissions and tenancy rules.
2. API tests, including the route coverage test for API routes.

**Check with Kelvoh:** which features go into the first app release.

---

### ⬜ Sprint 5.2 — App core (Flutter)
**Batches**
1. Login, today screen, timetable, planner.
2. App structure following Kelvoh's Flutter conventions (feature folders).

**Check with Kelvoh:** his preferred Flutter state management and folder structure.

---

### ⬜ Sprint 5.3 — Offline in the app
**Batches**
1. Offline attendance and assessment grids stored on the phone.
2. Sync endpoint: idempotent (same entry sent twice is saved once), conflict rule, sync status shown to the teacher.

---

### ⬜ Sprint 5.4 — Native camera scanning
**Batches**
1. In-app camera for mark sheets, script covers and class lists, with edge detection and compression, queued offline until online.

---

### ⬜ Sprint 5.5 — Push notifications and release
**Batches**
1. Push notifications for reminders.
2. Play Store release, then iOS if there is demand.

---

## Parking lot (not being built)

Parent features, TPAD, Schemes of Work integration, principal screen, pathway coach, library, AI marking of answers, report comment drafts, fees, admissions, transport, health and safeguarding, primary and senior school support (after pilot).
