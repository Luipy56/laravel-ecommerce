---
## Closing summary (TOP)

- **What happened:** Required left/right door-hand option for flagged products (line attribute, qty 1 per cart line; packs per component).
- **What was done:** Additive migration, `DoorHand` helper, admin/storefront/pack pickers with diagrams, cart/checkout validation, order + PDF labels, i18n ca/es/en (v0.2.60).
- **What was tested:** `DoorHandCartTest` 8/8 passed; migrate + `npm run build` OK; all acceptance criteria PASS (live browser walkthrough not run).
- **Why closed:** All criteria passed; overall test report PASS.
- **Closed at (UTC):** 2026-12-09 10:54
---

# Product door hand (izquierda / derecha) — required line option, cart lines of qty 1, docs

## GitHub Issue
- **Issue:** related tracking https://redmine.amvara.de/issues/8560
- **Number:** #0 (operator FEAT; optional link notes to #8560)

## Problem / goal
Some products (e.g. door handles / manetas) need the shopper to choose **left (izquierda)** or **right (derecha)** door handing before purchase.

**Decisions locked (operator debate 2026-12-09):**
- **One catalog product / one SKU** — handing is **not** a separate product; it is a **line attribute**.
- Admin enables a product flag (default **false** for all existing rows). Optional **admin-only** internal label/code (not shown to customers).
- If flag is on → customer **must** choose Izquierda or Derecha (no “universal”).
- Independent of key colour / extra keys.
- **Cart:** products with this flag always use **quantity = 1 per line**. Same hand twice = two lines (or add again). Shopper can **change** hand on a cart line.
- **Packs (option B):** each pack component that has the flag requires its own L/R choice (same rules as buying loose). Prefer collecting all required hands **before** confirming “add pack” (do not leave incomplete pack lines).
- Show hand on **order (admin + customer), delivery note, invoice** (and transactional mail line summary if lines are listed).
- Help: “?” plus **both diagrams small in the selector UI**; larger view in help/modal. Reference art: `docs/door-hand-refs/izquierda.png`, `docs/door-hand-refs/derecha.png` (copy into `public/images/` or Vite assets as appropriate; ca/es/en copy explaining hinge-side convention matching the diagrams).

## Data model (implemented)
- `products.requires_door_hand` boolean default `false`
- `products.door_hand_admin_label` nullable string (admin-only)
- `order_lines.door_hand` nullable `left` | `right`
- `order_lines.pack_door_hands` nullable JSON map `product_id → left|right` for pack lines
- Labels translated at render time from enum (locale-aware)

Additive migration: `2026_12_09_114500_add_door_hand_to_products_and_order_lines.php`

## Out of scope
- Separate stock SKUs per hand.
- “Universal / reversible” third shopper option.
- Auto-detecting which Bilma products need the flag (admin enables manually).

## Acceptance criteria
- [x] Admin can enable door hand + optional internal label; existing products stay off
- [x] Shopper must select left/right when enabled; cannot checkout without it
- [x] Cart lines are qty 1; hand editable; packs ask per flagged component
- [x] Mini diagrams in UI + help; assets from `docs/door-hand-refs/` → `public/images/door-hand/`
- [x] Hand appears on order / albarán / factura
- [x] Tests + i18n ca/es/en; additive migrate only

## Implementation notes
- Helper: `App\Support\DoorHand`
- UI: `resources/js/components/DoorHandPicker.jsx` (+ pack pickers)
- Version: **0.2.60**; `DoorHandCartTest` (8 tests)
- No GitHub #0 to label (operator FEAT / Redmine 8560)

## Testing instructions

### Automated
1. Ensure migration applied: `php artisan migrate` (additive only; do **not** `migrate:fresh` on stage/prod).
2. Run: `php artisan test --filter=DoorHandCartTest` — expect 8 passed.
3. After JS changes: `npm run build` succeeds (already run for 0.2.60).

### Manual — admin
1. Log in as admin → Productes → edit a product (e.g. a maneta).
2. Enable **Requereix mà de porta** / **Requiere mano de puerta** / **Requires door hand**; optionally set internal label; save.
3. Confirm show page displays the flag and label. Existing products without the flag remain off.

