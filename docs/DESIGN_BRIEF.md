<!-- docs/DESIGN_BRIEF.md -->
# TEOS — Design Brief (Phase D: full redesign)

This brief replaces every earlier visual decision. We are starting the look of TEOS again. Functionality from Phases 0, 1 and 2 stays; every page gets redesigned.

Read this together with `CLAUDE.md` and `docs/ROADMAP.md`. Where this brief and `CLAUDE.md` disagree about visuals, this brief wins, and you update `CLAUDE.md` to match.

---

## 1. Who we're designing for

Kenyan Junior School teachers (Grades 7–9). Busy, often on a mid-range or cheap Android phone, often on a slow connection, often using TEOS between lessons with one hand. They are not "tech people". They judge a product in seconds: does it look trustworthy, and does it save me time?

**The feeling we want:** calm, clear, professional, trustworthy, quietly modern. Like a well-made banking or productivity app, not a school ERP from 2012 and not a flashy startup toy.

**Design test for every screen:** can a tired teacher do the main job on this screen in one glance and one tap?

---

## 2. Tools to use

- **Skills:** use `emil-design-eng` (and its animation skills) for motion and interaction craft; use `design-taste-frontend` for layout, typography, spacing and hierarchy; use `redesign-existing-projects` to audit the current screens before changing them.
- **Playwright (MCP):** open and screenshot every page you design at 360px, 768px and 1280px, in light and dark mode. Look at the screenshots yourself and fix what's wrong before moving on. Check the browser console for errors on every page.
- **Figma (MCP), optional:** if the Figma connection works, push the final key screens (landing page, Today, Attendance, Rubric grid, Learner progress) into a Figma file named "TEOS — Design v1" so I can review them there. If it doesn't work, skip it and say so in the summary; don't let it block the work.

---

## 3. Stack decisions (update CLAUDE.md to match)

- Keep Laravel + Blade + jQuery. Keep Bootstrap 5 but **fully custom-themed through Sass variables and CSS custom properties** so it doesn't look like default Bootstrap. No default Bootstrap blue, shadows or radii anywhere.
- **Charts:** Chart.js, bundled locally with Vite. One shared chart helper that applies the TEOS theme to every chart.
- **3D:** three.js, bundled locally, lazy-loaded only on the pages that use it (see section 9).
- **Fonts:** self-hosted through npm (`@fontsource` packages). No Google Fonts CDN. Maximum two families: one for headings, one for body/UI. Choose them with the taste skill; they must render Kenyan names and numbers clearly and stay readable at small sizes on cheap screens. Set tabular numbers for marks, totals and tables.
- **Accessibility tooling (dev only):** `@axe-core/playwright` for automated accessibility checks.
- No other packages without logging the reason in `docs/DECISIONS.md`.

---

## 4. Colour system — blue and light blue

The brand is **blue and light blue**. Delete every colour currently in the codebase that isn't part of this system: search for hard-coded hex, rgb and hsl values in CSS, Sass, Blade and JS and replace them with tokens. After this phase, no colour value may exist outside the token file.

Starting values (adjust shades for contrast with the taste skill, but keep the character: a confident primary blue and a fresh light blue):

| Token | Role | Starting value |
|---|---|---|
| `--teos-primary` | Main actions, links, active states | `#1F5FD6` |
| `--teos-primary-strong` | Hover/pressed, headings accents | `#1547A8` |
| `--teos-secondary` | Light blue: highlights, secondary actions, charts | `#4FB3F6` |
| `--teos-secondary-soft` | Light blue tint: selected rows, badges, backgrounds | `#E6F4FE` |
| `--teos-ink` | Main text | `#0F1B33` |
| `--teos-muted` | Secondary text | `#52607A` |
| `--teos-border` | Lines, dividers | `#E3E8F0` |
| `--teos-surface` | Cards | `#FFFFFF` |
| `--teos-background` | Page background | `#F6F9FD` |
| `--teos-success` | Present, saved, done | `#16A34A` |
| `--teos-warning` | Late, due soon, needs review | `#F59E0B` |
| `--teos-danger` | Absent, overdue, errors | `#DC2626` |
| `--teos-info` | Neutral notices | light blue family |

Rules:
- Build a full shade scale (50–900) for primary and secondary from these values.
- **Dark mode:** derive a dark theme from the same system (deep navy backgrounds, not pure black; blues lightened for contrast). Respect the device setting, plus a manual toggle in settings.
- **Contrast:** all text meets WCAG AA (4.5:1 body, 3:1 large text and UI controls) in both themes. Verify with axe.
- **Performance levels** get their own consistent colours used everywhere (grid cells, charts, badges): EE, ME, AE, BE (and the 8-level variants as lighter/darker steps of the same four). Choose them from the palette so they're distinguishable for colour-blind users, and never rely on colour alone: always show the level text too.
- **Attendance statuses** use the semantic colours consistently: present = success, late = warning, absent = danger, excused = light blue.

