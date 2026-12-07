---
## Closing summary (TOP)

- **What happened:** Register API was open to bots with no honeypot friction; operator requested an invisible anti-bot field.
- **What was done:** Added a hidden `website` honeypot on `RegisterPage` and benign 200 fake-success (no client/session) when filled in `AuthController::register`, plus Feature tests.
- **What was tested:** `RegisterHoneypotTest` + regression (`ClientEmailVerificationTest`) and related register suite — overall PASS (15 passed / 59 assertions with Turnstile suite); live UI N/A.
- **Why closed:** All acceptance criteria passed; tester overall PASS.
- **Closed at (UTC):** 2026-12-07 15:25
---

# Register form honeypot (anti-bot)

## GitHub Issue
- **Issue:** none (operator request via Maestro / Discord)
- **Number:** #0

## Problem / goal
Bots can POST `/api/v1/register` without friction. Add a **honeypot** field on the client registration form and reject filled honeypots on the API (same pattern as amvara.de contact anti-spam).

**Out of scope:** rate-limit/throttle on register (operator declined). Cloudflare Turnstile is a **separate** FEAT.

## High-level instructions for coder
- Add a honeypot input on `RegisterPage` / admin-equivalent registration UI (name e.g. `website` or `company_url` — not a real client field). Hide with CSS off-screen / 1×1 / `aria-hidden` + `tabindex="-1"`; **do not** use only `type="hidden"`.
- Never show the honeypot label to humans; no i18n string required in the visible form.
- `AuthController::register`: if honeypot is non-empty, return a benign success-shaped or generic validation failure **without creating** a `Client` (prefer fake-success `200` with no session, or `422` without leaking “bot detected”; pick one and document in Testing instructions).
- Cover with a Feature test: filled honeypot → no new client row; empty honeypot → normal register still works.
- Follow `.cursor/rules/project-standards.mdc`. No secrets. No destructive DB commands.
- Work on integration branch `autoagents`; do **not** merge to `master`/`prod` unless asked.

## Acceptance criteria
- [x] Honeypot on register UI, invisible to humans
- [x] Backend rejects/ignores bot-filled honeypot without creating clients
- [x] Empty honeypot: registration unchanged for real users
- [x] Feature test(s) added/updated
- [x] No secrets committed; i18n only if a user-visible string is added

## Implementation notes
- Field name: `website` (not a real Client attribute).
- Behaviour on filled honeypot: HTTP **200** JSON `{ success: true, data: { id: 0, ... } }` — **no** `Client` row, **no** session / `Auth::login`. Does not leak “bot detected”.
- Empty or missing `website`: normal register (`201` + client + session) unchanged.
- UI: off-screen input on `RegisterPage` (`aria-hidden`, `tabIndex={-1}`, not `type="hidden"`). No admin public-register UI exists.

## Testing instructions
1. **Automated:** `php artisan test --filter=RegisterHoneypotTest` (or `composer test`) — expects: filled `website` → 200, `data.id` 0, no client, guest; empty/missing `website` → 201 + client created.
2. **Manual UI (stage or local):** open `/register`, confirm no visible “website” field; register a real user with empty honeypot → account created and redirected to verify-email as before.
3. **Manual API bot check:** `POST /api/v1/register` with a valid-looking body **and** `"website": "https://spam.example"` → HTTP 200, `success: true`, `data.id` 0; confirm that email does **not** appear in `clients` and you are not logged in (`GET /api/v1/user` → `data: null` without prior session).
4. **Regression:** existing register Feature tests (`ClientEmailVerificationTest`, etc.) still pass without sending `website`.

## Test report

1. **Date/time (UTC):** 2026-12-07 15:23:46 – 15:24:33 UTC. Log window: same.
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, `APP_ENV=local` (local `.env` has empty `APP_KEY`; PHPUnit uses `phpunit.xml` key). Disposable SQLite via Feature tests (`RefreshDatabase`). No migrate:fresh / wipe on prod/stage.
3. **What was tested:**
   - `php artisan test --filter='RegisterHoneypotTest|RegisterTurnstileTest|ClientEmailVerificationTest'`
   - Code review of `RegisterPage.jsx` honeypot markup
   - `npm run build` (shared JS change with Turnstile task)
   - Manual live `POST` to `127.0.0.1:8000` not possible (no local HTTP server)
4. **Results (acceptance / instructions):**
   - Honeypot on register UI, invisible to humans — **PASS** (off-screen `absolute -left-[9999px]`, `aria-hidden`, `tabIndex={-1}`, not `type="hidden"`)
   - Backend filled honeypot → benign 200, `data.id` 0, no client, guest — **PASS** (`RegisterHoneypotTest::test_filled_honeypot_does_not_create_client`)
   - Empty / missing honeypot → normal 201 + client — **PASS** (empty + missing cases)
   - Feature tests added — **PASS** (3/3)
   - Regression `ClientEmailVerificationTest` without `website` — **PASS** (4/4)
   - No secrets; no new user-visible i18n for honeypot — **PASS**
   - Manual UI `/register` live — **N/A** (no local server); static review covers invisibility
   - Manual API bot POST live — **N/A** (covered by Feature test)
5. **Overall: PASS**
6. **URLs tested:** N/A (automated Feature HTTP); routes present: `POST /api/v1/register`
7. **Log excerpts:** Local `storage/logs/laravel.log` shows pre-existing `routes:smoke` noise from incomplete local env (empty `APP_KEY` / missing sessions table). No honeypot-related application errors in the test window. PHPUnit: 15 passed (59 assertions) for combined register suite.
