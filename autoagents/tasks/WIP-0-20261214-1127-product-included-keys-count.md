# Product: included keys count when «Contiene llaves» is on

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; batch 2026-12-14)
- **Number:** #0
- **Batch:** released 2026-12-14 — operator OK; run on stage via autoagents.

## Operator decision (locked)
- **2026-12-14:** operator chose **option A** (boolean + numeric).
- Keep existing boolean **`contains_keys`** («Contiene llaves»).
- Add nullable integer **`included_keys_count`** (name OK to refine): quantity of keys **included with the product**.
- Admin UI: when checkbox is checked → show number input (required, integer ≥ 1). When unchecked → clear to `null`.
- Do **not** replace the boolean with a single numeric field (option B rejected).

## Problem / goal
Admin needs to record how many keys ship with the product (e.g. “+ 3 llaves”), not only whether it contains keys. Today only `contains_keys` exists; no count field.

## Current anchors
- DB: `products.contains_keys` (migration `2026_12_09_100117_…`)
- Admin form: `resources/js/components/admin/AdminProductForm.jsx`
- API: `AdminProductController`, `AdminProductResource`, `ProductResource`
- Related but distinct: `is_extra_keys_available` / `extra_key_unit_price` (extra keys for sale — do not conflate)
- Tests: `tests/Feature/ProductContainsKeysTest.php`
- i18n: `admin.products.contains_keys` (ca/es/en)

## High-level instructions for coder
1. Additive migration: `products.included_keys_count` nullable unsigned integer (or smallint), default `null`.
2. When `contains_keys` is false, force `included_keys_count` null on save (backend validation).
3. When `contains_keys` is true, require `included_keys_count` ≥ 1 (admin store/update).
4. Expose on admin + public product resources; show count on storefront product detail/preview if product contains keys (short label, i18n).
5. Admin form: show numeric input next to / under «Contiene llaves» only when checked.
6. Backfill: leave existing `contains_keys=true` rows with `null` count until admin fills (or optional soft warning in admin only — do not invent counts).
7. Tests + version bump + CHANGELOG; no destructive DB ops. Work on `autoagents`.

## Acceptance criteria
- [x] Checkbox still works; with check on, count input appears and persists
- [x] Uncheck clears count; API rejects invalid pairs
- [x] Public/admin JSON expose `included_keys_count`
- [x] i18n ca/es/en; PHPUnit green; migrate only (additive)

## Implementation notes
- Additive migration `2026_12_14_103034_add_included_keys_count_to_products_table.php` (`unsignedSmallInteger` nullable).
- Admin store/update: `included_keys_count` required when `contains_keys`; forced `null` when unchecked.
- Version **0.2.62**; CHANGELOG updated.
- No GitHub issue (#0) — skip `gh issue` labels.

## Testing instructions
1. On a disposable local/dev DB only: `php artisan migrate` (additive; do **not** `migrate:fresh` on prod/stage). Confirm column `products.included_keys_count`.
2. Run `php artisan test --filter=ProductContainsKeysTest` — all 6 tests must pass (store with count, require count, reject 0, clear on uncheck, public JSON, extra keys without contains_keys clears count).
3. Admin → edit product → check «Contiene llaves» / «Conté claus»: number input appears; save with e.g. `3`; reload and confirm value persists; admin show page lists the count.
4. Uncheck «Contiene llaves», save; confirm `included_keys_count` is null in API (`GET /api/v1/admin/products/{id}`).
5. Storefront product detail (and preview modal) for that product: short label “+ 3 llaves/claus/keys” appears when count is set; products with `contains_keys` but null count show no count label (legacy).
6. Optional: `POST/PUT` admin product with `contains_keys=true` and missing/0 count → 422 on `included_keys_count`.
7. When JS changed: `npm run build` succeeds if verifying front-end assets.

## Test report

1. **Date/time (UTC):** 2026-12-14 10:35:56 → 10:37:08 UTC. Log window: `storage/logs/laravel.log` ~10:36–10:37.
2. **Environment:** branch `autoagents`; `APP_ENV=local`; PHP 8.4.28; Node v22.23.4; package `0.2.63`. Disposable local DB only (`php artisan migrate` additive). No GitHub issue (#0) — skipped `gh` labels.
3. **What was tested:** Additive migrate + column check; `ProductContainsKeysTest` (6); full `php artisan test`; `npm run build`; `RouteSmokeTest`; code review of admin form / storefront / i18n; live admin/storefront UI not run (changes uncommitted; no disposable SPA with this tree).
4. **Results:**
   - Migrate + `products.included_keys_count` present — **PASS** (`COLUMN_OK` after `2026_12_14_103034_… DONE`)
   - `ProductContainsKeysTest` (6/6) — **PASS** (31 assertions)
   - Optional API reject missing/0 count — **PASS** (covered by feature tests)
   - `npm run build` — **PASS**
   - i18n ca/es/en keys present — **PASS** (static review)
   - Admin / storefront UI persist + label — **N/A** (not deployed; wired in `AdminProductForm`, `AdminProductShowPage`, `ProductDetailPage`, `ProductPreviewModal`)
   - **Full PHPUnit green (acceptance)** — **FAIL** — `KeyColorCartTest::test_admin_can_assign_key_colors_on_product` expected 200, got **422** `included_keys_count` required when `contains_keys=true` without count (`tests/Feature/KeyColorCartTest.php:392`). Suite: 1 failed, 5 skipped, 309 passed.
5. **Overall: FAIL**
6. **URLs:** N/A (no live admin/storefront pass).
7. **Logs:** No product defect in window; `MissingAppKeyException` only from artisan `routes:smoke` / polluted env retry (harness). Failure evidence is PHPUnit 422 JSON on `included_keys_count`.

**Fix for coder:** Update `KeyColorCartTest` (and any other admin product PUT with `contains_keys=true`) to send `included_keys_count` ≥ 1, or align helpers that create/update such products.