---

## 5. Typography, spacing, layout

- **Type scale:** one modular scale defined as tokens (e.g. 12, 14, 16, 18, 20, 24, 30, 36, 48). Body text 16px minimum on phones. Line height ~1.5 for body, tighter for headings. Maximum ~70 characters per line for reading text.
- **Spacing:** a 4px base grid with tokens (4, 8, 12, 16, 24, 32, 48, 64). No arbitrary spacing values.
- **Radius and shadow:** one small set of radius tokens and 2–3 soft shadow levels. Consistent everywhere.
- **Touch targets:** at least 44×44px. Primary actions within thumb reach on phones (bottom area).
- **Layout:** mobile-first at 360px. On phones: top bar + content + bottom navigation. On tablets and desktops: a left sidebar replaces the bottom nav, content gets a comfortable max width, and dense screens (grids, tables) use the extra space well.
- **Tables and grids:** sticky header row and sticky first column (learner names) on wide grids, horizontal scroll inside their own container only, never the whole page.
- **Empty, loading and error states:** every list, grid and chart has a designed empty state (with the next action), a skeleton loading state, and a clear error state with retry. The "nothing typed is lost" retry pattern stays and gets redesigned.
- **Icons:** one consistent icon set, bundled locally (choose one and log it). No emoji as icons.

---

## 6. Motion

Use the Emil Kowalski skills. Motion must feel crisp and quick, suited to a professional work tool:
- Short durations (roughly 150–250ms for UI, a little longer for page-level transitions), ease-out curves, transitions over keyframes for UI state.
- Purposeful only: button press feedback, tap-to-mark feedback in attendance and rubric grids, sheet/modal open and close, toasts, list item add/remove, chart entrance (once, subtle), skeleton-to-content.
- Nothing decorative that slows the teacher down. No motion on repeated fast actions that would feel laggy.
- Respect `prefers-reduced-motion`: reduce or remove motion.
- Run the review/improve animation skills at the end and fix what they flag.

---

## 7. Public website (guest pages, before login)

These pages sell TEOS to teachers. Professional, warm, confident, fast on mobile data.

