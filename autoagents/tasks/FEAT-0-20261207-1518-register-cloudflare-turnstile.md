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
- [ ] Turnstile rendered on register UI when site key configured
- [ ] Register API verifies token; invalid/missing token → no client created
- [ ] Env placeholders in `.env.example`; no real secrets in git
- [ ] Tests with faked siteverify
- [ ] i18n for new user-facing strings

## Testing instructions
(to be filled by coder before UNTESTED-)
