# TEOS — Design system

Every screen follows this file. The brief is `docs/DESIGN_BRIEF.md`; the page audit is `docs/DESIGN_AUDIT.md`. Check a new screen with `npm run qa -- --pages=<name>` (360 / 768 / 1280px, console errors, axe) and look at the screenshots yourself.

## 1. Principles

- **Phone first.** Every screen is designed at 360px, then scaled up. A screen is done only when it is excellent at 360px.
- **Light by default.** White and near-white surfaces. Dark mode exists only as a choice in Settings; the phone's own dark setting is not followed.
- **One main action per screen**, in thumb reach on phones (a full-width button in the page header, or a sticky bottom bar on long lists and grids).
- **Calm and quiet.** Small, clear type; soft shadows; one blue card at most per screen (the lesson now on Today).
- **Never colour alone.** Levels and statuses always show their text or letter.

## 2. What came from each reference

The four Figma references decide the look; TEOS blue replaces their colours, and none of their logos, images, illustrations or text is used.

| Reference | Used for | What TEOS takes from it |
|---|---|---|
| Teacher: *Dashboard (Community)* | Today and every teacher page | White-looking sidebar with small uppercase group labels ("MENU", "OTHERS") and a tinted active pill; a 64px top bar with the account (avatar, name, chevron) and a bell with a dot; a small page title; panels with a short title, one grey line under it and a quiet bordered "View" button on the right; a big number with a small note; thin paired bar charts with rounded tops, dashed grid lines, small grey axis labels and a dot legend; a dark navy tooltip; rows with a small round avatar, text and a hairline between rows |
| Admin: *Analytics Dashboard (Community)* | School admin and super admin pages | A white sidebar with a light-blue active pill and a blue icon; a light page behind white rounded cards (about 12px) with no heavy borders; number cards (label, big value); a page title with the main action on the right; filter fields as white rounded selects; rounded bars with a pale track; progress bars |
| Sign in: *Simple Log-in Page (desktop / phone)* | Sign in, sign up, code, forgot / new / change password, school find / join, legal acceptance | Desktop: one rounded white frame split in two, the form on the left (large light heading, grey line, labels above 45px fields with 8px corners, a solid button, an outline button, a "Don't have an account?" line), a tinted side with a circle behind frosted glass; brand top-left, copyright bottom-left. Phone: a plain white page, a small picture on top, the heading centred, the form full width with 24px gutters |
| Public site: *SaaS Landing Page Exploration* | Landing, demo, about, contact, privacy / terms | A slim white header with a blue main button; a full-width blue hero with white text, one word underlined by hand, a white button and a text link with an arrow; the product overlapping the bottom of the blue; soft rings in the background; then light sections with icon cards whose icons sit on a gradient square; a gradient call-to-action band; a simple footer |

The teacher app and the admin pages are one product: the same tokens, font, buttons, cards, icons and shell.

## 3. Tokens

All colour values live in `resources/design/tokens.json` and nowhere else. Sass reads it (through `vite.config.js`), PHP reads it (`App\Support\DesignTokens`, for the browser `theme-color`), and `scripts/build-icons.mjs` and `scripts/compose.mjs` read it. Everything else uses the `--teos-*` custom properties (and `--teos-*-rgb` for transparency).

### Colour (light theme)
| Token | Value | Use |
|---|---|---|
| `primary` | `#1F5FD6` | Main buttons (white text), links, active icons |
| `primary-strong` | `#1547A8` | Hover and pressed, the brand wordmark |
| `secondary` | `#4FB3F6` | Light blue: chart accents, picture highlights |
| `secondary-soft` | `#E6F4FE` | Active menu pill, icon tiles, secondary buttons |
| `ink` / `text` / `muted` / `subtle` | `#0F1B33` / `#24314A` / `#52607A` / `#7A879E` | Headings / body / labels and notes / placeholders and group labels |
| `border` / `border-strong` / `control` | `#E6EBF2` / `#D3DAE6` / `#8792A8` | Hairlines / chart bars and dividers / input borders (3:1) |
| `surface` / `surface-sunken` / `background` | `#FFFFFF` / `#F2F5FA` / `#F6F9FD` | Cards, sidebar, top bar / hover and tracks / the page |
| `success` / `warning` / `danger` / `info` | text `#166534` `#B45309` `#C81E1E` `#1767A1`; fills `#15803D` `#F59E0B` `#DC2626` `#4FB3F6` | Present, done / late, due / absent, overdue, errors / notices |
| `level-ee` / `level-me` / `level-ae` / `level-be` | `#1547A8` / `#4FB3F6` / `#F59E0B` / `#C81E1E` | Performance levels everywhere, always with the level text |

