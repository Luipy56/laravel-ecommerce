---
## Closing summary (TOP)

- **What happened:** Stripe and Revolut checkout confirm returned the raw order graph, including nested catalog products that could expose internal `purchase_price`.
- **What was done:** Confirm endpoints now return a customer-safe order stub, and `Product` JSON hides `purchase_price` while admin product APIs still expose it.
- **What was tested:** Cost-price confirm tests, sibling Stripe/product/payment suites, full `composer test` (340 passed), routes smoke, frontend build, and local catalog/admin/confirm HTTP checks all passed. Live staging PSP confirm was not applicable because the fix was not deployed.
- **Why closed:** All acceptance criteria passed on the working tree.
- **Closed at (UTC):** 2026-12-29 15:20
---

# Payment confirmation can expose internal product cost

## GitHub Issue
- **Issue:** https://github.com/Luipy56/laravel-ecommerce/issues/64
- **Number:** #64
- **Labels:** security, security-police
- **Created:** 2026-12-28T01:32:59Z

## Problem / goal
Stripe and Revolut checkout confirm returned the raw Eloquent order, including nested catalog products. That JSON could include internal cost (`purchase_price`), which the public product API does not expose.

Affected paths: `POST /api/v1/payments/stripe/checkout/confirm`, `POST /api/v1/payments/revolut/checkout/confirm`, `Product` JSON serialization.

Do not copy credentials, tokens, or operator-mail detail into this task, commits, or comments.

## High-level instructions for coder
- Read the full issue at https://github.com/Luipy56/laravel-ecommerce/issues/64
- Identify affected paths under app/, routes/, resources/js/, database/, tests/
- Implement minimal, on-scope changes for laravel-ecommerce
- Follow .cursor/rules/project-standards.mdc and i18n (ca/es/en)
- Add **Testing instructions** before renaming to UNTESTED-

## Testing instructions
1. Automated: `php artisan test --filter=CheckoutConfirmCostPriceTest`. Expect all green. Also run `php artisan test --filter='StripeCheckoutConfirmApiTest|ProductContainsKeysTest|CheckoutPaymentConfigTest'`.
2. Public catalog: `GET /api/v1/products/{id}` for a product that has a purchase price in admin. The JSON must not contain `purchase_price`.
3. Admin: sign in and open the same product. Admin product JSON must still include `purchase_price`.
4. Storefront card checkout: sign in, pay with Stripe (or the local simulated card path if Stripe keys are absent). After return, confirmation must succeed and the order detail must open. Inspect the confirm JSON: it must include `data.order.id` and `data.has_payment`, and it must not include `purchase_price` or nested product lines.
5. Storefront Revolut checkout: same check on `POST /api/v1/payments/revolut/checkout/confirm`. The customer order page after confirm must still load.
6. Unauthenticated confirm calls must stay 401 JSON.
7. Do not run `migrate:fresh`, `db:wipe`, or seed against stage/prod.

## Implementation notes
- Confirm endpoints now return a customer-safe order stub (`id`, `status`, `kind`) instead of the Eloquent graph. The SPA already used only `data.order.id` and `data.has_payment`.
- `Product::$hidden` includes `purchase_price` so Eloquent dumps cannot leak cost. Admin product APIs still expose it through `AdminProductResource`.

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
- Host `.env`: `APP_ENV=local`, `APP_DEBUG=true`; Stripe/Revolut secrets absent, simulated card enabled
- PHPUnit: `APP_ENV=testing`, SQLite `:memory:`
- App version: `package.json` **0.2.76**
- Staging still serves **0.2.73** without `CheckoutConfirmOrderPayload.php`
- HTTP checks used disposable SQLite. Stage/prod DBs were not wiped or seeded.

### 3. What was tested
- `php artisan test --filter=CheckoutConfirmCostPriceTest`
- `php artisan test --filter='StripeCheckoutConfirmApiTest|ProductContainsKeysTest|CheckoutPaymentConfigTest'`
- Full `composer test`, `routes:smoke`, `npm run build`
- Local public product JSON, admin product JSON, unauthenticated confirm 401, simulated checkout + order detail, confirm calls without PSP keys

### 4. Results

| Criterion | Result | Evidence |
|-----------|--------|----------|
| `CheckoutConfirmCostPriceTest` | **PASS** | 4 passed: public product hides cost; admin product still returns `purchase_price`; Stripe confirm JSON has `data.order.id` and `data.has_payment` and no `purchase_price` / nested lines; Revolut confirm same |
| Sibling filters | **PASS** | `StripeCheckoutConfirmApiTest` (unauth 401), `ProductContainsKeysTest`, `CheckoutPaymentConfigTest` green |
| Full `composer test` | **PASS** | 340 passed, 5 skipped |
| Public `GET /api/v1/products/{id}` omits `purchase_price` | **PASS** | Products 1 and 2 JSON have no `purchase_price` (seeded cost exists in admin) |
| Admin product JSON still includes `purchase_price` | **PASS** | `GET /api/v1/admin/products/1` **200**, `purchase_price` **14.3** |
| Storefront card checkout: confirm/order succeed; confirm JSON safe | **PASS** | Simulated card checkout **201**, order **8** opened via `GET /api/v1/orders/8` with `has_payment: true` and no `purchase_price`. PHPUnit inspected Stripe confirm JSON (`data.order.id`, `data.has_payment`, no cost, no nested lines). Live Stripe keys absent locally, so confirm URL was not returned |
| Revolut confirm JSON safe; customer order page still loads | **PASS** | PHPUnit Revolut confirm: `data.order.id` + `data.has_payment`, no `purchase_price`. Local Revolut keys absent: authenticated confirm **422** method unavailable, body has no `purchase_price` |
| Unauthenticated confirm → 401 JSON | **PASS** | Stripe and Revolut confirm **401** `{"message":"Unauthenticated."}` on local and loopback staging-env |
| `routes:smoke` / `npm run build` | **PASS** | No HTTP 500; Vite build succeeded |
| Live staging PSP confirm after deploy | **N/A** | Fix not deployed. Staging checkout requires login |

### 5. Overall
**PASS**

### 6. URLs tested
- `http://127.0.0.1:8766/api/v1/products/1`, `/products/2`
- `http://127.0.0.1:8766/api/v1/admin/products/1`
- `http://127.0.0.1:8766/api/v1/payments/stripe/checkout/confirm`
- `http://127.0.0.1:8766/api/v1/payments/revolut/checkout/confirm`
- `http://127.0.0.1:8766/api/v1/orders/checkout`, `/orders/8`
- `http://127.0.0.1:8766/api/v1/payments/config`
- `http://127.0.0.1:8767/api/v1/payments/stripe/checkout/confirm` (401)
- `https://stage-serra.ldeluipy.es/checkout` (old deploy)

### 7. Relevant log excerpts
- PHPUnit: `[2026-12-29 15:16:13] testing.ERROR: Invalid API Key provided: sk_test_x` from existing Stripe tests with dummy keys
- No confirm response in the HTTP window contained `purchase_price`
