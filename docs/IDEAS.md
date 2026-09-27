# TEOS — Ideas

Ideas outside the current sprint. One line each; Kelvoh decides if and when they become work.

- Trim unused Bootstrap CSS (currently about 33 KB gzipped) if pages feel slow on cheap phones.
- Save form drafts in the browser, feature by feature, where losing typed work on a reload would hurt.
- A manual light/dark/auto switch in the top bar.
- Friendly 429 (too many attempts) and 503 (maintenance) pages; 429 fits with Sprint 0.2's rate limiting.
- Decide how long to keep audit log rows (Sprint 3.0, with the audit review screen); Kenya's Data Protection Act favours not keeping personal data longer than needed.
- Let a teacher who picked the wrong school move to the right one (raise in Sprint 0.4 with super admin support tools and school merges).
- A `teos:reset-super-admin-password` console command, since super admins can't reset their password by SMS.
- A `php artisan teos:check-setup` command listing missing permissions, unrun migrations and the SMS driver, to run after every pull or deploy (a missing `teos:sync-permissions` showed up as a confusing 403).
- Let a school admin adjust term dates for their own school (some private schools differ from the national calendar).
- Rename or delete a school's streams (for now streams are created when a class uses a new name).
- Per-school curriculum edits (a school adds or hides strands for itself) — roadmap says "editable per school"; left out until a school needs it (Sprint 0.5 Batch 3).
- Delete curriculum entries on the console (only while nothing uses them; assignments and assessments will).
- Offer the super admin's central curriculum (if one is ever loaded) as a starting list a school can copy in one tap.
- Add `ext-zip` to composer.json's platform requirements so a server without it fails at install, not at the first curriculum upload.
- Lessons of different lengths in one day (e.g. a double or a shorter last lesson) in the school day settings (Sprint 1.3).
- Correct last term's registers during the holidays (Sprint 1.6 allows only the current term's dates).
- A Saturday register for schools that teach on Saturdays (Sprint 1.6 follows "no register on weekends").
- The attendance reminder and "not marked" item for subject teachers too, if class teachers are often away (Sprint 1.6 reminds only the class teacher).
- A teacher profile page (photo, TSC number, subjects) behind the account menu, if teachers ask for one (Phase D: "Profile" is Settings for now).
- Toasts: when one leaves, slide the others up instead of jumping (FLIP measure in toast.js). (Sprint D6)
- A "KNEC export" page listing every class and subject with its export and keying sheet, then a sidebar sub-item under Assessments. (Phase D polish)
- Remind a subject teacher when a learning-area register isn't marked on a day they had that lesson (from the timetable). (Attendance redesign)
- A bundled PDF viewer (pdf.js, needs a package) so KNEC documents open at a page inside TEOS on Android phones too. (Phase K)
- An 8-level scale for Grades 7–9 (EE1…BE2) once its official descriptors are given; the per-band setting is ready. (Phase K)
- Tracker cards for classes that have no teaching assignment yet (today a class needs one before its KNEC entries show). (Phase K)
- Update the public website's "Junior School teachers" wording now that TEOS covers PP1–Grade 9. (Phase K)
