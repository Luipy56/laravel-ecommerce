---
## Closing summary (TOP)

- **What happened:** Checkout charged only cart lines marked “include in the order”, but the order, invoice, and delivery note still listed unchecked lines that had not been paid for.
- **What was done:** Unchecked lines stay on a leftover cart; paid orders, purchases, invoices, and delivery notes list payable lines only; checkout is blocked when no line is included.
- **What was tested:** Checkout exclusion tests, sibling checkout suites, full `composer test` (340 passed), routes smoke, frontend build, and local cart/checkout/invoice/delivery-note/merge HTTP checks all passed. Live staging checkout was not applicable because the fix was not deployed.
- **Why closed:** All acceptance criteria passed on the working tree.
- **Closed at (UTC):** 2026-12-29 15:20
---

# Checkout can include items that were not paid for

## GitHub Issue
- **Issue:** https://github.com/Luipy56/laravel-ecommerce/issues/63
- **Number:** #63
- **Labels:** security, security-police
- **Created:** 2026-12-28T01:32:59Z

## Problem / goal
Cart lines can be left out of the payable total (“include in the order”). Checkout charged only the included lines, but the resulting order, invoice, and delivery note still listed the unchecked lines. Those unchecked lines must stay on the customer cart and must not appear as purchased or shipped items.

Affected paths: cart inclusion, `POST /api/v1/orders/checkout`, deferred payment completion, order JSON, invoice and delivery-note documents.

Do not copy credentials, tokens, or operator-mail detail into this task, commits, or comments.

## High-level instructions for coder
- Read the full issue at https://github.com/Luipy56/laravel-ecommerce/issues/63
- Identify affected paths under app/, routes/, resources/js/, database/, tests/
- Implement minimal, on-scope changes for laravel-ecommerce
- Follow .cursor/rules/project-standards.mdc and i18n (ca/es/en)
- Add **Testing instructions** before renaming to UNTESTED-

## Testing instructions
1. Automated: `php artisan test --filter=CheckoutExcludedCartLinesTest`. Expect all green. Also run `php artisan test --filter='CheckoutPaymentConfigTest|LegalConsentsTest|DoorHandCartTest|PurchasedProductsTest'`.
2. Storefront: sign in, add two products, uncheck **Include in the order** on one line. Cart total must drop to the remaining included line(s). Checkout must be available while at least one line stays included.
3. Complete checkout. The order detail must list only the included product. The unchecked product must remain in the cart for a later purchase.
4. After payment, open the customer invoice and (admin) delivery note for that order. Both documents must list only the included line(s). Totals must match the charged amount.
5. Uncheck every cart line. Checkout must be blocked in the UI, and `POST /api/v1/orders/checkout` must return 422. The cart must stay a cart.
6. Guest cart: uncheck a line, then sign in so the session cart merges. The merged line must stay unchecked and must not be charged until it is included again.
7. Do not run `migrate:fresh`, `db:wipe`, or seed against stage/prod.

## Implementation notes
- Checkout refuses a cart with no included lines.
- Immediate checkout and deferred payment success move unchecked lines onto a leftover client cart before the paid order is shown or documented.
- Order JSON, purchases, invoice, and delivery note list payable lines only.
- Cart and checkout UI hide checkout when no line is included (`shop.cart.none_included` in ca/es/en).

## References
- Repo: https://github.com/Luipy56/laravel-ecommerce
- Agent loop: docs/agent-loop.md

## Test report

### 1. Date/time (UTC) and log window
- Start: **2026-12-29 15:15:26 UTC**
- End: **2026-12-29 15:18:52 UTC**
- Log window: `storage/logs/laravel.log` from 15:15:26 to 15:18:52 UTC

