# TEOS — Decisions

Decisions Kelvoh has made along the way, newest sprint at the bottom. One line each, with the reason.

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
