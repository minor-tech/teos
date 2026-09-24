# TEOS — Permissions

This file is the source of truth for who can reach every route.

- Every route must have a row here. The route coverage test (Sprint 0.2) fails if a route has no permission rule.
- Authorization is enforced with policies and route middleware, never only by hiding buttons.
- Keep rows sorted by URI. Update this file in the same commit as the route.

## Access levels

| Level | Meaning |
|---|---|
| Public | Anyone, signed in or not |
| Local only | Only when `APP_ENV=local`; returns 404 everywhere else (`local.only` middleware) |
| _Roles_ | super-admin, school-admin, teacher, deputy-principal: defined in Sprint 0.2 |

## Routes

| Method | URI | Route name | Who can access | Middleware | Policy / notes |
|---|---|---|---|---|---|
| GET | `/` | `home` | Public | `web` | Placeholder home page |
| GET | `/up` | `health` | Public | `web` | Plain-text health check for hosting monitors |
| GET | `/ui-kit` | `ui-kit.index` | Local only | `web`, `local.only` | Component showcase |
| POST | `/ui-kit/demo-save` | `ui-kit.demo-save` | Local only | `web`, `local.only` | Demo for the save-with-retry pattern |
| GET | `/ui-kit/errors/{code}` | `ui-kit.error-page` | Local only | `web`, `local.only` | Previews the 403, 404, 419 and 500 pages; other codes return 404 |

## Package routes

Registered by packages, not by `routes/web.php`. They still need a rule; decide in Sprint 0.2.

| Method | URI | Route name | Who can access | Registered by | Notes |
|---|---|---|---|---|---|
| POST | `/_boost/browser-logs` | `boost.browser-logs` | Local or debug only | laravel/boost | Boost registers it only when `APP_ENV=local` or `APP_DEBUG=true`; production must run with `APP_DEBUG=false` |
| GET | `/storage/{path}` | `storage.local` | Signed URL only (Laravel default) | Laravel (`local` disk, `'serve' => true`) | Serves files from the private local disk through temporary signed URLs. To review in Sprint 0.2 (scans must never be publicly reachable) |
| PUT | `/storage/{path}` | `storage.local.upload` | Signed URL only (Laravel default) | Laravel (`local` disk, `'serve' => true`) | Same as above, for uploads |
