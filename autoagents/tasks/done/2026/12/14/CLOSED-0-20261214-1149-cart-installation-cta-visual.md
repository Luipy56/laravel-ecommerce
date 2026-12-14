---
## Closing summary (TOP)

- **What happened:** Cart «Solicitar instalación» was a thin top bar; operator wanted a large visual CTA bottom-left of the cart card.
- **What was done:** Frontend-only CartPage change — removed top row, added bordered footer panel with checkbox + relocated info control; same API/toggle behaviour.
- **What was tested:** Overall PASS — layout/code review vs mockup; cart/installation suite 34 passed; composer test 313 passed; npm run build.
- **Why closed:** All acceptance criteria passed (frontend-only; no backend contract change).
- **Closed at (UTC):** 2026-12-14 11:08
---

# Cart: bigger visual «Solicitar instalación» CTA (frontend only)

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; 2026-12-14)
- **Number:** #0
- **Related:** handwritten priority “Instal·lació, es prioritari (destacar-ho molt més)” / Redmine feedback #8560

## Problem / goal
On the cart page, «Solicitar instalación» is a thin top bar with checkbox + faint **i** info icon. It must become a **large, visual block** in the **bottom-left** of the cart card (left of subtotal/shipping/total / before checkout), per operator mockup (Discord attachment: red box with `?` + arrow).

**Keep** the info **i** control — **move** it into the new block (do not delete).  
**Replace** the old thin top installation line (remove from top).  
**Frontend only** — same cart API / `installation_requested` (or current flag) behaviour, same tooltip/hint content sources.

## Mockup / placement (locked)
- Attachment: cart screenshot with red circle on current top «Solicitar instalación» + **i**, and large red `?` box bottom-left of the card pointing to the new home (beside totals column).
- New block should read as a primary visual choice (bigger hit target, clear label, optional short supporting line), not a toolbar row.

## Current anchors
- `resources/js/Pages/CartPage.jsx` — installation checkbox / tooltip (~449–530+)
- i18n: `shop.cart.request_installation`, `installation_quote_hint`, `installation_tiers_hint`, `installation_quote_only_hint`
- Cart API fields already drive quote-required vs tier hints — reuse; do not change backend contracts unless a pure presentational prop is needed

## High-level instructions for coder
1. Remove the top thin installation row from the cart layout.
2. Add a prominent installation CTA panel in the bottom-left area of the cart summary/footer region (mockup position), still using the same checkbox/toggle state and handlers.
3. Relocate the **i** info control into that panel (accessible tooltip/popover/modal — same copy as today).
4. Style for visual weight (padding, border/background, typography) consistent with Serra cart design tokens; responsive: stack sensibly on mobile (CTA then totals).
5. No API/schema changes. Touch checkout only if it duplicated the same thin control (keep behaviour).
6. i18n: reuse existing keys; add keys only if new visible strings are required. Version + CHANGELOG. Tests: existing cart/installation Feature tests still pass; optional lightweight RTL/DOM test if project has cart UI tests. `autoagents` branch.

## Acceptance criteria
- [x] Old top installation line gone
- [x] Large visual «Solicitar instalación» block bottom-left (per mockup intent)
- [x] **i** present and moved into the new block; hints still work
- [x] Checking/unchecking still updates cart installation request as before
- [x] No backend/contract change; PHPUnit cart/install tests green

## Testing instructions
1. Open storefront cart with at least one line (`/cart`, logged-in client with non-empty cart).
2. Confirm there is **no** thin «Solicitar instalación» card above the product table.
3. In the cart card footer, confirm a **large bordered panel** bottom-left (left of subtotal/shipping/total + checkout on `sm+`; stacked above totals on mobile) with checkbox, label, and **i** button.
4. Hover/focus **i** — tooltip shows tier or quote-only hint (`installation_tiers_hint` / `installation_quote_only_hint`) based on cart merchandise.
5. Toggle checkbox — `installation_requested` persists (reload cart / check totals for installation fee when applicable); panel border/background highlights when checked.
6. Click **i** without accidentally flipping the checkbox (stopPropagation).
7. Optional: `composer test` (cart/installation Feature tests); `npm run build` after JS change.
8. Compare layout intent with `docs/ui-refs/cart-installation-cta-mockup.png`.

## Implementation notes
- File: `resources/js/Pages/CartPage.jsx` only (frontend). Version **0.2.66**. No API/schema changes.

## Reference asset
- `docs/ui-refs/cart-installation-cta-mockup.png` (operator annotated cart)

## Test report

1. **Date/time (UTC):** 2026-12-14 11:05:53 → 11:07:59 UTC. Log window: `storage/logs/laravel.log` same interval.
2. **Environment:** PHP 8.4.28 · Node v22.23.4 · branch `autoagents` @ `8ff9636` (+ uncommitted CartPage change) · `APP_ENV=local`. Package `0.2.67`.
3. **What was tested:** Code review of `CartPage.jsx` layout vs mockup intent; `composer test` (cart/installation Feature + unit pricing); filtered cart/installation suite; `npm run build`. Live `/cart` browser toggle deferred (stack on :8080 is unrelated project; stage not serving this uncommitted FE).
4. **Results:**
   - No thin top «Solicitar instalación» above product table — **PASS** (`request_installation` only appears in footer panel after the lines table; PageTitle → card → lines → footer).
   - Large bordered panel bottom-left of footer (left of totals on `sm+`) — **PASS** (`flex … sm:flex-row`; panel `rounded-xl border-2 p-4` then totals column).
   - **i** control inside panel with `stopPropagation` / `preventDefault` — **PASS** (button in tooltip span; click handler stops label toggle).
   - Tooltip copy still tier vs quote-only — **PASS** (`installationTooltip` from `installation_quote_required`).
   - Checked state visual highlight — **PASS** (`border-primary bg-primary/10` when `installation_requested`).
   - Backend/contract unchanged — **PASS** (frontend-only; same `setInstallationRequested`).
   - Cart/installation automated tests — **PASS** (`php artisan test --filter='Cart|Installation'` → 34 passed; full `composer test` 313 passed).
   - `npm run build` — **PASS**.
5. **Overall: PASS**
6. **URLs:** Live cart UI N/A this host (no Laravel SPA bound for this working tree). Code + PHPUnit evidence used.
7. **Logs:** No cart-specific errors in window; only pre-existing CSRF / routes:smoke APP_KEY noise.

