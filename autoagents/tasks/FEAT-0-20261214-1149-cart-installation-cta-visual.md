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
- [ ] Old top installation line gone
- [ ] Large visual «Solicitar instalación» block bottom-left (per mockup intent)
- [ ] **i** present and moved into the new block; hints still work
- [ ] Checking/unchecking still updates cart installation request as before
- [ ] No backend/contract change; PHPUnit cart/install tests green

## Testing instructions
(to be filled by coder before UNTESTED-)

## Reference asset
- `docs/ui-refs/cart-installation-cta-mockup.png` (operator annotated cart)
