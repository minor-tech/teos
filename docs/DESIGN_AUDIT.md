# TEOS — Design audit (Phase D, Sprint D1)

Audit of the app as it stood at the end of Phase 2 (branch `phase-2-assessment`), done with the `redesign-existing-projects` and `design-taste-frontend` checklists before any redesign. Mode: **redesign, overhaul** (new visual language, same content, routes and copy voice).

Design read: *a trust-first product tool for Kenyan Junior School teachers on cheap Android phones, with a calm banking-app language, leaning toward a custom-themed Bootstrap 5 with tokens.* Dials: variance 4, motion 3, density 5 for the app; variance 6, motion 4, density 3 for the public site.

## What worked and stays

- One shared layout, mobile-first at 360px; 44px touch targets; 16px inputs (no zoom).
- The save-and-retry pattern (`<x-safe-form>`): nothing typed is lost. Kept, redesigned (inline banner + retry icon button; success becomes a toast).
- The shared review grid for anything AI or a file read. Kept, redesigned (clearer "check this" and "needs a fix" states, legend).
- Present-by-default register, one-tap P/A/L/E; one sub-strand at a time rubric entry; Enter-to-next marks grid.
- Plain, direct copy ("What you typed is still here"). Kept.
- Skip link, focus rings, `aria-live` counts, visually hidden labels.

## What was wrong (everywhere)

| Area | Problem | Fix in Phase D |
|---|---|---|
| Colour | Teal + marigold palette (off-brand; brand is blue and light blue); raw `rgb()` and `#000/#fff` values in CSS and the `theme-color` meta | One token file (`resources/design/tokens.json`), blue / light-blue system, scales 50–900, dark theme from the same system |
| Type | Phone system font; only 400/700 weights; proportional numbers in marks and totals | DM Sans, self-hosted (one family, as in the references); 400-700 weights; tabular numbers in tables, grids and inputs |
| Bootstrap | Default Bootstrap CSS bundle (all of it) with variables patched at run time; default shadows/radii show through (dropdown arrows, focus glows, badges) | Bootstrap compiled from Sass with only the parts used, every variable from tokens; `--bs-*` bridged to `--teos-*` |
| Navigation | Bottom bar on phones, but on tablets/desktops the same five items squeezed into a teal top bar; grey "coming soon" placeholder slots; sign-out button in the top bar | Bottom bar with four places and a More sheet (phones and tablets); a white grouped sidebar and a top bar with the account menu (desktops); one menu source; placeholders removed |
| Icons | Hand-drawn inline SVG paths for 12 icons; text glyphs as icons elsewhere (‹ › ✓) | Phosphor, one local sprite, filled weight for the active nav item |
| Surfaces | Cards = border only, flat white page; everything looked the same weight | Blue-grey page, white cards with soft navy-tinted shadows, three elevation levels |
| Page headers | "‹ Back" as a plain paragraph link above an h1; inconsistent spacing; many `h2.h6` group labels | `<x-page-header>` (back link, title, subtitle, actions); section titles |
| States | Empty states had no icon or visual; spinner-only loading; success shown as an inline alert that pushed content | Empty states with icon and next action; skeletons shaped like the content; toasts for success |
| Dark mode | Followed the phone only, no manual choice; Bootstrap's own dark mode partly overrode the theme | Light always by default; dark only as a manual choice in Settings (cookie, no flash) |
| Motion | None, except a skeleton pulse | Press feedback on every button, sheet/toast/banner transitions, 120–320ms, reduced-motion aware |
| Public site | None: `/` sent guests straight to sign in | Landing, demo, about, contact (Sprint D2) |

## Page inventory

Every page, grouped, with what it needs beyond the system-wide fixes above.

### Public and auth (guest)
| Page | Route | Notes |
|---|---|---|
| Sign in | `/login` | Split layout on desktop (brand panel), brand on phones |
| Sign up (3 steps) | `/signup`, `/signup/verify`, `/signup/school`, `/signup/school/new`, `/signup/school/{school}/join` | Step indicator; OTP input spacing; school search rows |
| Forgot password (3 steps) | `/password/forgot`, `…/verify`, `…/new` | Same auth layout |
| Must change password | `/password/change` | Same auth layout |
| Terms, Privacy | `/terms`, `/privacy` | Readable document layout, DRAFT marker kept |
| Legal acceptance | `/legal/accept` | Auth layout |
| Error pages | 403, 404, 419, 429, 500 (+ maintenance) | Icon, code chip, go home + back |
| New: landing, demo, about, contact | `/`, `/demo…`, `/about`, `/contact` | Sprint D2 |

### Teacher
| Page | Route | Notes |
|---|---|---|
| Today | `/` | The most important screen: greeting, lesson now/next as the hero card, to-do rows with icons, setup checklist as steps, charts (D5), optional 3D (D5) |
| More | `/more` | Grouped lists with icons |
| Settings (new) | `/settings` | Theme, 3D touches, account links |
| Attendance: classes | `/attendance` | Class cards with today's state |
| Attendance: register | `/attendance/{class}` | Sticky toolbar (counts + everyone present), row states, sticky save |
| Attendance: summary, print | `/attendance/{class}/summary`, `…/print` | Stat tiles, streaks as chips; print stays black on white |
| Timetable: today, week, edit, school day | `/timetable…`, `/school-day` | Now-lesson card, break separators, week grid with sticky day row |
| Planner: list, week, edit | `/planner…` | Round tick, overdue accent, add-task sheet |
| Learners: list, form, import (3 steps), move, promote | `/learners…` | Search, rows, import preview uses review grid |
| Classes, assignments, curriculum (list, show, upload) | `/classes…`, `/assignments…`, `/curriculum…` | Lists and forms |
| Scans: list, new, review | `/scans…` | Photo thumbnails, the review screen (trust: what was read, what's doubtful, what will be saved) |
| Assessments: list, create, edit, show (rubric / marks grid), fill, results, settings | `/assessments…` | Rubric grid (phone: one sub-strand; desktop: sticky-column grid), marks grid |
| SBA tracker, one subject, keying sheet | `/sba…` | Progress per class/area; late deadline accent |
| Progress: class, learner, print | `/progress…` | Level chips, falling results |
| Reminders, reminder settings | `/reminders…` | List with unread state; settings form |
| School: join, claim, join requests | `/school…` | Forms and lists |

### School admin
Staff (join requests, activation), school settings (claim), school day, level ranges (`/assessments/settings`). Same components.

### Super admin
Console home (platform numbers), schools (list, show, suspend, merge), claims (list, show), support confirm + banner, KNEC calendar and SBA deadlines, curriculum, scan accuracy / AI costs. New: contact messages. Same components; charts in D5.

## Patterns retired

- Grey placeholder nav slots.
- Teal top bar with navigation in it.
- `text-bg-accent` marigold badges (now a light-blue tint).
- Inline success alerts after a background save (now a toast).
- Text glyphs as icons (‹ › ✓ ·) where an icon or a real control is meant.
