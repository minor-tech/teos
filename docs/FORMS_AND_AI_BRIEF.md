<!-- docs/FORMS_AND_AI_BRIEF.md -->
# TEOS — Phase F: Forms, records and AI teaching tools

Read with `CLAUDE.md`, `docs/ROADMAP.md` and `docs/DESIGN.md`. Add this as **Phase F** in the roadmap, after Phase D and before Phase 3. Run it as one phase per CLAUDE.md: decide yourself, log decisions, stop only at the end.

The theme doesn't change: **every form fills itself from data TEOS already has.** The teacher only adds what TEOS can't know, and AI drafts the written parts for the teacher to approve.

---

## Sources and templates

- Official templates live in `docs/templates/`. Current files (Kelvoh adds more over time):
  - `docs/templates/KJSEA_SCHOOL_LEAVING_CERTIFICATE.pdf` (Grade 9, transition to Senior School)
  - `docs/templates/KPSEA_LEAVING_CERT.pdf` (Grade 6, transition to Junior School)
  - `docs/templates/TLAR.pdf` — TSC Teacher Lesson Attendance Register (Kelvoh downloads it from tsc.go.ke). If the file isn't there yet, build the form from the fields in section F2 and switch to the file when it appears.
- The KNEC framework (`docs/knec/CBA-Age-Based-Regular-Framework.pdf`) is the source for: the 4 performance levels (EE = 4, ME = 3, AE = 2, BE = 1, section 5.2.3), the 7 core competencies and their indicators (section 3.5), the assessment tools list (section 4.2, including rubrics, orals, projects, anecdotal records, portfolios), and the School Year Report requirement (section 5.2.2: qualitative and quantitative information for each learning area).
- National values used on the KJSEA certificate: love, responsibility, respect, unity, peace, patriotism, social justice, integrity.
- Every form shows its template status in the forms list: **"Official template"** (with source and date) or **"TEOS template"**. Never label a TEOS-designed form as official.
- The Kenyan coat of arms appears only where it's part of an uploaded official template. TEOS never redraws or adds it to its own templates.
- **Not included:** the Ministry of Health child clinic card. It's a health record for under-fives filled by health workers; TEOS doesn't store children's health data. Log this.

---

## F1 — Learner record and the forms engine

**Learner fields** (add to learners, all optional unless a form needs them, editable, importable from Excel):
UPI (Unique Personal Identifier), date of birth, birth certificate number (exists), KNEC assessment number, KPSEA index number (Grade 7–9 learners), date admitted, grade admitted, date left, grade left. These are sensitive: visible only to the learner's teachers and school admins; never sent to AI.

**Forms engine:**
- A form = a template + field mapping + output. Field types:
  - **Auto:** filled from TEOS data (school, learner details, class, term, attendance totals, levels, teacher, head of institution).
  - **Teacher input:** ticks, short entries.
  - **AI draft:** written sections drafted from the learner's TEOS records, always shown for review and editing before use.
- Official templates: when a PDF is placed in `docs/templates/` or uploaded by the super admin, "Detect fields" uses AI to find the blanks and labels, then the super admin maps each one to a data field on the review screen. The printed output places data on the official layout.
- Output: print-ready PDF (A4), one learner or a whole class in one file.
- **Issued forms are locked.** Certificates and final reports get an issue number and date and can't be edited after issue; a correction creates a new version and records who and why (the KJSEA certificate itself says it's issued without alteration).
- Forms list in a new **"Forms"** area, filtered to the forms that apply to the teacher's grades and role.

## F2 — Official forms

1. **KJSEA School Leaving Certificate (Grade 9)** — auto: school name, learner full name, UPI, date of birth, assessment number / KPSEA index, year of completion, head of institution's name. Ticks for core competencies demonstrated and values exhibited, pre-suggested from TEOS records (assessment levels, behaviour and co-curricular records) for the teacher to confirm. PCI (Pertinent and Contemporary Issues) comments for Citizenship, Health Education, Life Skills & Values, Social & Economic Issues, and "Participation in co-curricular activities": AI drafts from the behaviour, co-curricular and assessment records. Class teacher prepares; only the head of institution (school admin) can issue. Bulk-prepare for a whole Grade 9 class.
2. **KPSEA Transition Leaving Certificate (Grade 6)** — auto: assessment number, name, date of birth, school, date enrolled and grade enrolled, date left and grade left, course completed. AI drafts: head teacher's report on core competencies achieved, learner's social/behaviour report, participation in Community Service Learning (CSL). Same prepare/issue flow.
3. **TLAR — Teacher Lesson Attendance Register (TSC)** — auto from the timetable: school, class/grade, year, term, week, dates Monday to Friday, each lesson with the teacher's name. The class secretary/monitor columns (time in, time out, assignment given Yes/No) are left for manual entry, or filled by the teacher on a simple weekly screen if the school chooses; the deputy head's analysis section gets automatic totals (lessons scheduled, taught, not taught) when entries exist. Printable weekly.

## F3 — Classroom records (TEOS templates)

All follow the attendance pattern: open the class, the list is already there, record only the exceptions.
1. **Homework tracker** — create homework (learning area, class, title, due date). Mark only who did NOT submit (search and tap), everyone else counts as submitted. Per-learner and class completion rates. Feeds the TLAR "assignment given" column and reports.
2. **Behaviour tracking sheet** — quick entries per learner: positive or concern, category, short note, action taken, linked value (from the national values list) where relevant. Positive entries encouraged in the design. Restricted: visible to the entry's author, the class teacher and school admins only.
3. **Parent communication log** — date, learner, parent/guardian name (from learner record), channel (call, SMS, WhatsApp, meeting, letter), reason, summary, outcome, follow-up date (creates a planner task automatically). Same restricted visibility.
4. **Co-curricular activity tracker** — clubs, sports, societies, events: membership, role (member, captain, secretary…), participation dates, achievements and levels (school, zone, sub-county, county, national). Feeds certificates and reports.

