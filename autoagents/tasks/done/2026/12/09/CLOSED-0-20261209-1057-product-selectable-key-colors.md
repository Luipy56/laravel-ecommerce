---
## Closing summary (TOP)

- **What happened:** Key colors were a global catalog applied to every product/pack with key options; clients needed per-item subsets.
- **What was done:** Added `product_key_color` / `pack_key_color` pivots, admin assignment UI when `contains_keys`, and storefront/cart validation against assigned active colors only.
- **What was tested:** KeyColorCartTest (11 tests, 44 assertions) covering assign, subset payloads, and 422 on unassigned colors — overall PASS.
- **Why closed:** All acceptance criteria met; tester reported PASS.
- **Closed at (UTC):** 2026-12-09 10:14
---

# Twin B — Per-product (and pack) selectable key colors from catalog

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; client feedback list)
- **Number:** #0

## Twin sister
- **Sibling:** `FEAT-0-20261209-1056-product-contains-keys-vs-extra-keys.md` (flag split).
- **Depends on:** **1056** CLOSED or at least `products.contains_keys` exists and storefront gates colors on it. Do not re-couple colors to `is_extra_keys_available`.

## Problem / goal
Key colors are a **global** catalog (`/admin/key-colors`) applied to everything that shows key options. Client wants:

1. **Admin key-colors panel** — still create/edit the master color list (RGB + translations) as today.
2. **On each product** (when **`contains_keys`**): admin **selects which colors this product offers** (like attaching features) — not “all global colors”.
3. Storefront / cart only list the **assigned** colors for that product (or pack).

Same idea for **packs** with `contains_keys` if packs currently expose global colors — assign colors on the pack edit screen too.

## High-level instructions for coder
1. **Pivot (additive):** e.g. `product_key_color` (`product_id`, `key_color_id`, optional sort) and, if packs need it, `pack_key_color`. Unique pairs; cascade on delete sensibly.
2. Eloquent relations on `Product` / `Pack` / `KeyColor`; include assigned colors in product/pack API show payloads used by storefront.
3. **Admin product edit** (and pack edit): when `contains_keys`, multi-select / checkbox list of active key colors from catalog (feature-like UX). Persist on save. If `contains_keys` is off, hide or clear assignment UI (don’t force-delete on uncheck unless documented — prefer keep rows but ignore when flag off).
4. **Public API / storefront:** `KeyColorPicker` / `useKeyColors` must load **product- or pack-scoped** colors, not the full global list, when viewing a product/pack. Cart line updates should only accept `key_color_id` belonging to that line’s product/pack assignment (422 otherwise).
5. Keep global `/admin/key-colors` CRUD for defining colors; deactivating a global color should hide it from new selection (existing order snapshots stay).
6. Seeders/factories/tests updated; i18n for new admin strings; no destructive DB commands on stage/prod.
7. Follow project standards; `autoagents` branch.

## Out of scope
- Redesigning the key-colors CRUD screens beyond what’s needed to pick assignments.
- Changing extra-keys pricing logic (twin A).

## Acceptance criteria
- [x] Admin can assign a subset of catalog colors per product with `contains_keys`
- [x] Storefront only shows assigned colors for that product/pack
- [x] API rejects invalid `key_color_id` for the line’s product/pack
- [x] Packs with `contains_keys` covered if they expose colors today
- [x] Tests + i18n; additive migrations only

## Implementation notes
- Migration `2026_12_09_110000_create_product_and_pack_key_color_tables.php` creates pivots and backfills active colors onto existing `contains_keys` products/packs.
- Admin product/pack forms show checkbox list when `contains_keys` is on; assignments kept when flag is off (UI hidden only).
- Storefront product/pack detail and cart use embedded `key_colors` from API (no global `useKeyColors` list).
- Cart `validateKeyColorForLine` requires assignment + active.

## Testing instructions
1. Run migration: `php artisan migrate` (additive only; do **not** `migrate:fresh` on stage/prod).
2. PHPUnit: `php artisan test --filter=KeyColorCartTest` (assignment, storefront payload, cart reject unassigned product/pack colors, admin sync).
3. Admin product with **Contains keys**: edit → select a subset of key colors → save → show page lists those colors; uncheck **Contains keys** → color UI hides but save should not wipe assignment unless you clear checkboxes while the UI is visible.
4. Admin pack with **Contains keys**: same assign/save/show behaviour.
5. Storefront product/pack detail: only assigned active colors appear in the picker (not the full catalog).
6. Cart: change key color to an assigned color succeeds; API with an active but unassigned `key_color_id` returns **422**.
7. Deactivate a global key color under `/admin/key-colors`: it disappears from new admin assignment lists and storefront options; existing order line snapshots remain.
8. If JS/Vite changed: `npm run build` when verifying assets.

## Test report

1. **Date/time (UTC):** 2026-12-09 10:12:35 → 10:13:10 UTC. Log window: no new `storage/logs/laravel.log` entries (file idle since 2026-12-07).
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, `APP_ENV=local`. Additive migrate already applied (`product_key_color`, `pack_key_color` present).
3. **What was tested:** Pivot tables; `php artisan test --filter=KeyColorCartTest`; API assignment/reject paths; admin product/pack form assignment UI; storefront uses embedded `key_colors` (no global `useKeyColors` on detail pages); inactive colors filtered in ProductResource.
4. **Results:**
   - Additive pivots `product_key_color` / `pack_key_color` — **PASS**
   - PHPUnit KeyColorCartTest — **PASS** (11 tests, 44 assertions: assign, show subset, reject unassigned product/pack colors)
   - Admin assign subset when `contains_keys` — **PASS** (AdminProductForm/AdminPackForm checkboxes; admin update test asserts pivot)
   - Storefront only assigned active colors — **PASS** (`product show returns only assigned active key colors`; ProductDetailPage/PackDetailPage/CartPage use embedded lists; `useKeyColors` unused by pages)
   - Cart rejects unassigned active `key_color_id` with 422 — **PASS**
   - Packs with `contains_keys` covered — **PASS** (`cart rejects key color not assigned to pack`)
5. **Overall:** **PASS**
6. **URLs tested:** N/A (API via PHPUnit; browser admin/storefront deferred post-deploy).
7. **Logs:** No errors in test window.
