# Product special fields: CATEGORIA · MARCA · MODEL · CODI

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; 2026-12-14)
- **Number:** #0
- **Env:** implement + validate on **stage** first. Prod **data** backfill/migration of existing rows is a **separate operator-approved step** later (stage DB ≠ prod DB). Schema/code ships via `autoagents` → stage deploy as usual.

## Operator decisions (locked)
1. **MARCA** — first-class, **selectable** (not a soft feature). Dedicated admin **CRUD section** for brands (list/create/edit; same spirit as categories/feature-names).
2. **MODEL** — first-class **free-text** column on product (examples live in product names in prod, e.g. SIDESE Model 230, Capçal B-01, Securemme K1 — field is free text, not parsed from name in this FEAT).
3. **CODI** — keep as today’s `products.code` (placement/behaviour unchanged aside from storefront meta line below).
4. **Storefront** — where category currently shows alone (orange line above title), show:  
   `CATEGORIA · MARCA · MODEL · CODI` as **`Foo · Bar · Lorem`** (skip empty parts; category may remain link). Reference screenshot: Discord attachment product detail header with `CILINDROS`.
5. **Migrate** products that have feature `brand` → set new `brand_id` to the matching brand row (auto). **Do not delete** feature name `brand` / its feature values yet (keep selectable in features UI for now).
6. **Do not touch** categories that are brand-like (MOTTURA, ABUS, IFAM, … as `product_categories`). Out of scope.

## Problem / goal
Category and code are already special; brand (and model) should not be “just another feature”. Admin create/edit must lead with the four special fields. Storefront must surface all four in the header meta line.

## Current anchors
- `products.category_id`, `products.code`
- Feature `feature_names.code = brand` (values SECUREMME, M&C, KESO, ABUS, DMC, DISEC); few product links (e.g. product 1 → ABUS on prod snapshot)
- Admin: `AdminProductForm.jsx` (category + features block); feature-names admin as pattern for brands CRUD
- Storefront: `ProductDetailPage.jsx` (`product-detail__category` + `product-detail__code`)
- Preview modal / ProductCard if they show category — align meta if trivial

## Data model (proposed)
- Table **`brands`** (+ translations ca/es/en name, `code`/`slug` optional, `is_active`)
- `products.brand_id` nullable FK
- `products.model` nullable string
- One-time **data** migration/command: for each product with feature brand value X, ensure brand row X exists and set `brand_id` (idempotent). Safe on stage now; **re-run on prod only when operator OK**.

## High-level instructions for coder
1. Additive migrations for `brands` (+ translations) and product columns; admin API + SPA pages for brands CRUD; nav entry under admin.
2. Product admin form: at the **top** of create/edit — Category, Brand (select), Model (text), Code (existing control). Brand options from brands API (active).
3. Validation/resources: expose `brand` / `model` on admin + public product resources.
4. Storefront detail (+ preview if needed): meta line `category · brand · model · code` (` · ` separators; omit empties). i18n labels only if needed; values as stored/translated.
5. Seed/migrate brands from existing feature `brand` values; map product_features → `brand_id`. **Keep** feature `brand` in DB and features UI.
6. Tests (CRUD brand, product attach brand/model, storefront/resource JSON, migration idempotent). Version + CHANGELOG. `autoagents` branch. No destructive DB. No prod-only data wipe.

## Acceptance criteria
- [ ] Admin brands section: create/edit/list brands
- [ ] Product form leads with category, brand select, model text, code
- [ ] Storefront shows `Foo · Bar · Lorem` style meta from the four fields
- [ ] Feature brand values copied into brands + product `brand_id` where linked; feature `brand` still exists
- [ ] Brand-as-category rows untouched
- [ ] PHPUnit green; stage migrate OK; prod data remap deferred to operator OK

## Testing instructions
(to be filled by coder before UNTESTED-)
