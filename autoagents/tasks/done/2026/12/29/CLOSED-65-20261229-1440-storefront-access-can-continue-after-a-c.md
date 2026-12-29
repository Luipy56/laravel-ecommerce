---
## Closing summary (TOP)

- **What happened:** A deactivated customer could keep using an existing storefront session and could still authenticate, so account deactivation did not immediately revoke shop access.
- **What was done:** Access revocation was added for inactive clients: password and Google sign-in are blocked, password reset does not restore access, and protected storefront APIs return unauthenticated after the client is set inactive.
- **What was tested:** Tester overall **PASS**: focused `InactiveClientAccessTest|GoogleOAuthTest` (12 passed), full `composer test` (319 passed, 5 skipped), routes smoke without HTTP 500, `npm run build` succeeded; local curl confirmed inactive login 422, session drop, 401 on profile/orders/checkout/export, and login restored after reactivation. Manual staging deactivation was N/A because the fix is not yet deployed.
- **Why closed:** All automated and local acceptance criteria passed; tester report marked overall PASS.
- **Closed at (UTC):** 2026-12-29 14:50
---

# Storefront access can continue after a customer account is deactivated

## GitHub Issue
- **Issue:** https://github.com/Luipy56/laravel-ecommerce/issues/65
- **Number:** #65
- **Labels:** security, security-police
- **Created:** 2026-12-28T01:39:46Z

## Problem / goal
Report-only trial. No public PoC. Detail goes to the operator mail, not this issue.  security-police: client-inactive-session-not-revoked  Severity: high Confidence: high Path: `app/Http/Controllers/Api/AuthController.php`, `app/Http/Controllers/Auth...

## High-level instructions for coder
- Read the full issue at https://github.com/Luipy56/laravel-ecommerce/issues/65
- Identify affected paths under app/, routes/, resources/js/, database/, tests/
- Implement minimal, on-scope changes for laravel-ecommerce
- Follow .cursor/rules/project-standards.mdc and i18n (ca/es/en)
- Add **Testing instructions** before renaming to UNTESTED-

## References
- Repo: https://github.com/Luipy56/laravel-ecommerce
- Agent loop: docs/agent-loop.md

## Testing instructions
- Automated: `php artisan test --filter='InactiveClientAccessTest|GoogleOAuthTest'` and full `composer test`. Expect inactive password login **422** with `auth.account_inactive`; Google callback redirect `oauth=error&code=account_inactive`; after deactivation, `GET /api/v1/user` returns `data: null` and profile/orders/checkout/export return **401**.
- Manual (staging, after deploy): sign in as a customer, then in admin set that client **Actiu = No**. Reload the storefront: session must drop; password and Google sign-in must fail; forgot/reset password must not restore access. Reactivate the client and confirm login works again.
- Do **not** run `migrate:fresh`, `db:wipe`, or seeders on stage/prod.

## Test report

### 1. Date/time (UTC) and log window
- Start: **2026-12-29 14:47:01 UTC**
- End: **2026-12-29 14:49:07 UTC**
- Log window: `storage/logs/laravel.log` from 14:47:01 to 14:49:07 UTC

### 2. Environment
- Branch: `autoagents` (working tree includes uncommitted #65 changes)
- PHP **8.4.29**, Laravel **12.53.0**, Node **v22.23.4**
- Host `.env`: `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=sqlite`
- PHPUnit: `APP_ENV=testing`, SQLite `:memory:`
- App version: `package.json` **0.2.73**
- Staging container (`serra-stage-app-1`): `APP_ENV=staging`; **does not** yet contain `EnsureClientIsActive.php` (code not deployed)

### 3. What was tested
- Task automated instructions: focused PHPUnit + full `composer test`
- Middleware/routes: `php artisan routes:smoke`
- Front-end: `npm run build` (`resources/js/` changed)
- Local HTTP against uncommitted code on `http://127.0.0.1:8766` with a disposable SQLite client (`tester65_inactive_flow@ietf.org`)
- Staging live URL probed only for deploy status / GET health; deactivation of real staging customers was **not** performed
- Checkout payment-method UI: **N/A** (auth/session task; checkout **401** covered by tests)

