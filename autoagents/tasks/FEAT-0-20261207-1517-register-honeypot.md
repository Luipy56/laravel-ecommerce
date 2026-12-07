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
- [ ] Honeypot on register UI, invisible to humans
- [ ] Backend rejects/ignores bot-filled honeypot without creating clients
- [ ] Empty honeypot: registration unchanged for real users
- [ ] Feature test(s) added/updated
- [ ] No secrets committed; i18n only if a user-visible string is added

## Testing instructions
(to be filled by coder before UNTESTED-)
