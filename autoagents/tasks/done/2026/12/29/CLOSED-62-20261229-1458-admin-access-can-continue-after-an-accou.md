---
## Closing summary (TOP)

- **What happened:** After an admin account was deactivated, an already signed-in session could keep calling admin APIs until the session expired.
- **What was done:** Admin requests now refresh the account and end the session when `is_active` is false, including after soft-delete, on admin APIs and shared report routes.
- **What was tested:** Inactive-admin tests, sibling admin/report suites, full `composer test` (340 passed), routes smoke, frontend build, and local deactivate/soft-delete/self-deactivation HTTP checks all passed. Live staging deactivation was not applicable because the fix was not deployed.
- **Why closed:** All acceptance criteria passed on the working tree.
- **Closed at (UTC):** 2026-12-29 15:20
---

# Admin access can continue after an account is deactivated

## GitHub Issue
- **Issue:** https://github.com/Luipy56/laravel-ecommerce/issues/62
- **Number:** #62
- **Labels:** security, security-police
- **Created:** 2026-12-28T01:29:55Z

## Problem / goal
When an operator deactivates an admin account, a new login is refused, but an already signed-in session could keep calling admin APIs until the session expired. Deactivation (including the admin soft-delete path) must drop that access immediately.

Affected paths: `app/Http/Controllers/Api/AdminAdminController.php`, `app/Http/Controllers/Api/AdminAuthController.php`, `routes/api.php` (`auth:admin`), plus the shared `auth.client_or_admin` report endpoint.

Do not copy credentials, tokens, or operator-mail detail into this task, commits, or comments.

## High-level instructions for coder
- Read the full issue at https://github.com/Luipy56/laravel-ecommerce/issues/62
- Identify affected paths under app/, routes/, resources/js/, database/, tests/
- Implement minimal, on-scope changes for laravel-ecommerce
- Follow .cursor/rules/project-standards.mdc and i18n (ca/es/en)
- Add **Testing instructions** before renaming to UNTESTED-

## Testing instructions
1. Automated: `php artisan test --filter=InactiveAdminAccessTest`. Expect all green. Also run `php artisan test --filter='AdminUserJourneyTest|AdminDefaultCredentialsTest|ReportSummaryTest'` to confirm active admins still work.
2. Login as an active admin and confirm `GET /api/v1/admin/settings` returns 200.
3. Deactivate that admin from another operator account (`PUT /api/v1/admin/admins/{id}` with `is_active: false`, or `DELETE /api/v1/admin/admins/{id}`). The deactivated admin’s next `GET /api/v1/admin/settings` and `GET /api/v1/reports/summary` must return 401. A new login with the same credentials must return 422.
4. Reactivate is out of scope; an inactive account must stay blocked until `is_active` is true again.
5. Self-deactivation: if the signed-in operator deactivates their own account, that response may still succeed, but the next admin API call must be 401.
6. Do not run `migrate:fresh`, `db:wipe`, or seed against stage/prod.

## Implementation notes
- `EnsureAdminIsActive` refreshes the admin on each web/API request and ends the admin session when `is_active` is false.
- Admin API routes also run `EnsureAdminIsActive` after `auth:admin`. `AuthenticateClientOrAdmin` rejects an inactive admin on shared report routes.
- Soft delete still sets `is_active` to false; later requests cannot use that session.

## References
- Repo: https://github.com/Luipy56/laravel-ecommerce
- Agent loop: docs/agent-loop.md

## Test report

### 1. Date/time (UTC) and log window
- Start: **2026-12-29 15:15:26 UTC**
- End: **2026-12-29 15:18:52 UTC**
- Log window: `storage/logs/laravel.log` from 15:15:26 to 15:18:52 UTC

### 2. Environment
- Branch: `autoagents` (working tree includes uncommitted #61–#64 changes)
- PHP **8.4.29**, Laravel **12.53.0**, Node **v22.23.4**
- Host `.env`: `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=sqlite`
- PHPUnit: `APP_ENV=testing`, SQLite `:memory:`
- App version: `package.json` **0.2.76**
- Staging container does **not** contain `EnsureAdminIsActive.php` (code not deployed)
- HTTP checks used disposable SQLite `/tmp/tester-6164.sqlite`. Stage/prod DBs were not wiped or seeded.

### 3. What was tested
- `php artisan test --filter=InactiveAdminAccessTest`
- `php artisan test --filter='AdminUserJourneyTest|AdminDefaultCredentialsTest|ReportSummaryTest'`
- Full `composer test`, `routes:smoke`, `npm run build`
- Local HTTP: active admin settings 200; deactivate via `PUT /api/v1/admin/admins/{id}` and `DELETE`; next settings/reports 401; new login 422; self-deactivation then next API 401

### 4. Results

| Criterion | Result | Evidence |
|-----------|--------|----------|
| `InactiveAdminAccessTest` | **PASS** | 5 passed. Inactive login 422; active admin settings/reports 200; session blocked after deactivation; operator deactivation; soft delete |
| `AdminUserJourneyTest\|AdminDefaultCredentialsTest\|ReportSummaryTest` | **PASS** | Active admins still authenticate and call admin/report APIs |
| Full `composer test` | **PASS** | 340 passed, 5 skipped, 1574 assertions |
| Active admin `GET /api/v1/admin/settings` → 200 | **PASS** | Local unique-password operator `tester62a` settings **200**; reports **200** |
| After another operator sets `is_active: false`, next settings and reports → 401; new login → 422 | **PASS** | `PUT .../admins/5` `is_active: false`; next `GET /api/v1/admin/settings` **401**; `GET /api/v1/reports/summary` **401**; login **422** `Invalid credentials` |
| Soft-delete path (`DELETE /api/v1/admin/admins/{id}`) blocks later API use | **PASS** | Local `tester62d` next settings **401**. PHPUnit `test_soft_delete_deactivates_admin_and_blocks_later_api_use` |
| Inactive account stays blocked | **PASS** | PHPUnit + local login remains 422 after deactivation. Reactivation was not performed |
| Self-deactivation: response may succeed, next admin API → 401 | **PASS** | `PUT` own account **200** `is_active: false`; next `GET /api/v1/admin/settings` **401** |
| `routes:smoke` / `npm run build` | **PASS** | No HTTP 500; Vite build succeeded |
| Manual staging deactivation after deploy | **N/A** | Fix not in staging image. No live operator was deactivated |

### 5. Overall
**PASS**

### 6. URLs tested
- `http://127.0.0.1:8766/api/v1/admin/login`
- `http://127.0.0.1:8766/api/v1/admin/settings`
- `http://127.0.0.1:8766/api/v1/admin/admins` (create/update/delete)
- `http://127.0.0.1:8766/api/v1/reports/summary`
- `https://stage-serra.ldeluipy.es/up` → 200 (deploy status only)

### 7. Relevant log excerpts
- `[2026-12-29 15:16:13] testing.ERROR: Invalid API Key provided: sk_test_x` (unrelated Stripe dummy key in PHPUnit)
- No `local.ERROR` during the inactive-admin HTTP window
