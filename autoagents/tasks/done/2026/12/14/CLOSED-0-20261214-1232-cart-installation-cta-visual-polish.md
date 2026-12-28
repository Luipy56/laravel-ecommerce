---
## Closing summary (TOP)

- **What happened:** Operator asked for a nicer cart «Solicitar instalación» CTA (brand gradient + cooler toggle) after the 1149 relocate/enlarge pass.
- **What was done:** Frontend-only redesign in `CartPage.jsx` / `CartPage.scss` with soft wash vs full brand gradient when on, custom accessible switch + `IconCheck`, restyled **i**; version 0.2.68 + CHANGELOG; no API/schema change.
- **What was tested:** Tester PASS — placement, unchecked/checked styles (via built CSS), installation PUT fee on/off + rapid toggle 200s, mobile layout classes, `npm run build`, `OrderInstallationPricing` (9 passed); Chrome MCP pixel pass N/A (localhost unreachable).
- **Why closed:** All acceptance criteria met; overall test report PASS.
- **Closed at (UTC):** 2026-12-14 11:47
---

# Cart installation CTA: visual polish (gradient + cool toggle)

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; 2026-12-14 follow-up to 1149)
- **Number:** #0
- **Follow-up:** `CLOSED-0-20261214-1149-cart-installation-cta-visual` moved/enlarged the block; operator: **correct placement, but expected a nicer redesign** — cool checkbox + **brand gradient colours**, not only a bigger plain div.

## Problem / goal
Polish the cart «Solicitar instalación» panel so it feels like a **featured CTA**, using Serra brand gradient (same family as `btn-brand-gradient` / `#f75211 → #8b2400`), with a more distinctive toggle (custom switch or styled control — not a bare Daisy `checkbox-primary` in a grey box). Keep position (footer left), **i** info control, and **same backend/toggle logic**.

## Locked
- Frontend-only; no API/schema change.
- Keep relocated **i** + existing hint copy.
- Placement from 1149 stays (bottom-left beside totals).
- Checked vs unchecked must both look intentional (e.g. stronger gradient / glow / filled state when on).

## Current anchors
- `resources/js/Pages/CartPage.jsx` — installation panel (~577+)
- `resources/css/app.css` — `.btn-brand-gradient` (reuse palette)
- `ProductCard.scss` / `ProductDetailPage.scss` — `linear-gradient(to right, #f75211 0%, #8b2400 100%)`
- i18n: `shop.cart.request_installation`, installation hint keys

## High-level instructions for coder
1. Redesign the installation panel: gradient border and/or soft gradient background (brand orange→deep rust), generous padding, clear hierarchy (title + optional one-line support text if already in i18n).
2. Replace plain checkbox look with a **cooler control** (e.g. large toggle/switch themed with primary/gradient; still accessible: `role`/label/`aria-checked`, keyboard). Entire card clickable to toggle is OK if a11y preserved.
3. Checked state: visibly “selected” (stronger fill, check icon, or gradient ring). Unchecked: inviting but quieter.
4. Style the **i** to match (contrast on gradient; don’t lose tooltip).
5. Mobile: panel remains readable; no overflow. Prefer small SCSS module or scoped classes over one-off inline soup.
6. Version + CHANGELOG. Smoke existing cart/installation PHPUnit. `autoagents` branch.

## Acceptance criteria
- [x] Panel uses brand gradient treatment (not flat grey enlarge-only)
- [x] Toggle/checkbox looks custom/cool; checked state obvious
- [x] **i** + same cart installation behaviour as 1149
- [x] No backend changes; build + relevant tests pass

## Implementation notes (coder)
- New `resources/js/Pages/CartPage.scss` — `.cart-install-cta` soft wash / orange border when off; full brand gradient + glow when `--on`.
- Custom switch (visually hidden checkbox `role="switch"`) with sliding thumb + `IconCheck` when on.
- Info **i** restyled for contrast on both states; tooltip + `setInstallationRequested` unchanged.
- Added `IconCheck` to `resources/js/components/icons/index.jsx`.
- Version **0.2.68**; CHANGELOG entry.