### Manual — storefront product
1. Open the flagged product detail (and preview modal from catalog).
2. Confirm L/R selector with mini diagrams; “?” opens help + large diagrams (`/images/door-hand/izquierda.png`, `derecha.png`).
3. Add to cart without selection → blocked with required message.
4. Select left or right → line added with **qty 1**; quantity control hidden/locked.
5. Add the same product/hand again → **second cart line** (not qty 2).

### Manual — pack
1. Create or use a pack that includes at least one flagged product.
2. On pack detail / preview: per-component door-hand selectors appear.
3. Cannot add pack until every flagged component has a hand; pack line qty forced to 1.

### Manual — cart / checkout
1. Cart shows door hand; change left↔right on a line; qty stays 1.
2. Checkout with a line missing hand (force via API/DB if needed) → 422 `door_hand_required`.
3. Complete a normal checkout with hands set → succeeds.

### Manual — documents / orders
1. Customer order detail and admin order show: hand label visible on the line.
2. Open invoice HTML and delivery note (albarán): line shows translated door hand (Izquierda/Derecha / Left/Right) per locale (ca/es/en).

### Locale
1. Switch ca / es / en on storefront and admin; confirm door-hand strings and PDF labels translate.

## Test report

- **Date/time (UTC):** 2026-12-09 10:53:36 → 10:54:05 UTC
- **Log window:** 2026-12-09 10:53:36–10:54:05 UTC (`storage/logs/laravel.log`)
- **Environment:** branch `autoagents`; `APP_ENV=local`; PHP 8.4.28; Node v22.23.4; Laravel 12.53.0; package `e-commerce@0.2.60`
- **GitHub:** no issue # to label (task `#0` / Redmine 8560 only)

### What was tested
1. Additive migrate: `php artisan migrate --force` (nothing pending).
2. `php artisan test --filter=DoorHandCartTest` (8 tests).
3. `npm run build` after JS changes.
4. Static checks: migration file, `DoorHand` helper, `DoorHandPicker.jsx`, public diagram assets, PDF blades, ca/es/en i18n keys (lang + JS locales), storefront/admin page wiring.
5. Live browser manual admin/storefront walkthrough: **not run** (covered by feature API tests + static UI/asset review).

### Results by criterion
| Criterion | Result | Evidence |
|-----------|--------|----------|
| Admin enable door hand + internal label; existing products stay off | **PASS** | `test_admin_can_enable_requires_door_hand` OK; default flag false in migration/model |
| Shopper must select L/R; cannot checkout without it | **PASS** | `test_cart_requires_door_hand_when_product_flagged` → 422 `door_hand_required`; `test_checkout_blocked_when_door_hand_missing` → 422 |
| Cart qty 1; same hand twice = two lines; packs per component | **PASS** | qty forced to 1; `test_same_hand_twice_creates_two_lines`; `test_pack_requires_component_door_hands` |
| Mini diagrams + help assets | **PASS** | `public/images/door-hand/{izquierda,derecha}.png` present; `DoorHandPicker.jsx` present; wired in Product/Pack/Cart/Preview pages |
| Hand on order / albarán / factura | **PASS** | `test_invoice_html_includes_door_hand_label`; `delivery_note.blade.php` + `invoice.blade.php` use `DoorHand::lineDisplaySummary`; OrderDetail + AdminOrderShow reference door hand |
| Tests + i18n ca/es/en; additive migrate only | **PASS** | 8/8 DoorHandCartTest; keys in `lang/{ca,es,en}.json` and `resources/js/locales/{ca,es,en}.json`; migrate no rewrite |
| Vite build | **PASS** | `npm run build` exit 0 (~7.8s) |

### Overall: **PASS**

### URLs tested
- N/A (feature tests via `/api/v1/cart/lines`, `/api/v1/orders/checkout`, `/api/v1/admin/products/{id}`, `/api/v1/products/{id}`; invoice via Blade view render). Live SPA URLs not exercised in browser.

### Log excerpts
- No DoorHand-related errors in the UTC test window.
- Unrelated prior Stripe checkout noise exists in `laravel.log` (from other suites / stage path stack frames); not attributable to this feature run.
- DoorHandCartTest output: `Tests: 8 passed (28 assertions)`, Duration ~0.60s.