Scales `primary-50…900` and `secondary-50…900` exist for charts and art. Every text / background pair meets WCAG AA in both themes (checked with a script and with axe).

### Type
One family, **DM Sans** (variable, self-hosted from `@fontsource-variable/dm-sans`, weight and optical size axes; about 40 KB for Latin). Numbers use tabular figures in tables, grids, stat values and inputs.

| Token | Size | Use |
|---|---|---|
| `text-xs` | 12px | Notes, legends, bottom-bar labels (11px) |
| `text-sm` | 14px | Labels, menu items, table cells, card subtitles |
| `text-md` | 16px | Body and inputs (never smaller on phones), card titles |
| `text-lg` / `text-xl` | 18 / 20px | Top bar title |
| `text-2xl` | 24px | Page titles on desktop (22px on phones), lesson card title |
| `text-3xl` | 30px | Stat values, sign-in heading on phones |
| `text-4xl` / `text-5xl` | 36 / 48px | Sign-in heading on desktop (40px), landing hero (36-56px, fluid) |

Headings are weight 600 with slight negative tracking; body 400; labels 500-600. Reading text stays under about 70 characters a line.

### Spacing, shape, elevation, motion
- Spacing on a 4px grid: 4, 8, 12, 16, 24, 32, 48, 64 (`--teos-space-1…8`).
- Radius: chips and grid cells 6px, buttons and inputs 8px, cards 12px, sheets and the sign-in card 16px, badges fully round.
- Shadows: three soft levels tinted with navy (`--teos-shadow-1…3`). Cards use level 1, hovered cards level 2, menus, sheets and toasts level 3.
- Motion: press 120ms, fast 160ms, base 220ms, page 320ms; ease-out `cubic-bezier(0.23, 1, 0.32, 1)`; everything becomes instant under reduced motion. Buttons scale to 0.97 when pressed. Register and rubric taps change colour instantly.
- Touch targets at least 44px tall (register and rubric buttons 40 x 44px).

## 4. The shell
- **Phones and tablets (< 992px):** a 56px white top bar (TEOS mark, the section title, reminders, the account avatar); content; a white bottom bar with four main places and **More**, which opens a sheet with the rest of the menu (the `/more` page without JavaScript). The active place gets a light-blue pill and a filled icon.
- **Desktops (>= 992px):** a 240px white sidebar with the whole menu in groups (Menu, Classes and learners, Marks and SBA, School, Account); a 64px top bar with the section title, the bell and the account menu (avatar, name, chevron: Settings, Change password, Sign out).
- One menu source: `App\Support\Navigation` (sidebar, bottom bar, More sheet). Nothing is listed twice.
- Page header (`<x-page-header>`): optional back link, title, one line of description, the main action on the right (full width and first on phones). `:compact-actions="true"` when the header's buttons are secondary (they sit side by side on phones).

## 5. Components
Shown on the UI kit page (`/ui-kit`, local only).

