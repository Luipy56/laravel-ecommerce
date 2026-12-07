# Register + checkout: legal consents (privacy, marketing, terms of sale)

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Luipy)
- **Number:** #0

## Problem / goal
Registration currently requires **privacy** only (+ optional marketing). Checkout does not require acceptance of **terms of sale**. For LSSI/RGPD/TRLGDCU storefront UX we need clear, separate checkboxes (AEPD: privacy ≠ marketing ≠ contract terms).

## Operator UX decision
- **Register:** mandatory **privacy policy**; optional **marketing** (newsletter/promos). Do **not** force terms of sale at register (reduces friction).
- **Checkout (confirm purchase):** mandatory acceptance of **terms of sale** (link to `/terms`), plus short privacy reminder/link if not already redundant.
- Links must open the shop legal pages from FEAT `1706` (`/privacy-policy`, `/terms`; legal notice/cookies as footer only).

## High-level instructions for coder
- `RegisterPage`: keep privacy required + marketing optional; ensure links work; record consents in `client_consents` as today (privacy_policy / marketing). Do not add terms-of-sale as register hard-block unless product already does.
- `CheckoutPage` (and any order-pay path that finalizes a first purchase if needed): require unchecked-by-default checkbox “I accept the Terms of Sale” with link to `/terms`; block submit without it; persist acceptance if there is an existing consent/audit pattern (prefer `client_consents` type e.g. `terms_of_sale` + version from `app.privacy_policy_version` or a dedicated terms version key).
- Custom solution form: keep privacy (+ marketing if present); align wording with EN legal pack.
- Backend: validate flags where appropriate; do not trust client-only.
- i18n: EN first for new strings; ca/es keys required for UI (can mirror EN until 1708 if needed, but UI must not show missing-key garbage).
- Feature tests for register + checkout consent gates.
- Follow project standards; no destructive DB ops.

**Depends on:** FEAT-0-20261207-1706 (routes/pages exist). If 1706 not merged yet, implement against planned routes `/privacy-policy` and `/terms` and note dependency.

## Out of scope
- Writing full legal page bodies (1706).
- Admin client anonymize (1705).

## Acceptance criteria
- [x] Register: privacy required, marketing optional, separate checkboxes
- [x] Checkout: terms of sale required before confirm; linked to `/terms`
- [x] Consents stored/auditable where the app already records consents
- [x] Tests cover reject paths
- [x] i18n without broken keys

## Implementation notes
- Register / Custom solution / Google OAuth privacy + optional marketing left as-is (already separate checkboxes + `client_consents`).
- Checkout: `acceptTermsOfSale` checkbox (default off) + privacy reminder links; submit disabled until checked; payload sends `accept_terms_of_sale: true`.
- API: `OrderController::checkout` validates `accept_terms_of_sale` as `required|accepted`; after payment-method availability check, creates `client_consents` row `type=terms_of_sale` with `config('app.terms_of_sale_version')` (env `TERMS_OF_SALE_VERSION`, default same as privacy version).
- Docs: `docs/gdpr-compliance.md` lists `terms_of_sale` + config keys.
- Tests: `tests/Feature/LegalConsentsTest.php`; existing checkout feature tests updated with the new flag.
- Package **0.2.49**.

## Testing instructions
1. **API register reject:** `POST /api/v1/register` without `accept_privacy` (or `false`) → **422** `accept_privacy`. With privacy (+ optional marketing) → **201** and `client_consents` rows for `privacy_policy` / optionally `marketing`; no `terms_of_sale`.
2. **API checkout reject:** authenticated client with non-empty cart; `POST /api/v1/orders/checkout` without `accept_terms_of_sale` → **422** validation error; cart remains `kind=cart`; no `terms_of_sale` consent.
3. **API checkout accept:** same payload with `accept_terms_of_sale: true` (and valid shipping/payment) → success; `client_consents` has `terms_of_sale` with configured version.
4. **UI register:** `/register` — privacy checkbox required, marketing optional, privacy link → `/privacy-policy`. Submit stays disabled until privacy is checked.
5. **UI checkout:** `/checkout` (logged in, cart with lines) — Terms of Sale checkbox unchecked by default, link → `/terms`, privacy reminder → `/privacy-policy`; confirm button disabled until terms checked; confirm modal only after terms + form validation.
6. **Automated:** `php artisan test --filter=LegalConsentsTest` (and ideally `CheckoutPaymentConfigTest` / `CustomerTransactionalEmailTest`). When JS changed: `npm run build`.
7. **No DB wipe:** do not run `migrate:fresh` / seed against prod or stage.
