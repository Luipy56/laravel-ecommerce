---
## Closing summary (TOP)

- **What happened:** Cart «Solicitar instalación» CTA needed to match the operator proposal (wrench + title/subtitle + switch, off/on states).
- **What was done:** Restructured the CTA into a dark card with wrench icon, i18n subtitles (ca/es/en), brand-gradient on state, and retained the info tooltip; shipped as 0.2.69.
- **What was tested:** Tester PASS — layout/states, i18n, PUT cart/installation + fee line, keyboard/a11y, `npm run build`, `php artisan test` (313 passed, 5 skipped).
- **Why closed:** All acceptance criteria passed.
- **Closed at (UTC):** 2026-12-14 12:59
---

# Cart installation CTA: match operator proposal (card + wrench + subtitles)

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; 2026-12-14)
- **Number:** #0
- **Follow-up:** After 1149 + 1232 (0.2.68), operator shared **«Mi propuesta»** mock. Current stage CTA is closer but **not** the proposal layout/copy/visual language.

## Problem / goal
Align the cart «Solicitar instalación» control with the attached proposal (two states). Frontend-only; same toggle API logic. Keep the **i** info control (proposal doesn’t show it — place it next to the title without cluttering).

## Proposal (locked visual)
Asset: `docs/ui-refs/cart-installation-cta-proposal.png`

**Layout (both states):** wide rounded card — **wrench icon (left)** · **title + subtitle (center)** · **toggle switch (right)**.

**Off («Estado desactivado»):**
- Quiet dark/neutral card + thin border
- Wrench outline (neutral)
- Title: «Solicitar instalación»
- Subtitle: «Añade un servicio de instalación profesional.»
- Switch off (grey track)

**On («Estado activado»):**
- **Brand orange→red/rust gradient border** (and optional soft fill)
- Wrench in **same brand gradient**
- Title unchanged
- Subtitle: «Servicio de instalación seleccionado.»
- Switch on with **gradient track**

Cart page is light-themed: using a **dark inset card** as in the mock is OK (intentional contrast). Do not flatten back to a plain grey enlarge-only box.

## Current anchors
- `resources/js/Pages/CartPage.jsx` — `.cart-install-cta` (~576+)
- `resources/js/Pages/CartPage.scss`
- Brand gradient: `#f75211 → #8b2400` / `.btn-brand-gradient`
- i18n: add ca/es/en for the two subtitles; keep `shop.cart.request_installation` + existing **i** tooltip hints

## High-level instructions for coder
1. Restructure markup to icon | text stack | switch (order can mirror proposal; a11y: one labelled control).
2. Add wrench icon (existing icon set or simple SVG); gradient when `--on`.
3. Subtitles per state (i18n). **i** beside title (tooltip unchanged).
4. Style off/on to match proposal; keyboard + screen reader OK.
5. No API/schema changes. Version + CHANGELOG. `autoagents` branch.

## Acceptance criteria
- [x] Off/on match proposal structure (icon + title/subtitle + switch)
- [x] Gradient border/icon/switch when on; quiet when off
- [x] New subtitle strings ca/es/en; **i** retained
- [x] Same installation_requested behaviour; build OK

## Implementation notes (coder)
- Added `IconWrench` in `resources/js/components/icons/index.jsx`.
- CTA markup: wrench · title row (+ **i**) · subtitle · switch (right).
- SCSS: dark `#1c1c1e` card; off = thin light border + grey switch; on = dual-background brand gradient border, brand wrench color, gradient switch track.
- i18n: `shop.cart.installation_cta_off_subtitle` / `shop.cart.installation_cta_on_subtitle` (ca/es/en).
- Version **0.2.69**.

## Testing instructions
1. Open `/cart` with at least one line (logged-in or guest session with cart).
2. Confirm the installation control is a **dark rounded card** bottom-left: **wrench (left)**, **title + subtitle + i (center)**, **switch (right)**.
3. **Off state:** quiet thin border; neutral wrench; title «Solicitar instalación» (or locale); subtitle off-copy (`installation_cta_off_subtitle`); grey switch track, thumb left.
4. Toggle **on:** brand orange→rust **gradient border**; wrench turns brand orange; subtitle switches to on-copy; switch track is brand gradient, thumb right.
5. Click **i** — tooltip still shows installation pricing / quote hint; does not toggle the switch alone.
6. Toggle on/off again — `PUT cart/installation` still updates `installation_requested`; installation fee line appears/disappears when priced.
7. Check **ca / es / en** for both subtitle strings.
8. Keyboard: focus the control (or switch via label), Space/Enter toggles; focus ring visible.
9. `npm run build` succeeds (assets include UI change).

## Reference asset
- `docs/ui-refs/cart-installation-cta-proposal.png`

## Test report

- **Date/time (UTC):** 2026-12-14 12:51:06 → 12:57:40
- **Log window:** laravel.log around 12:51–12:57 UTC (local PHPUnit noise only; no cart-CTA failures)
- **Environment:** branch `autoagents` (working tree includes CTA changes @ 0.2.69); PHP 8.4.28; Node v22.23.4; `APP_ENV=local`; SQLite; `php artisan serve` on `127.0.0.1:8877`; Chromium CDP for UI
- **What was tested:** Cart installation CTA layout/states vs proposal; i18n ca/es/en; `PUT cart/installation` behaviour; keyboard/a11y; `php artisan test`; `npm run build`

### Results

| Criterion | Result | Evidence |
|-----------|--------|----------|
| Structure: wrench · title/subtitle (+ **i**) · switch | **PASS** | DOM children `icon` / `body` / `switch`; `hasWrench`+`hasInfo`; role=`switch` |
| Off: dark card, thin border, neutral wrench, off-subtitle, grey switch | **PASS** | `backgroundColor` `#1c1c1e`; border `rgba(255,255,255,0.14)`; subtitle EN “Add a professional…”; switch `rgba(120,120,128,0.42)`; screenshot `/tmp/cart-cta-off-full.png` |
| On: brand gradient border, brand wrench, on-subtitle, gradient switch | **PASS** | dual `linear-gradient` bg `#f75211→#8b2400`; wrench `stroke=url(#cart-install-wrench-grad)`; switch same gradient; subtitle “Installation service selected.”; screenshot `/tmp/cart-cta-on-full.png` |
| **i** tooltip retained; click does not toggle alone | **PASS** | info `aria-label` shows tier/quote hint; click left `checked` unchanged (`True→True`) |
| `PUT cart/installation` + fee line | **PASS** | API guest session: on → `installation_requested=true`, `fee=90`; off → false/`null`. UI on shows “Installation: 90.00 €”; total 125.50 € |
| ca / es / en subtitles | **PASS** | Locale JSON + live UI: ES/CA titles+subtitles match proposal copy; EN present |
| Keyboard Space + focus ring | **PASS** | Space toggled `True→False`; `:focus-within` outline brand orange ~2px |
| `npm run build` | **PASS** | exit 0; bundle embeds `cart-install-cta`, subtitle keys, locale strings |
| `php artisan test` | **PASS** | 313 passed, 5 skipped, exit 0 |

- **Overall:** **PASS**
- **URLs tested:** `http://127.0.0.1:8877/cart` (guest session + product line); API `POST /api/v1/cart/lines`, `PUT /api/v1/cart/installation`
- **Log excerpts:** PHPUnit/testing CSRF + Stripe test-key noise under `testing`/`local` during suite — unrelated to cart CTA. No application errors on cart installation requests during manual API/UI checks.