- **Buttons:** `btn-primary` (solid blue, white text: the one main action), `btn-outline-secondary` (white with a grey border: the reference's "View report"), `btn-secondary` (light-blue tint), `btn-outline-primary`, `btn-ghost`, `btn-link`, `btn-success` / `btn-danger` / `btn-warning`. Sizes `sm` (still 44px on touch screens) and `lg`.
- **Cards:** `.teos-card` with `.teos-card-head` (`.teos-card-title`, `.teos-card-subtitle`, a quiet button or `.teos-card-count` on the right). `.teos-columns` puts two cards side by side on desktops.
- **Number cards:** `.teos-stat-grid` of `.teos-stat-card` (label, icon tile, value, note); 2 across on phones, 4 on larger screens.
- **Lists:** `.teos-rows` (avatar or icon, title, grey meta, chevron), `.teos-todo` (icon tile, text, action button), `.teos-list-row` (a tappable card row).
- **Tables:** `.teos-table` inside `.teos-card.teos-table-card`: a table from 768px, cards on phones. Wide grids scroll in their own box (`.teos-grid-scroll`, sticky header row and name column, `tabindex="0"`).
- **Forms:** label above, 16px text, 44px (46px on sign-in) fields with 8px corners and a 3:1 border, help text below, errors below in red with the field outlined. `.teos-filters` lays filter fields side by side from 768px.
- **Toasts** (`<x-toast>`, flash messages, `toast()` in JS): small white cards with a coloured icon, top-right on desktops, top on phones. Success and info fade after 4 seconds; warnings and errors stay until closed. Errors that need action stay inline in the form (the save-and-retry banner).
- **Save and retry** (`<x-safe-form>`): saves in the background; success is a toast; a failed save shows an inline banner with the message and a retry button, and nothing typed is touched.
- **Empty states:** an icon tile, a title, one line and the next action. **Loading:** skeletons shaped like the content.
- **Status and levels:** `.teos-chip-present|absent|late|excused`, `.teos-level-ee|me|ae|be` (always with text).
- **Sheet:** `<dialog class="teos-sheet">` (bottom sheet on phones, centred on desktops), opened by `[data-teos-sheet-open]`.

## 6. Charts
- Chart.js through `resources/js/shared/charts.js` only, loaded on pages that have a chart. A chart is `<canvas data-teos-chart='{"type": "bars|donut|line", "labels": [...], "series": [...], "unit": "%"}'>`.
- Style from the teacher reference: thin paired bars with rounded tops, this period in blue and the last in grey (`border-strong`); dashed grid lines; small grey axis labels; no chart legend (the page draws a dot legend); a navy tooltip.
- Every chart has a title that states the insight ("Average 92% this week, down 2 points from last week"), readable labels, and a "View as table" alternative with the same numbers. Charts animate once on entrance, and not at all under reduced motion.
- A chart only appears where it helps a teacher decide something (the list is in the brief, section 9).

## 7. 3D
three.js only on the landing hero, optionally the About page, and one small optional element on Today, lazy-loaded after the page is interactive, with a flat picture on slow connections, low-end phones, reduced motion or when turned off in Settings. Nowhere else (Sprint D2 / D5).

- Landing: paper sheets drifting at the edges of the hero (`features/site/hero-scene.js`).
- Today: "This week so far" day bars as blocks that rise once and stay still (`features/today/week-scene.js`); the flat CSS bars stay underneath as the fallback.
- Both use `shared/three-gate.js` (when to draw, idle start, colours from tokens) and `shared/three-parts.js` (only the three.js parts used).

## 8. Public website
`layouts/public.blade.php` and `resources/sass/public.scss` (loaded only on public pages): the slim white header, the blue hero with a real preview built from app components (never a fake screenshot), light sections with gradient icon tiles, a simple footer. Always light.

## 9. Checks before a screen is done
- `npm run qa -- --pages=<name> --widths=360,768,1280`: no horizontal page scroll, no console errors, axe finds no serious or critical issues.
- Look at the 360px screenshot: one main action in reach, nothing cut off, text readable.
- No colour value outside `resources/design/tokens.json`.
- Fixed scale shades (`secondary-50`, `secondary-100`) are for the always-light public pages and print only. In the app use the theme-aware `*-soft` tokens, or dark mode turns them light-on-light.

## 10. Quality baseline (Sprint D7, 2026-09-26)
- Sweep of 65 pages: 360 / 768 / 1280px light and 360px dark. No horizontal scroll, no console errors, and axe finds no serious or critical issues.
- Built assets (gzipped): app CSS 32 KB, app JS 39 KB (jQuery included), public CSS 3 KB. Lazy chunks: Chart.js 69 KB (only on pages with a chart), three.js 129 KB (landing and Today, only where the 3D gate allows).
- Slow 4G (150 ms, 1.6 Mbps, 360px) on `php artisan serve`, which does **not** compress. First paint: sign-in 2.7 s, landing 3.5 s, register 3.7 s, Today 3.9 s. With gzip on the real server, the CSS and JS shrink about 5×, so expect these numbers to drop.

