---
## Closing summary (TOP)

- **What happened:** Shop needed complete English legal surfaces (LSSI/RGPD/TRLGDCU) with correct company identity and no empty states.
- **What was done:** Added `/legal-notice` and `/cookies`, rewrote privacy and terms of sale EN content, fixed CIF to B67344291, wired footer/cookie-banner links, and upserted terms via additive migration.
- **What was tested:** Stage SPA pages, footer/banner, migrate upsert, `LegalPagesContentTest` (3/71), and `npm run build` — overall PASS.
- **Why closed:** All acceptance criteria passed.
- **Closed at (UTC):** 2026-12-07 16:38
---

# Legal pages pack (English first) — aviso legal, privacy, cookies, terms of sale

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Luipy)
- **Number:** #0

## Problem / goal
Shop needs complete legal surfaces (LSSI + RGPD/LOPDGDD + TRLGDCU distance selling), **no empty states**, no generic “[fill later]” except the allowed marker **`[POR ESPECIFICAR]`** for fields still pending client confirmation.

**Language rule (operator):** author all new/updated legal **body text in English first** in this FEAT. Catalan/Spanish translation is a **separate** FEAT (`FEAT-0-20261207-1708-…`). Do not block this task waiting for CA/ES.

**Shop React is source of truth.** Aligning `/web/` static PHP is a later FEAT.

## Confirmed company identity (use exactly)
- Legal name: **SERRALLERIA SOLIDARIA S.L.**
- CIF: **B67344291**
- Registry: Registro Mercantil de Barcelona, Tomo 46725, folio 199, Hoja B-528978, Inscripción 1
- Representative: Juan José Gutiérrez
- Address: Calle Diputació, 426, 4rt 2ª, C.P. 08013 Barcelona
- Phone: +34 600 500 517
- Email: empresa@serralleriasolidaria.cat
- Site: https://serralleriasolidaria.cat (shop + /web/)

## Confirmed commercial facts for Terms of Sale
- Shipping zone: **Barcelona area**. Order before midday → typically next day; otherwise within the same week.
- Payment methods to mention: **Stripe** (card), **bank transfer**, **Revolut** (and any other methods already enabled in shop settings / `PAYMENTS_CHECKOUT_METHODS` — document accurately from live config; do not invent Bizum/PayPal unless actually offered).
- Marketing: optional newsletter / promo email (opt-in).

## Use `[POR ESPECIFICAR]` only for
- DPO (Delegado de Protección de Datos): name/email if any — else state none / omit section when unknown → mark `[POR ESPECIFICAR]`
- Withdrawal: whether standard catalogue goods have 14-day withdrawal; whether bespoke / personalized solutions are excluded — `[POR ESPECIFICAR]` until admin answers
- Who pays return shipping; refund delay after return — `[POR ESPECIFICAR]`
- Extra commercial warranty beyond legal 3-year consumer guarantee — `[POR ESPECIFICAR]`

Do **not** leave blank pages or “Terms not configured” empty UI for EN.

## High-level instructions for coder
1. **Legal notice (Aviso legal / LSSI)** — new shop route e.g. `/legal-notice` (EN copy). Identity + site use conditions (adapted from `/web/avislegal`, fixing empty company name and wrong CIF `B-67344291302` → `B67344291`). Not a substitute for Terms of Sale.
2. **Privacy policy** — rewrite/update `/privacy-policy` EN content for **ecommerce reality**: contract + legal obligation bases (not consent-only); processors (Stripe, Revolut, bank transfer ops, hosting, email, analytics if consented); retention aligned with `docs/gdpr-compliance.md`; rights + AEPD; international transfers where applicable. Fix CIF/name. Remove obsolete RD 1720/2007 focus.
3. **Cookie policy** — new `/cookies` page EN: real cookies used by the shop (session, consent, GTM/GA if present — check `CookieConsentBanner` / analytics docs). **No** “browse = consent”. Link from footer + cookie banner.
4. **Terms of sale / CGV** — fill shop terms (Admin `terms_en` / seeder / code source of truth) with full distance-selling content: order steps, prices/VAT, payment, shipping (Barcelona facts above), withdrawal / returns with `[POR ESPECIFICAR]` where needed, warranties, liability, complaints, ODR link (EU), governing law. Ensure `/terms` never shows empty for EN.
5. Footer: links to legal notice, privacy, cookies, terms.
6. Update `docs/gdpr-compliance.md` controller name/CIF if still wrong.
7. i18n keys: EN complete; for ca/es either keep existing keys pointing to EN temporarily **or** leave a short note that 1708 will translate — prefer EN strings in `en.json` and ensure UI does not break in ca/es (fallback to EN body is OK for this FEAT only if documented).
8. No secrets; no destructive DB commands.

**Depends on:** none.  
**Blocks:** consent FEAT 1707 (needs stable routes); translate FEAT 1708; static-web align 1709.

## Out of scope
- Admin client edit/anonymize (1705).
- Register/checkout checkbox wiring (1707) — pages/links only here.
- CA/ES legal translation (1708).
- Revolut payment gateway implementation (mention in legal text only).