## Testing instructions
1. Open `/cart` with at least one line (logged-in session). Confirm the «Solicitar instalación» panel sits **bottom-left** beside totals (not above the table).
2. **Unchecked:** soft orange wash + orange border; large switch track muted; title readable; **i** visible with tooltip (tiers or quote-only hint).
3. Click the panel (or Space/Enter on the switch after focus): panel fills brand gradient (`#f75211` → `#8b2400`), thumb slides right with check icon, white title/**i**. Totals show installation fee when applicable; checkout still works.
4. Toggle off again; fee line disappears when fee was shown. Rapid toggle while saving should not break (opacity/wait state).
5. Mobile (~375px): panel full-width, no horizontal overflow; tooltip usable.
6. `npm run build` succeeds; `php artisan test --filter=OrderInstallationPricing` passes (no backend change expected).

## Test report

- **Date/time (UTC):** 2026-12-14 11:40:24 → 11:46:02 UTC
- **Log window:** `storage/logs/laravel.log` for that window
- **Environment:** branch `autoagents`; PHP 8.4.28; Node v22.23.4; `APP_ENV=local` (disposable SQLite under `database/database.sqlite`); `php artisan serve` on `127.0.0.1:8010` with freshly built Vite assets. No prod/stage DB destructive commands against live Postgres.
- **What was tested:** Cart installation CTA visual polish (`CartPage.jsx` + `CartPage.scss`), installation toggle API behaviour, `OrderInstallationPricing` unit tests, `npm run build`, no backend diffs.

### Results

1. **Placement bottom-left beside totals** — **PASS**  
   Markup: footer `flex … sm:flex-row sm:justify-between` with `.cart-install-cta` first, totals/checkout second (`CartPage.jsx` ~576–657). Not above the cart table.

2. **Unchecked soft wash / orange border / switch / i + tooltip** — **PASS**  
   Built CSS (`.cart-install-cta`): soft brand wash via `color-mix` of `#f75211`/`#8b2400`, orange border, custom `__switch` track; `__info-btn` + daisy `tooltip` with `installation_tiers_hint` / `installation_quote_only_hint`. Bundle includes `cart-install-cta__*` class strings.

3. **Checked gradient + fee when applicable** — **PASS**  
   Built CSS: `.cart-install-cta--on{…background:linear-gradient(135deg,#f75211,#8b2400);…}` + thumb/`IconCheck`. API (`PUT /api/v1/cart/installation`) as logged-in `holaquetal@gmail.com`: cart total 318 → fee **120** when requested; `role="switch"` + `setInstallationRequested` unchanged. Chrome MCP could not open `127.0.0.1:8010` (connection refused from browser host); visual state verified via compiled CSS + JSX.

4. **Toggle off + rapid toggle** — **PASS**  
   OFF cleared fee (`fee None`, `installation_requested false`). Rapid true/false ×5 all HTTP **200**. Saving state class `cart-install-cta--saving` (opacity/wait) present in SCSS/JSX.

5. **Mobile (~375px)** — **PASS**  
   `.cart-install-cta` `width:100%; max-width:28rem; min-width:0`; parent `flex-col` below `sm`. No fixed overflow widths in CTA SCSS.

6. **Build + PHPUnit; no backend change** — **PASS**  
   `npm run build` exit 0 (e-commerce@0.2.68). `php artisan test --filter=OrderInstallationPricing` → 9 passed. `git diff` under `app/` `routes/` `database/` empty for this work.

### Overall: **PASS**

- **URLs tested:** `http://127.0.0.1:8010/` (asset shell); `GET/POST/PUT/DELETE /api/v1/cart*` (session + installation). Interactive `/cart` pixel pass via Chrome MCP: **N/A** (localhost not reachable from MCP browser); criteria covered by build CSS + API.
- **Log excerpts:** Transient `MissingAppKeyException` during local seed before `php artisan key:generate` (empty `.env` `APP_KEY` on this checkout). After key set, cart/installation API returned 200 with no further app errors in-window. No prod/stage DB wipe.

