# Security tests: where each rule is proven

Sprint 0.2 "Done when": all security tests pass and the route coverage test is in place.

| Rule (roadmap / CLAUDE.md) | Proven by |
|---|---|
| Every route has a permission rule; the test names any route without one | `Security/RouteCoverageTest` |
| Cross-school access returns 404 (web requests) | `Security/CrossSchoolAccessTest` |
| School data only shows the current school; nothing without a school; explicit bypass only | `Tenancy/BelongsToSchoolTest` |
| A request can't set `school_id`, roles, plan, status or account flags | `Security/RequestCannotSetProtectedFieldsTest`, `Security/ProtectedFieldsTest` (every model), `Schools/SchoolModelTest`, `Auth/ActiveUserTest` |
| Status and plan change only by the super admin | `Schools/ChangeSchoolStatusAndPlanTest` |
| Who may activate, deactivate and change roles; 404 for other schools | `Users/UserManagementRulesTest` |
| Only the super admin has no school | `Users/UserManagementRulesTest`, `Auth/LoginTest`, `Auth/ActiveUserTest` |
| Deactivated users are signed out (and suspended schools, and users breaking the school rule) | `Auth/ActiveUserTest` |
| Login rate limits work (per account in every phone format, per IP) | `Auth/LoginRateLimitTest` |
| Forced password change blocks every page; new password ≠ phone, ≠ current; other devices signed out | `Auth/PasswordChangeTest` |
| Phone numbers: accepted formats, stored form, display form, invalid numbers | `Unit/PhoneNumberTest` |
| First super admin: no seeder, refuses a second without `--force`, never prints the password | `Console/CreateSuperAdminTest` |
| Roles and permissions come from code; deputy-principal has none | `Roles/SyncPermissionsTest` |
| Audit log: sign-ins, failures, password, roles, activation, school changes; rows can't change | `Audit/LoginAuditTest`, `Audit/AdminActionAuditTest`, `Audit/AuditLogImmutableTest` |
| No page loads anything from an external host | `NoExternalAssetsTest` |
| School claims: own teacher-mode school only, one pending per teacher, someone else's claim answers 404 | `Schools/SchoolClaimTest` |
| Terms and privacy accepted at signup and again after a version change (not the super admin) | `Legal/LegalAcceptanceTest` |
| Signup: codes, limits, existing phones revealed only after verification | `Signup/*` |
| Forgot password: same answer for every number, no SMS to super admins or unusable accounts, other devices signed out | `Auth/PasswordResetTest` |
| Claimed schools: unconfirmed members see only their own records; only the same school's admin confirms or removes; other schools' requests answer 404 | `Schools/JoinRequestsTest` |
| Own records only in teacher-mode schools and personal workspaces; claimed schools shared with confirmed members | `Tenancy/OwnRecordsOnlyTest` |
| Personal workspaces: never searchable, claimable or joinable; a teacher's own records move with them | `Schools/PersonalWorkspaceTest` |
| Merging schools moves every school-owned model (a test fails if one is missing from the list) | `Admin/MergeSchoolsTest` |
| Support mode: super admin only, reason required, 60-minute limit, password/terms/claims blocked, every action logged with support_by | `Admin/SupportModeTest` |
