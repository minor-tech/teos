<!-- CLAUDE.md -->
# TEOS — Project Guide for Claude Code

Read this file and `docs/ROADMAP.md` at the start of every session. These rules apply to every phase and sprint.

If the Laravel Boost guidelines below conflict with these rules, these rules win.

## What TEOS is

TEOS (Teacher's Operating System) is a startup product for Kenyan teachers under CBE. Its promise: **TEOS does 90% of a teacher's paperwork.** Teachers photograph or upload what they already have, and TEOS does the typing, counting, calculating and reminding.

Current scope: **PP1 to Grade 9 (pre-primary, primary and Junior School), teachers only.** Most Junior Schools are in comprehensive schools, so each school and teacher chooses the grades they use (Grades 7–9 until a school chooses). No parent features. Senior school comes later.

Business model: a teacher signs up alone and pays per term (teacher plan). A school plan comes later, unlocked by the school timetable generator.

## Stack

- Laravel 13, PHP 8.3, MySQL 8
- Blade + jQuery + Bootstrap 5, all bundled locally with Vite. No CDN scripts, styles or fonts.
- Bootstrap is fully custom-themed through Sass (`resources/sass/`); it must never look like default Bootstrap.
- Chart.js for charts (one shared theme helper), three.js for the few 3D touches (lazy-loaded, only where `docs/DESIGN.md` allows), both bundled locally.
- One font, DM Sans, self-hosted from npm (`@fontsource-variable/dm-sans`). Icons: Phosphor, built into one local sprite (`npm run icons`).
- spatie/laravel-permission for roles and permissions
- Website first: a responsive, mobile-first web app. A mobile app (Flutter) comes later in Phase 5, so keep business logic in actions/services (not controllers) so a future API can reuse it.
- PHPUnit on in-memory SQLite, parallel testing enabled
- Laravel Pint for code style
- Dev only: Playwright and `@axe-core/playwright` for the design QA sweep (`npm run qa`).

Do not add any other package without asking first (Phase D: log the reason in `docs/DECISIONS.md`).

## Design

- `docs/DESIGN.md` is the design system: tokens, type, spacing, components, motion, charts and 3D rules. Every screen follows it.
- Colours live only in `resources/design/tokens.json`. No hex, rgb or hsl value anywhere else (CSS, Sass, Blade, JS); use the `--teos-*` custom properties.
- Phone first: every screen is designed at 360px, then scaled up, and is only done when it is excellent at 360px.
- Brand: blue and light blue. Light is always the default; dark mode is only a manual choice in Settings (the phone's dark setting is not followed).
- The look follows the four Figma references listed in `docs/DESIGN.md` (teacher app, admin, sign-in, public site).
- Text meets WCAG AA in both themes; performance levels and statuses always show their text, never colour alone.
- Check new screens with `npm run qa` (360/768/1280px, light and dark, console errors, axe).

## Built from scratch

This is a brand-new codebase. Do not copy code from any other project. If you think one of my existing projects (an earlier school app, my M-Pesa gateway, other Laravel apps) has something that would help, stop and ask me. I decide whether and how to use it.

## How we work

1. I name one **phase** from `docs/ROADMAP.md` (e.g. "Run Phase 1"). Complete every sprint in that phase, in order, without stopping between sprints or batches.
2. One branch per phase: `phase-<number>-<short-name>`. Commit at the end of each sprint with a clear message (e.g. "Sprint 1.2: AI scan pipeline").
3. Before starting a phase, give me one short plan for the whole phase (main tables, packages, anything risky) and any blocker questions (see below). Then continue unless a blocker stops you.
4. Stop only at the end of the phase, or when a true blocker makes further work impossible. Then give me the phase summary (format below).
5. Do not expand scope. Ideas outside the phase go into `docs/IDEAS.md` with one line.

## Decide yourself, don't ask

Use your own best recommendation for anything not already decided in this file or the roadmap: design, layout, naming, UX details, validation rules, default settings, wording, table structure, package choice within the stack, and the "Check with Kelvoh" items in the roadmap. Keep it simple and in line with the product rules.

Record every decision you make on my behalf in `docs/DECISIONS.md`: one line each, with the sprint number and a short reason. I review them in the phase summary and can overrule them later.

## Only these are blockers

Never ask about anything else. For these, **don't stop either**: build with a safe placeholder, mark it clearly, keep going, and list it in the phase summary under "Needs from Kelvoh".

- **Credentials and keys** (API keys, SMS provider, M-Pesa gateway details, server): use `.env` placeholders and a fake/log driver (e.g. SMS and OTP written to the log in local).
- **Curriculum and KNEC data** (learning areas, strands, sub-strands, lesson allocations, KNEC formats and deadlines): **never invent it.** Build the import format and load only a tiny sample clearly labelled SAMPLE, so I can load the real data myself.
- **Money** (prices, trial length, plan limits): use config values with obvious placeholder numbers.
- **Legal text** (terms, privacy notice): draft a placeholder marked DRAFT for my review.
- **Copying from my other projects**: don't. If you think something from another project would help, mention it in the summary instead.

Stop and wait only if work truly cannot continue without me.

## Database rules

- Write migrations, but never run `migrate`, `migrate:fresh`, `db:seed` or any command that changes the database. Give me the exact commands and what to inspect afterwards (tables and columns to check with `php artisan db:table`).
- Any data backfill is a manual step: give me the commands or queries, explain each, and include a check query before and after.
- When a column is replaced, remove the old one in a later, separate migration only after I confirm the data moved correctly.
- Add indexes for columns used in filters, searches and joins (`school_id`, foreign keys, status, dates).

## Security and multi-school rules

- Every school-owned model uses the `BelongsToSchool` trait (global scope + auto-fill `school_id`). The super admin bypasses it explicitly.
- A request can never set `school_id`, a role, or plan/status fields. Guard mass assignment.
- Authorization is enforced with policies and route middleware, never just by hiding buttons.
- `docs/PERMISSIONS.md` is the source of truth. Every new route gets a row there, and the route coverage test must pass.
- Rate-limit login, signup, OTP and scan uploads.
- Never touch or re-seed the super admin account unless I ask.

## Product rules

1. If a feature doesn't save a teacher time, it doesn't get built.
2. AI reads and suggests; the teacher confirms. Nothing produced by AI is saved without a review step.
3. There is always a fast manual fallback.
4. Mobile-first: every screen must work well at 360px wide on a cheap Android phone.
5. Slow connections are normal. Pages stay small and fast, and if a save fails because of the connection, everything the teacher entered stays on screen with a retry button. Nothing typed is ever lost.
6. Keep screens simple: one main action per screen, no dashboards full of charts.

## Performance rules

- Paginate lists (default 25). No page loads a whole table.
- Dropdowns with many options (learners, classes) use AJAX search, max 20 results.
- No N+1 queries: eager-load, and enable `Model::preventLazyLoading()` outside production.
- No large inline JSON dumps in Blade views.
- Scripts load once, from the shared layout, deferred.

## AI rules

- All AI calls go through one service (`app/Services/Ai/`). The model name and limits live in `config/teos.php`, not in code. The API key goes in `.env` (placeholder until I add it); never commit it.
- AI calls run in queued jobs, return structured JSON, and the JSON is validated before use.
- Every AI call is logged with teacher, school, feature, tokens and estimated cost.
- Send the AI only the data it needs. Scanned images are deleted after processing, and kept no longer than 7 days.
- AI never makes decisions about a learner. It only reads documents and drafts; the teacher confirms.

## Code conventions

- Start every new PHP, JS and Blade file with a comment containing its relative path.
- Feature-specific views, partials and JS stay in the feature's own folder (e.g. `resources/views/attendance/partials`, `resources/js/features/attendance`). Only code used by two or more features goes in shared folders.
- Keep controllers thin; business logic goes in actions or services.
- Run Pint before each commit.

## Tests

- A feature test for every permission, security, tenancy and business rule.
- The route coverage test (every route has a permission rule) must always pass.
- Keep the suite fast. Report test run time in each phase summary.

## Phase summary format

1. Needs from Kelvoh (placeholders waiting for real values or data)
2. Decisions I made on your behalf (link to `docs/DECISIONS.md` entries for this phase)
3. What changed, per sprint (main files)
4. Migrations waiting for you: commands, then what to inspect (all tests already run migrations on SQLite, so the code is tested; you run them on MySQL yourself)
5. Manual steps (backfills, config, .env keys)
6. Test results and run time
7. Risks or anything you noticed that I should know

## Definition of done (every phase)

- Every sprint in the phase committed, tests passing, route coverage test passing
- Migrations run by me and checked
- `docs/PERMISSIONS.md` updated
- `php artisan teos:demo-data` updated so every new screen has realistic demo data (every row registered for `--remove`)
- Works on a phone at 360px
- Every sprint's "Done when" items in `docs/ROADMAP.md` are true (or blocked only by a listed "Needs from Kelvoh" item)
- Each sprint marked ✅ in `docs/ROADMAP.md` with the date

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.3. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record a rule with `record-rule` only when the user explicitly asks for one. Instructions for the work at hand are not rules, no matter how emphatic: "remove this typo", "use X here" are work to do, not rules to record. Never record a rule on your own initiative, as a byproduct of a change, or to summarize what you just did. When the user does ask, pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Use `record-rule` rather than your native memory or notes tool, because native memory is personal and session-scoped, while only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
