# HOLD — Require email verification before account is usable

## GitHub Issue
- **Issue:** none (operator request via Maestro / Discord)
- **Number:** #0

## Status / operator lock
**DO NOT IMPLEMENT YET.** Operator approved the *direction* but asked to hold application until behaviour is confirmed.

When un-held later: rename/proceed as a normal FEAT after Maestro/operator says go.

## Problem / goal
Today register creates `clients.is_active = true` and logs the user in immediately. Email verification exists (`client.verified` middleware) but **login does not require** a verified email.

Desired direction (when approved): account must not be fully usable until `login_email` is verified (and/or `is_active` stays false until verify).

## Current behaviour (as of task authoring — do not change until un-held)
- `POST register` → `is_active=true`, session login, `email_verified=false`.
- `POST login` → `Auth::attempt` on email/password only; **`is_active` is not checked**.
- Unverified clients **can log in**; they get `403` + `email_not_verified` on routes under `auth` + `client.verified` (checkout, favorites, profile edits, etc.). They can still logout, resend verification, and read some profile routes under plain `auth`.

## What would happen if we only set `is_active=false` until verify (without other changes)
- **Login would still succeed** with the current code, because login ignores `is_active`.
- Register would need to stop auto-login (or login would create a session for an “inactive” user).
- To actually block login, coder must **also** reject inactive (and/or unverified) clients in `AuthController::login` (and Google OAuth path), and decide UX: soft message “verify your email” vs generic auth.failed.

## High-level instructions for coder (WHEN UN-HELD ONLY)
- Pick explicit product rule with operator if still ambiguous:
  - **A:** Keep `is_active=true`; block login until `hasVerifiedEmail()`; no session on register until verified.
  - **B:** `is_active=false` until verify; block login when `!is_active`; flip active on verification link.
- Apply consistently to password login + Google OAuth registration/login.
- On successful email verify: set verified (+ activate if B), then allow login / optional auto-login via signed link.
- Feature tests for: register no session (or inactive); login blocked until verify; verify then login OK; verified middleware still coherent.
- i18n for new messages; no secrets; no destructive DB ops.

## Acceptance criteria (WHEN UN-HELD ONLY)
- [ ] Operator confirmed A vs B
- [ ] Unverified/inactive cannot obtain a usable storefront session for checkout
- [ ] Verified users unchanged
- [ ] Tests cover register/login/verify paths

## Testing instructions
(to be filled when implementation is authorized)
