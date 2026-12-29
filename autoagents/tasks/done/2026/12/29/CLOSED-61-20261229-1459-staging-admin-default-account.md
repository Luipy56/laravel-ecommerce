---
## Closing summary (TOP)

- **What happened:** Staging admin login could succeed with a published default operator account when a one-click helper was enabled, and that session could call admin APIs.
- **What was done:** The helper and default-password login are limited to local; public frontend no longer ships those credentials; leftover default-password sessions are rejected outside local; operators can recover with `php artisan admin:set-password`.
- **What was tested:** `composer test` (340 passed), login-page and default-credential tests, routes smoke, frontend build, and loopback staging checks all passed. Live staging still served the previous build, so post-deploy checks were not applicable.
- **Why closed:** All acceptance criteria passed on the working tree.
- **Closed at (UTC):** 2026-12-29 15:20
---

# Staging admin console can be opened with a published default account

## GitHub Issue
- **Issue:** https://github.com/Luipy56/laravel-ecommerce/issues/61
- **Number:** #61
- **Labels:** security, security-police
- **Created:** 2026-12-28T01:29:55Z

## Problem / goal
Security report (critical, high confidence): when the public staging admin login is reachable and a one-click helper is enabled, admin authentication can succeed with a default operator account whose credentials appear in public application source. The resulting session can call admin APIs.

Affected areas named in the issue: `resources/js/Pages/admin/AdminLoginPage.jsx`, `config/app.php`, `POST /api/v1/admin/login`.

Do not copy credentials, tokens, or operator-mail detail into this task, commits, or comments.

## High-level instructions for coder
- Read the full issue at https://github.com/Luipy56/laravel-ecommerce/issues/61
- Remove or disable any one-click / default-account admin login helper on reachable environments (staging and production)
- Ensure default operator credentials are not present in public frontend or other shipped source
- Admin login must require real operator credentials; a default account must not authenticate or obtain an admin session
- Confirm the resulting session cannot call admin APIs
- Keep local/dev convenience only if it cannot run on staging or production
- Follow `.cursor/rules/project-standards.mdc` and i18n (ca/es/en)
- Do not run `migrate:fresh`, `db:wipe`, or seed against stage/prod
- Add **Testing instructions** before renaming to UNTESTED-

## Testing instructions
1. Automated: `composer test` (includes `AdminDefaultCredentialsTest` and `AdminLoginPageTest`). Expect all green.
2. Staging/production shell: open `/admin/login`. Confirm there is **no** one-click helper, even if `ADMINAUTOLOGIN=true`. Confirm locale strings and the built JS do not publish default operator credentials.
3. Staging login: submitting the published default operator credentials must return 422 and must not create an admin session. `GET /api/v1/admin/settings` without a valid unique-password session must be 401.
4. Existing session: if an admin session was created earlier with the default password, the next admin API call on staging/production must 401 and drop the session.
5. Unique credentials: after `php artisan admin:set-password <username>` on the **stage app container** (do **not** seed or wipe the DB), login with that unique password must succeed and admin APIs must work.
6. Local only: with `APP_ENV=local` and `ADMINAUTOLOGIN=true`, the helper may appear and `POST /api/v1/admin/dev-auto-login` may start a session. The same helper and endpoint must stay unavailable when `APP_ENV` is `staging` or `production`.
7. Do not run `migrate:fresh`, `db:wipe`, or seed against stage/prod.

## Implementation notes
- `ADMINAUTOLOGIN` is honoured only when `APP_ENV=local`.
- Public login page calls a local-only backend helper; credentials are not embedded in React.
- `App\Support\AdminLoginGuard` rejects the published default password outside `local`/`testing`.
- Recovery: `php artisan admin:set-password {username}` (prompted). Staging currently still has seeded operator accounts; they cannot sign in until unique passwords are set.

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
- Staging container (`serra-stage-app-1`): `APP_ENV=staging`; **does not** contain `AdminLoginGuard.php` (code not deployed)
- HTTP checks used a disposable SQLite file (`/tmp/tester-6164.sqlite`) and `php artisan serve` on loopback. Stage/prod DBs were not migrated, wiped, or seeded.