### 2. Environment
- Branch: `autoagents` (working tree includes uncommitted #61–#64 changes)
- PHP **8.4.29**, Laravel **12.53.0**, Node **v22.23.4**
- Host `.env`: `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=sqlite`; no Stripe/Revolut/PayPal secrets
- PHPUnit: `APP_ENV=testing`, SQLite `:memory:`
- App version: `package.json` **0.2.76**
- Staging still serves **0.2.73** without this checkout change
- HTTP checks used disposable SQLite `/tmp/tester-6164.sqlite` with seeded catalog. Stage/prod DBs were not wiped or seeded.

### 3. What was tested
- `php artisan test --filter=CheckoutExcludedCartLinesTest`
- `php artisan test --filter='CheckoutPaymentConfigTest|LegalConsentsTest|DoorHandCartTest|PurchasedProductsTest'`
- Full `composer test`, `routes:smoke`, `npm run build`
- Local storefront API: two products, uncheck one line, cart total drop, simulated card checkout, order/invoice/delivery-note/purchases, leftover cart, all-unchecked 422, guest cart merge
- `GET /api/v1/payments/config` on local serve
- Staging `/checkout` opened in browser (login gate; old version)

### 4. Results

| Criterion | Result | Evidence |
|-----------|--------|----------|
| `CheckoutExcludedCartLinesTest` | **PASS** | 4 passed: omitted unpaid lines, 422 when none included, deferred payment leftover cart, session merge keeps unchecked |
| Sibling checkout filters | **PASS** | `CheckoutPaymentConfigTest`, `LegalConsentsTest`, `DoorHandCartTest`, `PurchasedProductsTest` all green |
| Full `composer test` | **PASS** | 340 passed, 5 skipped |
| Uncheck one line: cart total drops; checkout available | **PASS** | Two included lines total **53**; after uncheck product 2, total **26.5**, `is_included: false` on line 514 |
| Order detail lists only included product; unchecked stays in cart | **PASS** | Checkout **201** order **8**, `has_payment: true`, simulated gateway. `GET /api/v1/orders/8` lines `product_id` **[1]**. Leftover cart `[(2, False)]` |
| Invoice and admin delivery note list only included line; totals match charge | **PASS** | Invoice **200** contains included name `Securemme K1 cylinder 30×30 mm nickel` and **not** excluded `... brass`. Amounts **26,50** + shipping **9,00** = **35,50**, matching `grand_total` **35.5**. Delivery note **200** same included name only |
| Uncheck every line: UI blocked + `POST /checkout` 422; cart stays cart | **PASS** | All lines `is_included: false`, total **0**. Checkout **422** `The cart is empty.` Cart id **510** still had 2 lines. UI strings `shop.cart.none_included` present in ca/es/en; `CartPage`/`CheckoutPage` hide checkout when none included |
| Guest cart merge keeps unchecked line | **PASS** | Guest `p-3` unchecked; after login+merge, line **516** `product_id` 3 `is_included: false` |
| `GET /api/v1/payments/config` has a method | **PASS** | Local: `methods.card: true`, `simulated: true` |
| `routes:smoke` / `npm run build` | **PASS** | No HTTP 500; Vite build succeeded |
| Browser `/checkout` with logged-in cart on the new UI | **N/A** | Browser MCP cannot reach loopback serve. Staging `/checkout` is old **0.2.73** and requires login. API + PHPUnit cover inclusion behaviour |
| Live staging checkout after deploy | **N/A** | Fix not deployed |

### 5. Overall
**PASS**

### 6. URLs tested
- `http://127.0.0.1:8766/api/v1/login`
- `http://127.0.0.1:8766/api/v1/cart`, `/cart/lines`, `/cart/merge`
- `http://127.0.0.1:8766/api/v1/orders/checkout`
- `http://127.0.0.1:8766/api/v1/orders/8`, `/invoice`
- `http://127.0.0.1:8766/api/v1/purchases`
- `http://127.0.0.1:8766/api/v1/admin/orders/8/delivery-note`
- `http://127.0.0.1:8766/api/v1/payments/config`
- `http://127.0.0.1:8766/checkout`, `/cart` (SPA shell 200)
- `https://stage-serra.ldeluipy.es/checkout` → login required, footer 0.2.73

### 7. Relevant log excerpts
- `[2026-12-29 15:17:55] local.DEBUG: From: Serralleria ...` mail log after simulated checkout (order placed)
- No `local.ERROR` during the successful checkout HTTP window
