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
| _Roles_ | super-admin, school-admin, teacher, deputy-principal: defined in Sprint 0.2 Batch 3 |

## Checks on every web request

Added to the `web` middleware group, so every route gets them automatically:

1. `AuthenticateSession`: signs out other devices after a password change.
2. `EnsureUserIsActive`: signs out a deactivated user, or a user whose school is suspended.
3. `RequirePasswordChange`: while a password change is required, only `password.change`, `password.change.update` and `logout` are reachable.
4. `SetCurrentSchool`: school-owned data follows the signed-in user's school.

## Routes

| Method | URI | Route name | Who can access | Middleware | Policy / notes |
|---|---|---|---|---|---|
| GET | `/` | `home` | Signed in | `web`, `auth` | Placeholder home |
| GET | `/login` | `login` | Guest | `web`, `guest` | Login form |
| POST | `/login` | `login.store` | Guest | `web`, `guest` | Rate-limited in `AttemptLogin`: 5 failed tries/min per account+IP, 20 per IP |
| POST | `/logout` | `logout` | Signed in | `web`, `auth` | Allowed even while a password change is required |
| GET | `/password/change` | `password.change` | Signed in | `web`, `auth` | Change password form |
| PUT | `/password/change` | `password.change.update` | Signed in | `web`, `auth` | Needs the current password |
| GET | `/ui-kit` | `ui-kit.index` | Local only | `web`, `local.only` | Component showcase |
| POST | `/ui-kit/demo-save` | `ui-kit.demo-save` | Local only | `web`, `local.only` | Demo for the save-with-retry pattern |
| GET | `/ui-kit/errors/{code}` | `ui-kit.error-page` | Local only | `web`, `local.only` | Previews the 403, 404, 419 and 500 pages; other codes return 404 |
| GET | `/up` | `health` | Public | `web` | Plain-text health check for hosting monitors |

## Package routes

Registered by packages, not by `routes/web.php`. They still need a rule; decide in Sprint 0.2 Batch 3.

| Method | URI | Route name | Who can access | Registered by | Notes |
|---|---|---|---|---|---|
| POST | `/_boost/browser-logs` | `boost.browser-logs` | Local or debug only | laravel/boost | Boost registers it only when `APP_ENV=local` or `APP_DEBUG=true`; production must run with `APP_DEBUG=false` |
| GET | `/storage/{path}` | `storage.local` | Signed URL only (Laravel default) | Laravel (`local` disk, `'serve' => true`) | Serves files from the private local disk through temporary signed URLs. To review in Sprint 0.2 (scans must never be publicly reachable) |
| PUT | `/storage/{path}` | `storage.local.upload` | Signed URL only (Laravel default) | Laravel (`local` disk, `'serve' => true`) | Same as above, for uploads |