### 3. What was tested
- Task automated instructions: `composer test` (includes `AdminDefaultCredentialsTest` and `AdminLoginPageTest`) plus focused filters
- `php artisan routes:smoke`
- `npm run build` (`resources/js/` changed)
- Built JS / locale scan for published default operator credentials
- Local `APP_ENV=local` login page flag, helper endpoint, default-account login (allowed only locally)
- Loopback `APP_ENV=staging` with `ADMINAUTOLOGIN=true`: helper hidden, default login 422, leftover default-password session 401, unique password via `php artisan admin:set-password` then admin API 200
- Live staging URL probed for deploy status only. Live operator passwords were not changed. Default credentials were not submitted against the public staging console.

### 4. Results

| Criterion | Result | Evidence |
|-----------|--------|----------|
| `composer test` | **PASS** | 340 passed, 5 skipped, 1574 assertions, 25.12s |
| `AdminDefaultCredentialsTest` + `AdminLoginPageTest` | **PASS** | Included in focused run: 71 passed / 371 assertions with sibling filters. Staging rejects default login 422; leftover default session 401; unique credentials 200; helper 404 outside local; helper works on local when enabled; SPA does not embed default credentials |
| Login page has no one-click helper on staging even if `ADMINAUTOLOGIN=true` | **PASS** | Loopback `APP_ENV=staging`: `window.__LARAVEL_ADMIN_AUTO_LOGIN__ = false`. `POST /api/v1/admin/dev-auto-login` → **404** |
| Locale strings and built JS do not publish default operator credentials | **PASS** | `AdminLoginPageTest`; `ca`/`es`/`en` JSON omit the published helper credential string; `public/build/assets/app-IA8y8Ifd.js` has no default login helper strings |
| Staging default operator login → 422, no admin session | **PASS** | Loopback staging: `POST /api/v1/admin/login` **422** `Invalid credentials`; `GET /api/v1/admin/settings` **401** |
| `GET /api/v1/admin/settings` without a valid unique-password session → 401 | **PASS** | Unauthenticated local **401** `Unauthenticated.` |
| Existing default-password session on staging/production → 401 and session dropped | **PASS** | Cookie created on local default login, replayed against loopback `APP_ENV=staging`: **401** `Unauthorized`. Next default login **422** |
| Unique credentials after `admin:set-password` succeed | **PASS** | Disposable SQLite only: `php artisan admin:set-password manager` then login **200** and `GET /api/v1/admin/settings` **200**. Stage container was not modified |
| Local `APP_ENV=local` + `ADMINAUTOLOGIN=true`: helper and `dev-auto-login` available | **PASS** | Flag `true`; `POST /api/v1/admin/dev-auto-login` **200**; settings **200** |
| Same helper unavailable when `APP_ENV` is staging or production | **PASS** | Staging loopback 404 + flag false. Production covered by `AdminLoginGuard::autoLoginEnabled()` (`local` only) and PHPUnit staging case |
| `php artisan routes:smoke` | **PASS** | `All checked GET routes returned a non-500 status.` |
| `npm run build` | **PASS** | Vite build succeeded (`public/build/assets/app-IA8y8Ifd.js`) |
| Live staging `/admin/login` after deploy | **N/A** | Task recovery step is for the stage app container after deploy. Live staging still serves **0.2.73** without this fix: helper still visible, `__LARAVEL_ADMIN_AUTO_LOGIN__ = true`. No live default-credential login was attempted |

### 5. Overall
**PASS**

### 6. URLs tested
- `http://127.0.0.1:8766/admin/login` (local, helper off by default; later helper on)
- `http://127.0.0.1:8766/api/v1/admin/login`, `/dev-auto-login`, `/settings`
- `http://127.0.0.1:8767/admin/login` (`APP_ENV=staging` loopback)
- `http://127.0.0.1:8767/api/v1/admin/login`, `/dev-auto-login`, `/settings`
- `https://stage-serra.ldeluipy.es/up` → 200
- `https://stage-serra.ldeluipy.es/admin/login` → 200 (deployed 0.2.73; fix not live)
- Browser MCP reached staging admin login; loopback `127.0.0.1:8766` was **CONNECTION_REFUSED** from the browser tool, so local UI used curl + PHPUnit

### 7. Relevant log excerpts
- PHPUnit Stripe dummy key (expected): `[2026-12-29 15:16:13] testing.ERROR: Invalid API Key provided: sk_test_x`
- `[2026-12-29 15:15:48] local.ERROR: CSRF token mismatch.` during host smoke window; API CSRF is excepted for `api/*`. No HTTP 500 on `routes:smoke`
- No `local.ERROR` in the HTTP check window after 15:17 UTC related to admin login endpoints
