---
## Closing summary (TOP)

- **What happened:** Key-color UI was wrongly gated by `is_extra_keys_available` instead of a dedicated product “contains keys” flag.
- **What was done:** Added additive `products.contains_keys` (backfilled from extra keys), separated admin/storefront/cart gating, and soft-warned when extra keys are on without contains keys.
- **What was tested:** Migration + backfill; KeyColorCartTest + ProductContainsKeysTest (14 tests, 59 assertions) — overall PASS.
- **Why closed:** All acceptance criteria met; tester reported PASS.
- **Closed at (UTC):** 2026-12-09 10:14
---

# Twin A — Product flags: `contains_keys` vs `is_extra_keys_available` (decouple key colors from extra keys)

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; client feedback list)
- **Number:** #0

## Twin sister
- **Sibling:** `FEAT-0-20261209-1057-product-selectable-key-colors.md` (per-product color assignment).
- **This task first (or in parallel only if 1057 waits on new flag):** storefront/admin must stop tying key-color UI to “extra keys”.

## Problem / goal
Today key-color choice on the storefront is gated by **`is_extra_keys_available`** (see `ProductDetailPage` `hasKeyOptions`). That is wrong.

**Desired semantics (products):**
| Flag | Meaning |
|------|---------|
| **`contains_keys`** (new on products; packs already have this) | Product has keys → enables **key color** options for the shopper (and is the prerequisite for color assignment in twin B). |
| **`is_extra_keys_available`** | Only: shopper can choose **number of extra keys** (+ `extra_key_unit_price`). Does **not** imply colors. |

**Admin mistake:** if admin enables **extra keys** but not **contains keys**, show a clear **warning** in product editor/injector (and optionally pack editor). Prefer soft-block or strong warning before save (operator asked for aviso).

## Current code (anchors)
- `products.is_extra_keys_available`, `products.extra_key_unit_price`
- `packs.contains_keys` (already exists for packs)
- Storefront: `ProductDetailPage.jsx` uses `is_extra_keys_available` for `useKeyColors` / color UI; duplicate-key / extra qty also tied there
- Cart: `CartPage.jsx` mixes `is_extra_keys_available` and pack `contains_keys` for columns
- Admin product show/edit: only exposes `is_extra_keys_available` today

## High-level instructions for coder
1. **Additive migration:** `products.contains_keys` boolean default `false`. Optional data backfill: if you must migrate existing shop behaviour, set `contains_keys=true` where `is_extra_keys_available=true` (document in notes) so current “extra keys” products keep color UI until admins refine — or leave false and list products needing review; prefer the backfill to avoid silent storefront regression.
2. Model / API / admin product create-edit-show-injector: checkbox **Contiene llaves** (`contains_keys`) + keep **Llaves extra** (`is_extra_keys_available`) separate; price field only when extra keys on.
3. **Warning UX:** if `is_extra_keys_available && !contains_keys` → visible alert (ca/es/en). Same idea on bulk injector if that form sets these flags.
4. **Storefront:** show key-color picker when `contains_keys` (product or pack as already designed). Show extra-keys qty UI only when `is_extra_keys_available`. Do not require extra keys to see colors.
5. Cart / order lines: align column visibility with the new rules; keep checkout snapshots working.
6. Packs: keep pack `contains_keys`; ensure pack admin doesn’t confuse with product extra-keys. No need to invent pack “extra keys” unless already present.
7. i18n ca/es/en; Feature tests for API validation/warning behaviour and storefront gating; no `migrate:fresh` on stage/prod.
8. Work on `autoagents` branch.

## Out of scope
- Choosing **which** colors a product offers (that is twin **1057**). After this FEAT, colors may still be the global active catalog until 1057 lands — but gated by `contains_keys`, not extra keys.

## Implementation notes
- Migration `2026_12_09_100117_add_contains_keys_to_products_table.php` adds column + backfills from `is_extra_keys_available`.
- No bulk product injector exists in the codebase; warning wired on admin product form + show only.
- Soft warning (save still allowed). Cart/API key-color validation uses product `contains_keys`.

## Acceptance criteria
- [x] Product has independent `contains_keys` and `is_extra_keys_available`
- [x] Admin warns when extra keys on without contains keys
- [x] Storefront colors follow `contains_keys`; extra qty follows `is_extra_keys_available`
- [x] Tests + i18n; additive migrate only

## Testing instructions
1. Run migration on stage/local: `php artisan migrate` (do **not** use `migrate:fresh` on stage/prod). Confirm `products.contains_keys` exists and rows with `is_extra_keys_available=true` have `contains_keys=true`.
2. PHPUnit: `php artisan test --filter='KeyColorCartTest|ProductContainsKeysTest'` (all green).
3. Admin → edit a product: check **Conté claus / Contiene llaves / Contains keys** separately from **Claus extra**. With extra keys on and contains keys off, confirm yellow warning alert (ca/es/en). Save still succeeds.
4. Admin product show: same warning when `is_extra_keys_available && !contains_keys`.
5. Storefront product with `contains_keys=true` and `is_extra_keys_available=false`: key color picker visible; no extra-keys qty UI. Add to cart with a color → succeeds.
6. Product with `contains_keys=false` and `is_extra_keys_available=true`: extra-keys qty visible; no color picker. API rejects `key_color_id` with 422.
7. Cart: key color column for lines with product/pack `contains_keys`; extra keys column only when product has `is_extra_keys_available`.
8. Packs unchanged: still use pack `contains_keys` for colors / keys-all-same.
9. If JS assets deployed: `npm run build` so storefront/admin pick up the form and i18n strings.

## Test report

1. **Date/time (UTC):** 2026-12-09 10:12:08 → 10:12:24 UTC. Log window: no new `storage/logs/laravel.log` entries in this window (last file write 2026-12-07).
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, `APP_ENV=local`. Additive `php artisan migrate` only (no fresh/wipe/seed on prod/stage).
3. **What was tested:** Migration + column/backfill; `php artisan test --filter='KeyColorCartTest|ProductContainsKeysTest'`; code review of admin form/show warning, storefront `ProductDetailPage` / `CartPage` gating, pack `contains_keys`, i18n ca/es/en.
4. **Results:**
   - Migration `products.contains_keys` exists; backfill sets `contains_keys=true` where `is_extra_keys_available=true` — **PASS** (migrate DONE; local DB `extra_true_contains_false=0`; migration SQL verified).
   - PHPUnit KeyColorCartTest + ProductContainsKeysTest — **PASS** (14 tests, 59 assertions).
   - Admin independent flags + warning when extra keys without contains keys (form + show, soft save) — **PASS** (AdminProductForm / AdminProductShowPage + i18n keys; ProductContainsKeysTest allows save without contains_keys).
   - Storefront colors gated by `contains_keys`; extra qty by `is_extra_keys_available` — **PASS** (ProductDetailPage + cart tests accept color with contains_keys/no extras; reject color without contains_keys with 422).
   - Cart column rules + packs still use pack `contains_keys` — **PASS** (CartPage helpers + PackDetailPage).
   - i18n ca/es/en warning strings present — **PASS**.
5. **Overall:** **PASS**
6. **URLs tested:** N/A (uncommitted; verified via PHPUnit + static review). Browser admin/storefront deferred to post-deploy.
7. **Logs:** No errors in `laravel.log` for the test window.
