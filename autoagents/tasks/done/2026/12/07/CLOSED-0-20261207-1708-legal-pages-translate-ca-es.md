---
## Closing summary (TOP)

- **What happened:** Legal bodies from FEAT-1706 were English-only; CA/ES locales needed full translation with identity consistency.
- **What was done:** Translated legal notice, privacy, cookies, and terms into Catalan and Spanish (locale JSON + `terms_ca`/`terms_es` upsert); preserved `[POR ESPECIFICAR]` and ran a terminology review pass.
- **What was tested:** Stage SPA ca/es pages, terms upsert identity, cookie opt-in wording, and `LegalPagesContentTest` (3/71) — overall PASS.
- **Why closed:** All acceptance criteria passed.
- **Closed at (UTC):** 2026-12-07 16:38
---

# Legal pages: translate EN → Catalan + Spanish (+ review pass)

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Luipy)
- **Number:** #0

## Problem / goal
FEAT `1706` authors legal content in **English**. This FEAT translates aviso legal, privacy, cookies, and terms of sale into **Catalan (ca)** and **Spanish (es)**, then a short consistency review pass across the three locales.

## High-level instructions for coder
- **Wait until 1706 is CLOSED** (or at least UNTESTED with stable EN source text). Do not invent parallel EN content here.
- Translate all legal body strings / `terms_ca` / `terms_es` / locale keys for:
  - Legal notice
  - Privacy policy
  - Cookie policy
  - Terms of sale
- Preserve **`[POR ESPECIFICAR]`** markers identically in ca/es until client fills them.
- Keep legal identity facts identical: SERRALLERIA SOLIDARIA S.L., CIF B67344291, address, registry, contacts.
- After translation: review pass for terminology consistency (Responsable / CIF / desistimiento / enllaços) and footer links in all locales.
- i18n only; no behaviour change unless a missing key breaks a locale.
- `npm run build` if locale JSON changes affect the SPA bundle.

**Depends on:** FEAT-0-20261207-1706-legal-pages-en-all-in (must be done first).

## Out of scope
- Changing legal meaning vs EN source.
- Static `/web/` PHP align (1709).

## Acceptance criteria
- [x] ca + es complete for all four legal surfaces
- [x] No empty terms page in ca/es
- [x] `[POR ESPECIFICAR]` preserved where present in EN
- [x] Review pass noted in Implementation notes

## Implementation notes
- Source: EN from FEAT-1706 (`en.json` legal bodies + `database/data/legal/terms_en.txt`).
- i18n: translated remaining legal body keys in `resources/js/locales/ca.json` and `es.json` (privacy, legal_notice, cookie_policy, cookies banner copy). Identity constants unchanged (CIF **B67344291**, SERRALLERIA SOLIDARIA S.L., registry, address, phone, `[POR ESPECIFICAR]` DPO).
- Terms of sale: new `database/data/legal/terms_ca.txt` and `terms_es.txt`; seeder loads per-locale files; additive migration `2026_12_07_170800_upsert_shop_terms_of_sale_ca_es` upserts `terms_ca` / `terms_es` on long-lived DBs (no wipe).
- **Review pass:** CA uses *Responsable del tractament*, *CIF*, *desistiment*, *enllaços*; ES uses *Responsable del tratamiento*, *CIF*, *desistimiento*, *enlaces*. Cookie banners state continued browsing ≠ consent in all three locales. Footer link keys already localized (Avís legal / Aviso legal, etc.).
- Tests: `LegalPagesContentTest` now asserts EN/CA/ES terms + locale identity. `npm run build` OK (0.2.50).

## Testing instructions
1. **Migrate (stage/prod-safe):** `php artisan migrate` — confirms `shop_settings` `terms_ca` / `terms_es` contain SERRALLERIA SOLIDARIA S.L., CIF **B67344291**, `[POR ESPECIFICAR]`, and Catalan/Spanish headings (not English “GENERAL TERMS…”).
2. **SPA pages (locale switcher):** with locale **ca**, open `/legal-notice`, `/privacy-policy`, `/cookies`, `/terms` — bodies in Catalan; CIF B67344291; no empty terms. Repeat with **es**.
3. **Markers:** DPO and withdrawal/return/warranty placeholders still show exactly `[POR ESPECIFICAR]` in ca and es.
4. **Cookie wording:** ca/es cookie banner / policy state that continued browsing is **not** consent.
5. **PHPUnit:** `php artisan test --filter=LegalPagesContentTest` (3 tests).
6. **Build:** `npm run build` after any further locale edits.

## Test report

1. **Date/time (UTC):** 2026-12-07 16:36:45 → 16:38:30 UTC. Stage SPA via Playwright + PHPUnit + `shop/public-settings`.
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, stage `http://127.0.0.1:18081` (0.2.51); migrations `170600`/`170800` already Ran on stage.
3. **What was tested:** CA/ES legal bodies on four SPA routes; terms_ca/terms_es content; `[POR ESPECIFICAR]` preservation; cookie banner opt-in wording; `LegalPagesContentTest`.
4. **Results:**
   - Migrate / `terms_ca`+`terms_es` identity: **PASS** — Catalan “CONDICIONS GENERALS DE VENDA” / Spanish “CONDICIONES GENERALES DE VENTA”; CIF **B67344291**; `[POR ESPECIFICAR]` present; not English “GENERAL TERMS…”.
   - SPA locale **ca** pages: **PASS** — `/legal-notice`, `/privacy-policy`, `/cookies`, `/terms` Catalan bodies; CIF correct where identity shown; no empty terms.
   - SPA locale **es** pages: **PASS** — same four routes in Spanish; CIF correct; no empty terms.
   - `[POR ESPECIFICAR]` in ca/es: **PASS** — present on privacy + terms (DPO/withdrawal placeholders); not required on every surface.
   - Cookie wording ca/es (banner + policy): **PASS** — continued browsing not treated as consent; no “si continúas navegando = consent” claim.
   - PHPUnit `LegalPagesContentTest`: **PASS** — 3 tests / 71 assertions (EN/CA/ES).
5. **Overall:** **PASS**
6. **URLs tested:** `http://127.0.0.1:18081/{legal-notice,privacy-policy,cookies,terms}` with `localStorage.locale` ca/es; `/` cookie banner ca/es.
7. **Log excerpts:** No new product ERROR tied to locale legal pages during this window.