### 4. Results

| Criterion | Result | Evidence |
|-----------|--------|----------|
| `php artisan test --filter='InactiveClientAccessTest\|GoogleOAuthTest'` | **PASS** | 12 passed (64 assertions). Inactive password login 422 + `auth.account_inactive`. Google callback `oauth=error&code=account_inactive`. After deactivation: `GET /api/v1/user` `data: null`; profile/orders/checkout/export **401**. |
| Full `composer test` | **PASS** | 319 passed, 5 skipped, 1452 assertions, 22.97s. `RouteSmokeTest` passed. |
| Inactive password login **422** `auth.account_inactive` | **PASS** | PHPUnit + local `POST /api/v1/login` → **422**, message `This account is deactivated. Contact the shop if you need access.` |
| Google callback `oauth=error&code=account_inactive` | **PASS** | `GoogleOAuthTest::test_inactive_client_cannot_sign_in_with_google` |
| After deactivation, `GET /api/v1/user` → `data: null` | **PASS** | PHPUnit + local cookie session: `{"success":true,"data":null}` |
| After deactivation, profile/orders/checkout/export **401** | **PASS** | PHPUnit + local: profile/export/orders/checkout all **401** `Unauthenticated.` |
| Forgot/reset password must not restore access | **PASS** | PHPUnit; local forgot **422**; reset **422** invalid token; password hash unchanged |
| Reactivate and login works again | **PASS** | Local: after `is_active=1`, `POST /api/v1/login` **200** `success: true` |
| `php artisan routes:smoke` (no HTTP 500) | **PASS** | After additive `php artisan migrate` on **local sqlite only** (pending `key_colors` etc.): `All checked GET routes returned a non-500 status.` First host smoke failed only because sqlite lacked `key_colors` (unrelated to this fix). |
| `npm run build` | **PASS** | Vite build succeeded (`public/build/assets/app-DVeM5jjZ.js`) |
| Manual staging after deploy (admin Actiu = No, reload, Google, forgot/reset) | **N/A** | Task says *after deploy*. Staging image does not include this fix. No real customer was deactivated. |
| Checkout `/checkout` payment methods | **N/A** | No payments UI change |

### 5. Overall
**PASS**

### 6. URLs tested
- `http://127.0.0.1:8766/up` → 200
- `http://127.0.0.1:8766/` → 200
- `http://127.0.0.1:8766/login` → 200
- `http://127.0.0.1:8766/api/v1/login` (active **200**, inactive **422**, reactivated **200**)
- `http://127.0.0.1:8766/api/v1/user` (active user object; after deactivation `data: null`)
- `http://127.0.0.1:8766/api/v1/profile`, `/profile/export`, `/orders`, `POST /orders/checkout` (active **200**, after deactivation **401**)
- `http://127.0.0.1:8766/api/v1/forgot-password` → **422**
- `http://127.0.0.1:8766/api/v1/reset-password` → **422**
- `https://stage-serra.ldeluipy.es/up` → 200
- `https://stage-serra.ldeluipy.es/api/v1/key-colors` → 200 (deployed app; fix not live)
- Browser MCP could not reach `127.0.0.1:8766` (`ERR_CONNECTION_REFUSED`); local verification used curl + PHPUnit

### 7. Relevant log excerpts
- PHPUnit Google CSRF/session expiry during smoke is expected: `[2026-12-29 14:47:33] testing.WARNING: google_oauth_callback_failed {"code":"session_expired"...}`
- First host `routes:smoke` (stale local sqlite, **before** additive migrate): `[2026-12-29 14:47:43] local.ERROR: SQLSTATE[HY000]: General error: 1 no such table: key_colors`
- After migrate, host smoke had **no** HTTP 500
- No `local.ERROR` in the HTTP check window after 14:48 UTC related to inactive-client endpoints
- Staging `routes:smoke` on **currently deployed** code reported `GET /feeds/google-merchant.xml` → 500 (`syntax error, unexpected identifier "version"` in `google-merchant.blade.php`). Out of scope for #65; host smoke of this working tree returned 200 for that feed