## F4 — CBC rubrics (TEOS templates aligned to the KNEC framework)

- A rubric builder: criteria (rows) × the 4 KNEC levels (columns), with a descriptor in every cell.
- Starter rubrics, editable per school, each marked "TEOS template, aligned to KNEC CBA Framework":
  1. **Oral assessment rubric** — criteria from the framework's communication indicators (section 3.5): expresses self confidently, clarity of speech, tone/voice/pitch, sustains conversation, takes turns, uses gestures appropriately, listens and responds.
  2. **General CBC assessment rubric** — knowledge/understanding, application, communication of ideas, plus a core-competency row chosen per task.
  3. **Project rubric** — planning, process/collaboration, use of materials (including improvised), creativity and imagination, final product, presentation, reflection.
- Rubrics plug into Phase 2 assessments: marking a learner with a rubric sets the level per criterion and an overall level. Printable blank and filled.
- AI can draft criteria and descriptors for a new rubric from a task description; the teacher reviews.

## F5 — CATs and termly report forms

- **CATs:** a CAT is a Phase 2 assessment of type CAT with its own quick-create preset (title, learning area, class, out of, date) and the scan-to-fill flow.
- **Termly report form** per learner (meets the framework's School Year Report requirement, adapted per term): school and learner details, term, each learning area with level (and marks where used) and a short teacher comment, attendance summary, core competencies, values, co-curricular participation, class teacher's comment, head's comment, closing/opening dates.
- AI drafts each comment from the learner's records (positive, specific, with one improvement suggestion; never negative labels). Each subject teacher approves their comments, the class teacher approves the report, the head issues it.
- Bulk: generate, review and print a whole class in one flow, with a progress view ("31 of 45 comments approved").

## F6 — Lesson notes (AI)

- New main menu item **"Lesson notes"**.
- The teacher picks class, learning area, strand and sub-strand (from their curriculum) and types the topic. Optional: upload material (photos of textbook pages, PDFs, their own notes).
- Preferences, remembered per teacher: summary or detailed, level of language (simple for learners / full for teacher reference), include examples, include learner activities, include questions with answers, length.
- AI generates the notes, grounded in the uploaded material when provided (and says which parts came from it). The teacher edits in a simple rich-text editor, saves, prints or downloads PDF. Notes are private to the teacher unless they choose to share with colleagues in the same school.
- Clearly marked as AI-drafted until the teacher saves an edit. Uploaded material stays private to the teacher. No learner data involved, so this works while `TEOS_AI_REAL_DATA_ALLOWED` is false.
- Library of the teacher's notes, searchable by learning area and strand; "Generate again" with different preferences.

## F7 — Student performance tracker (AI insights)

- The teacher uploads an exam: the paper (PDF or photos) and optionally the marking scheme. AI extracts the questions, marks per question, and maps each question to a strand/sub-strand from the teacher's curriculum; the teacher confirms on the review screen.
- Results entry: marks per question (grid, Excel, or scan-to-fill), or totals only when that's all the teacher has.
- **Metrics are calculated by TEOS itself, not by AI:** mean, median, highest, lowest, distribution by level, per-question facility (percentage who got it right), strand performance, comparison with the class's previous assessments, and learners below a threshold the teacher sets.
- **AI insights** turn the metrics into plain language: which strands and questions the class struggled with, likely misconceptions, suggested revision focus, and suggested small groups for extra support. Send the AI aggregated numbers and learner codes only, never names; TEOS maps codes back to names on screen. The teacher decides what to act on.
- Shown as a clean report page with charts (per DESIGN.md), printable, and linked from the learner progress view. Wording is supportive: "needs more support in fractions", never labels about the learner as a person.

---

## Navigation (keep the sidebar uncluttered)

- Main: add **Lesson notes**.
- Assessments sub-items: add **Performance tracker**, **Rubrics**, **CATs**, **Reports**.
- New collapsed group **"Records"**: Forms, Homework, Behaviour, Parent log, Co-curricular.
- Phone "More" sheet follows the same groups. Log any change to the menu.

## Permissions and privacy

- New permission rows in PERMISSIONS.md for every route.
- Behaviour, parent log and sensitive learner fields: author, class teacher and school admin only.
- Issuing certificates and final reports: school admin (head of institution) only.
- AI and learner data: follow `TEOS_AI_REAL_DATA_ALLOWED`. Lesson notes and template field detection involve no learner data and always work. AI drafts for certificates and reports use first names only (or codes) and only the records needed.

## Demo data

Update `teos:demo-data` so every Phase F screen has content: learners with the new fields (clearly fake UPIs and numbers marked DEMO), homework with some non-submissions, behaviour entries (mostly positive), parent log entries with follow-ups, co-curricular memberships and achievements, rubrics in use, CATs, draft and issued reports, draft and issued KJSEA/KPSEA certificates for demo Grade 9 and Grade 6 learners, a week of TLAR, lesson notes in several styles, and one analysed exam in the performance tracker.

## Checks

Tests for: auto-fill of every form field, locking and re-issue versioning, bulk generation, permissions (sensitive records, issuing), homework "mark who didn't submit", follow-up tasks from the parent log, rubric scoring into assessments, performance metrics maths, that no names or sensitive fields are ever sent to AI, and that official/TEOS template labels are correct. Playwright at 1280px and 360px. Final summary with screenshots of: forms list, a filled KJSEA certificate PDF, a termly report, lesson notes generation, and the performance tracker report.
