---
## Closing summary (TOP)

- **What happened:** Client registration needed Cloudflare Turnstile protection with env-based keys and fail-closed behaviour on stage/prod.
- **What was done:** Added Turnstile widget + config endpoint, `TurnstileVerifier` siteverify, env placeholders, i18n, docs, and Feature tests with HTTP fakes.
- **What was tested:** `RegisterTurnstileTest` + honeypot/email-verification regression and `npm run build` — overall PASS; live UI with keys N/A.
- **Why closed:** All acceptance criteria passed; tester overall PASS.
- **Closed at (UTC):** 2026-12-07 15:25
---

# Cloudflare Turnstile on client registration

## GitHub Issue
- **Issue:** none (operator request via Maestro / Discord)
- **Number:** #0

## Problem / goal
Protect `POST /api/v1/register` with **Cloudflare Turnstile** (preferred over reCAPTCHA). Site/secret keys via env (never commit secrets).

**Depends on / pairs with:** register honeypot FEAT (can ship independently).
**Out of scope:** register throttle (declined). Email/`is_active` gate is a separate hold FEAT — do not implement here.

## High-level instructions for coder
- Add Turnstile widget on `RegisterPage` (and any other client register entry points).
- Backend: verify Turnstile token server-side (Cloudflare siteverify) before creating the client; fail closed if secret missing in production/staging.
- Config: e.g. `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY` (or `CLOUDFLARE_TURNSTILE_*`) documented in `.env.example` only as empty placeholders.
- Allow disabling in local/phpunit via config flag or null secret + explicit test bypass — Feature tests must not call the real Cloudflare API (HTTP fake / mock).
- i18n for any user-visible errors (ca/es/en).
- Follow project standards; work on `autoagents` branch; no merge to production unless asked.
- Document required env vars for ops in the task Testing instructions / short note under `docs/` only if the project already documents similar integrations.

## Acceptance criteria
- [x] Turnstile rendered on register UI when site key configured
- [x] Register API verifies token; invalid/missing token → no client created
- [x] Env placeholders in `.env.example`; no real secrets in git
- [x] Tests with faked siteverify
- [x] i18n for new user-facing strings

## Implementation notes
- Config: `config/services.php` → `turnstile.site_key` / `turnstile.secret_key` from `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY`.
- Verifier: `App\Services\Auth\TurnstileVerifier` — siteverify HTTP; skip when secret empty outside production/staging; **fail closed** if secret missing on production/staging.
- Request field: `turnstile_token` (also accepts `cf-turnstile-response`). Honeypot still short-circuits before Turnstile.
- SPA: `GET /api/v1/auth/turnstile-config` → `{ enabled, site_key }`; `TurnstileWidget` on `RegisterPage` loads Cloudflare script only when enabled.
- Docs: `docs/CONFIGURACION_TURNSTILE.md`.

## Testing instructions
1. **Automated:** `php artisan test --filter=RegisterTurnstileTest` (or `composer test`) — expects: config endpoint; testing without secret skips verify; missing/invalid token → 422 and no client; valid faked siteverify → 201; production without secret → 422; filled honeypot still bypasses Turnstile with benign 200.
2. **Regression:** `php artisan test --filter='RegisterHoneypotTest|ClientEmailVerificationTest'` still passes without sending a Turnstile token (testing env, empty secret).
3. **Manual UI (local with keys):** set `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY` in `.env`, open `/register`, confirm widget appears, complete challenge, register → verify-email flow as before. Without completing the challenge, API should return 422 with `auth.turnstile_failed`.
4. **Manual UI (local without keys):** widget hidden; register still works (same as before Turnstile).
5. **Ops:** on stage/prod, both keys must be set or register fails closed — see `docs/CONFIGURACION_TURNSTILE.md`.

## Test report

1. **Date/time (UTC):** 2026-12-07 15:23:46 – 15:24:33 UTC. Log window: same.
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, `APP_ENV=local`. Feature tests use SQLite + `RefreshDatabase` + `Http::fake` (no real Cloudflare calls).
3. **What was tested:**
   - `php artisan test --filter='RegisterHoneypotTest|RegisterTurnstileTest|ClientEmailVerificationTest'`
   - `npm run build` after `resources/js/` changes
   - Review of `.env.example`, `docs/CONFIGURACION_TURNSTILE.md`, i18n (lang + JS locales), `TurnstileWidget` hide-when-disabled
   - `routes:smoke` attempted (local env incomplete); new GET `api/v1/auth/turnstile-config` listed; Feature test covers config endpoint
4. **Results (acceptance / instructions):**
   - Turnstile config endpoint disabled without site key / exposes site key when set — **PASS**
   - Testing without secret skips verify; register works — **PASS**
   - Missing / invalid token → 422, no client — **PASS**
   - Valid faked siteverify → 201 — **PASS**
   - Production without secret → fail closed 422 — **PASS**
   - Filled honeypot short-circuits before Turnstile (benign 200, no HTTP to Cloudflare) — **PASS**
   - Env placeholders only; no secrets in git — **PASS** (`.env.example` commented empty keys; docs empty placeholders)
   - i18n ca/es/en for `auth.turnstile_failed` (+ JS `auth.turnstile_load_error`) — **PASS**
   - Widget returns `null` when not enabled — **PASS** (code review)
   - Regression honeypot + email verification without Turnstile token — **PASS**
   - Manual UI with/without keys — **N/A** (no local server / keys); automated + code review cover behaviour
   - `npm run build` — **PASS**
5. **Overall: PASS**
6. **URLs tested:** Feature tests hit `GET /api/v1/auth/turnstile-config`, `POST /api/v1/register`. Live browser N/A.
7. **Log excerpts:** No Turnstile/siteverify failures during PHPUnit (HTTP faked). Full-suite `routes:smoke` 500s on this host are environmental (empty `APP_KEY`, missing `sessions` table on local sqlite) and unrelated to this change; Feature tests for the new config route passed. Combined register suite: 15 passed (59 assertions).