## Acceptance criteria
- [x] `/legal-notice`, `/privacy-policy`, `/cookies`, `/terms` usable with complete EN content
- [x] Identity uses SERRALLERIA SOLIDARIA S.L. + B67344291
- [x] No “terms not configured” empty for English
- [x] Pending commercial/privacy facts use visible `[POR ESPECIFICAR]` only where listed above
- [x] Footer (+ cookie UI) links correct
- [x] Tests/smoke as appropriate; `npm run build` if FE changed

## Implementation notes
- New SPA routes: `/legal-notice` (`LegalNoticePage`), `/cookies` (`CookiePolicyPage`); privacy rewritten (LSSI site-use sections moved to legal notice); terms from `database/data/legal/terms_en.txt` via seeder + additive migration `2026_12_07_170600_upsert_shop_terms_of_sale_en` (upserts `terms_en`/`terms_ca`/`terms_es` — CA/ES temporarily EN until FEAT-1708).
- Payment methods documented from `config/payments.php`: **Stripe (card; Bizum may appear via Stripe Checkout when configured), PayPal, Revolut**. Standalone **bank transfer** is not in current `PAYMENTS_CHECKOUT_METHODS` (removed earlier); privacy note mentions bank only if re-enabled.
- CIF fixed everywhere from `B-67344291302` → `B67344291`. Footer links: legal notice, privacy, cookies, terms + cookie settings. Cookie banner links to `/cookies` and privacy. Sitemap includes the four shop legal URLs.
- i18n: EN legal bodies complete; ca/es UI chrome labels localized; legal **body** keys temporarily EN (1708 translates). `app.privacy_policy_version` default `2026-12-07`.
- Tests: `tests/Feature/LegalPagesContentTest.php`. `npm run build` OK.

## Testing instructions
1. **Migrate (stage/prod-safe upsert):** `php artisan migrate` — confirms `shop_settings` keys `terms_en` (and ca/es) contain SERRALLERIA SOLIDARIA S.L. + CIF B67344291 and `[POR ESPECIFICAR]` markers; no wipe/seed required.
2. **SPA pages (EN locale):** open `/legal-notice`, `/privacy-policy`, `/cookies`, `/terms` — each shows full EN content (not empty / “not configured”); identity CIF is **B67344291** (never `B-67344291302`).
3. **Footer + banner:** footer has Legal notice, Privacy, Cookies, Terms of sale; cookie banner links to Cookie policy + Privacy; “continued browsing ≠ consent” wording present.
4. **PHPUnit:** `php artisan test --filter=LegalPagesContentTest` (3 tests).
5. **Build:** `npm run build` after any further JS/locale edits.
6. **CA/ES note for tester:** legal body text may appear in English until FEAT-1708; nav labels should still be ca/es.

## Test report

1. **Date/time (UTC):** 2026-12-07 16:34:42 → 16:36:06 UTC. Log window: stage `serra-stage-app-1` + local `storage/logs/laravel.log` for that interval.
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, local `APP_ENV=local` / `DB_CONNECTION=sqlite` (empty `APP_KEY` in workspace `.env`); SPA/API evidence from **stage** `http://127.0.0.1:18081` (app version **0.2.51**). Prod `https://serralleriasolidaria.cat` still **0.2.36** (pre-deploy; `/legal-notice` → SPA 404 — expected until promote).
3. **What was tested:** Additive migrate upsert; stage `shop_settings` terms; EN SPA pages `/legal-notice`, `/privacy-policy`, `/cookies`, `/terms`; footer + cookie banner; `LegalPagesContentTest`; `npm run build`.
4. **Results:**
   - Migrate upsert / terms identity + `[POR ESPECIFICAR]`: **PASS** — migrations `2026_12_07_170600_*` / `170800_*` Ran on stage; `terms_en` len≈5768 with CIF **B67344291**, no `B-67344291302`; API `GET /api/v1/shop/public-settings` 200.
   - SPA EN pages complete (not empty / not “not configured”): **PASS** — headless Chromium dump on stage; CIF **B67344291** on legal-notice, privacy, terms; SERRALLERIA SOLIDARIA S.L. present; no 404.
   - Footer + cookie banner links + no browse-as-consent: **PASS** — home footer links `/legal-notice`, `/privacy-policy`, `/cookies`, `/terms`; banner copy includes “Continued browsing is not treated as consent”; links to `/cookies` and privacy.
   - PHPUnit `LegalPagesContentTest`: **PASS** — 3 tests, 71 assertions.
   - `npm run build`: **PASS** — Vite build OK (~6.7s). Bundle contains `B67344291` (no bad CIF).
   - `php artisan routes:smoke` (local): **N/A / blocked** — empty local `APP_KEY` → `MissingAppKeyException` (harness only; not product regression). Stage HTTP GETs for legal paths returned SPA shell 200.
5. **Overall:** **PASS**
6. **URLs tested:** `http://127.0.0.1:18081/legal-notice`, `/privacy-policy`, `/cookies`, `/terms`, `/`; `GET /api/v1/shop/public-settings`; spot-check prod `/legal-notice` (404, undeployed).
7. **Log excerpts:** Stage app FPM ready; GET/HEAD 200 for index during checks. Local log: `MissingAppKeyException` from routes:smoke with empty workspace `APP_KEY`. Unrelated prior Stripe `sk_test_x` / CSRF noise outside this feature’s acceptance path.