1. **Home / landing page**
   - Hero: the promise "TEOS does 90% of your paperwork" (you may refine the wording, keep the meaning honest), a one-line explanation, primary button "Start free" and secondary "Try the demo".
   - The 3D hero element (section 9).
   - "What TEOS does for you": one-tap attendance, scan mark lists instead of typing, SBA tracker before KNEC deadlines, your timetable and day in one place. Short, benefit-first copy with small visuals of the real screens.
   - "How it works" in three steps (sign up → add your classes → photograph, tap, done).
   - A time-saved section with honest, clearly illustrative numbers (label them as examples until the pilot gives real ones).
   - Short FAQ (data privacy, cost, works on my phone, do I need my school's permission).
   - Footer: About, Contact, Privacy, Terms, sign in.
2. **Guest demo dashboard ("Try the demo")**
   - A read-only, no-account version of the teacher Today screen, Attendance, Rubric grid and Learner progress, filled with fixed sample data (not the database demo school, not any real data).
   - A slim banner: "You're viewing a demo — Start free to use TEOS with your own classes."
   - Every action that would save something shows a friendly prompt to sign up instead.
   - Must be fast and cached; it's a sales tool.
3. **About page**
   - Why TEOS exists (built by a Kenyan teacher who lives the paperwork problem), the mission, the principles (AI suggests, teacher decides; learner data protected; built for cheap phones). Warm, human, short.
4. **Contact page**
   - Contact form: name, phone, email (optional), school (optional), message. Validation, rate limiting, honeypot spam protection.
   - Messages are saved and shown to the super admin (new "Messages" screen in the admin area) and emailed to the admin address in `.env` (placeholder until set).
   - Show a WhatsApp/phone contact block with placeholder values marked PLACEHOLDER.
5. **Auth pages redesigned:** sign in, sign up, phone verification (OTP), forgot/reset password, must-change-password, school find/create/join.
6. **Privacy and Terms pages** styled as readable documents (content stays DRAFT placeholders).
7. **Error pages** (403, 404, 419, 500, maintenance) in the new design, each with a way back.

SEO basics for public pages: proper titles and meta descriptions, Open Graph image, sitemap, clean URLs.

---

## 8. Logged-in pages — redesign every one

Audit the app first with `redesign-existing-projects` and list every page in `docs/DESIGN_AUDIT.md`. Then redesign all of them. At minimum:

**Teacher**
- Today (the home): greeting, current/next lesson card, what's pending (attendance, scans to review, SBA gaps, tasks due), reminders. The single most important screen — make it excellent.
- Attendance: class picker, register (one-tap marking), history, totals, streaks, print view.
- Timetable: day and week views, quick-edit grid.
- Planner: task list, add task sheet, week view.
- Learners: list, add, Excel import with preview, scan class list, learner profile/progress.
- Classes, curriculum (learning areas/strands, Excel upload), teaching assignments.
- Assessments: list, create, rubric grid, marks grid, scan to fill, the shared **review screen** (this is where teachers trust or distrust the AI, so it must be very clear what was read, what's doubtful, and what will be saved).
- SBA tracker, KNEC keying sheet/export, learner and class progress views.
- Notifications/reminders, reminder settings, profile and settings (including theme toggle).

**School admin:** staff management, school settings, school day, performance level ranges.

**Super admin:** schools, claims, merges, support mode banner, platform numbers, AI costs and scan accuracy, KNEC calendar, contact messages, login history and audit log.

Navigation: bottom nav on phones (keep the current 5 items unless the audit shows a better set; log any change), sidebar on larger screens, clear page titles, and a consistent back pattern.

---

## 9. Charts and 3D

**Charts (Chart.js)** — only where they help a teacher decide something. Each chart has a title that states the insight, readable labels, the TEOS theme, and a "view as table" alternative for accessibility.
- Today: today's attendance (small donut) and this week's attendance trend (sparkline).
- Attendance: class attendance over the term (line), learners with most absences (bar).
- Assessments: level distribution per assessment (stacked bar), strand performance for a class (bar).
- SBA tracker: completion per class and learning area (progress bars or radial).
- Learner progress: level per strand over time (line with level bands).
- Super admin: teachers and schools growth, weekly active teachers, AI cost per week, scan correction rate.

**3D (three.js)** — used sparingly, only where it adds delight without costing speed:
- **Landing page hero:** a tasteful, light 3D scene in the blue/light-blue palette that represents TEOS (for example, floating paper sheets turning into clean digital cards, or a calm abstract form). Low polygon count, lazy-loaded after the page is interactive.
- **About page:** optional subtle 3D accent reusing the same scene assets.
- **Teacher Today screen:** one small, optional 3D element (for example, a week-progress visual that fills as attendance, marks and tasks are completed). It must never delay the screen: load it after everything else, and show a flat SVG version instead on low-end devices, on slow connections, when `prefers-reduced-motion` is set, or when the teacher turns it off in settings.
- Nowhere else. No 3D in grids, forms or admin screens.
- Hard budget: the page must still load fast on a mid-range phone; if the 3D scene hurts performance, simplify it.

---

## 10. Quality checks (use Playwright)

For every page:
- Screenshots at 360, 768 and 1280px, light and dark. No horizontal page scroll, no overlapping or cut-off text, no layout jumps when content loads.
- No console errors.
- axe accessibility check passes (no serious or critical issues).
- Keyboard navigation and visible focus states work.
- Performance: public landing page and Today screen load quickly on a throttled "slow 4G" profile; report the numbers. Images are compressed and sized; JS and CSS are split so pages only load what they use.
- Save the final screenshots in `docs/design-screenshots/` (git-ignored if large, but list them in the summary).

Also:
- Write `docs/DESIGN.md`: the design system (tokens, type scale, spacing, components, motion rules, chart rules, 3D rules) so every future phase follows it.
- Update the UI kit page to show every component in the new design.
- Update `teos:demo-data` if any redesigned screen needs data to look complete.
- All existing tests must still pass; add tests for the contact form and the guest demo (no writes possible).

---

## 11. Order of work

Run as **Phase D** on branch `phase-d-design`, following CLAUDE.md's way of working, in this order:

1. **D1 Design audit and system:** audit with the skills, write `docs/DESIGN_AUDIT.md`, build tokens (colour, type, spacing, radius, shadow, motion), fonts, icons, dark mode, and the component library. **Checkpoint:** stop once, show me Playwright screenshots of the UI kit page (light and dark, phone and desktop) with the chosen fonts and palette, and wait for "continue". This is the only stop before the end.
2. **D2 Public website:** landing (with 3D hero), guest demo, about, contact (+ admin Messages screen), auth pages, privacy/terms, error pages.
3. **D3 Teacher app:** every teacher screen.
4. **D4 School admin and super admin screens.**
5. **D5 Charts and the Today 3D element.**
6. **D6 Motion polish:** run the animation review/improve skills and apply fixes.
7. **D7 Quality pass:** full Playwright and axe sweep, performance numbers, remove every leftover colour outside the tokens, Figma export if available, final docs.

Commit at the end of each step. Decide everything not covered here yourself and log it in `docs/DECISIONS.md`. At the end, give me the phase summary from CLAUDE.md plus: before/after screenshots of Today, Attendance, Rubric grid and the landing page, the performance numbers, and anything the skills flagged that you chose not to fix (with the reason).
