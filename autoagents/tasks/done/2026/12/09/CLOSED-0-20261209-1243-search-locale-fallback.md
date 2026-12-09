---
## Closing summary (TOP)

- **What happened:** Stage storefront/admin catalog search with UI locale ES missed ca-only product names because translation joins filtered to the active locale only.
- **What was done:** Made catalog text search universal across `ca`/`es`/`en` via `CatalogLocale::searchMatchLocales()`, updated storefront (Postgres/SQLite + ES) and admin list controllers, with preferred-locale boost and id dedupe.
- **What was tested:** PHPUnit filter passed (9 passed, 2 Postgres-only skips); acceptance criteria met via Feature tests; stage browser paste not run in tester session.
- **Why closed:** All acceptance criteria passed; overall test report PASS.
- **Closed at (UTC):** 2026-12-09 11:50
---

# Universal catalog search (storefront + admin) — any locale text

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; stage repro 2026-12-09)
- **Number:** #0
- **Related:** Redmine https://redmine.amvara.de/issues/8560 (search); catalog hub #7469

## Operator decision (locked)
**Search bars must be universal** — match catalog text in **any** supported locale (`ca` / `es` / `en`), not only the current UI language. Do **not** fix by mass-translating the catalog.

## Problem / goal
On **stage**, copy-paste of exact product name `COPIA LLAVE IFAM MAGNETICA` into the storefront search returned **no results** with UI language **ES**.

**Root cause (verified storefront):**
- `ProductSearchService` joins `product_translations` with **`pt.locale = <UI locale>` only**.
- ~4385 active products have **`ca` only** (no `es` row); ~33 have `es`.
- `Accept-Language: es` → 0 hits; `ca` → product found (stage id **385**, code `1COPIFAMAGNET`).

**Admin search — same bug (verified 2026-12-09):**
- `AdminProductController@index` filters `translations` with `where('locale', $loc)` where `$loc = CatalogLocale::normalize(app()->getLocale())`.
- Simulated admin query for that name: **`es` → 0**, **`ca` → 1**, **any-locale → 1**.
- Same locale-strict pattern in other admin list search bars (see anchors).

Also locale-strict: storefront `ProductController` listing/`search` filters on products **and packs** (not only `ProductSearchService`).

## Out of scope
- Mass-creating `es`/`en` translation rows.
- Door-hand / unrelated flags.
- Changing default UI language.
- Non-catalog admin searches that do not join translation locale (clients, orders email, etc.) — leave as-is unless they incorrectly filter translation locale.

## Current anchors (locale-strict search — fix all)
**Storefront**
- `app/Services/Search/ProductSearchService.php` (`searchPostgres` / `searchLikeFallback`)
- `app/Services/Search/CatalogProductSearchService.php` + `ScoutElasticsearchProductCatalogSearch.php`
- `app/Http/Controllers/Api/ProductController.php` (product + pack listing search blocks using `$loc`)

**Admin**
- `AdminProductController.php` — products search bar
- `AdminPackController.php`
- `AdminCategoryController.php`
- `AdminFeatureController.php`
- `AdminFeatureNameController.php` (feature names + nested feature search)
- `AdminKeyColorController.php`
- `AdminVariantGroupController.php` (product name via translations)

**Support / tests**
- `app/Support/CatalogLocale.php` (`SUPPORTED`, `fallbackChain`)
- `resources/js/api.js` (`Accept-Language` from i18n — keep; backend must be universal)
- `tests/Feature/ProductCatalogSearchByLocaleTest.php` — **rewrite** (old test encodes strict-locale behaviour)
- `tests/Feature/ProductSearchServiceTest.php` + add admin search coverage (at least products; packs nice-to-have)

## High-level instructions for coder
1. **Policy:** text search over translated catalog fields matches **any** locale row (`ca`/`es`/`en`). UI locale may still **boost** ranking / display name via existing fallback; it must **not** exclude other locales.
2. **Storefront `ProductSearchService`:** drop preferred-only join; search all supported locales (or `IN` fallback chain covering all); **dedupe** by `products.id`; boost preferred locale in `search_rank`. Mirror on SQLite fallback.
3. **Elasticsearch path:** query across `search_text_*` (all locales) with same dedupe/boost; DB fallback stays consistent.
4. **`ProductController` storefront listing search** (products + packs + feature name filters in those blocks): remove `where('locale', $loc)` from match predicates (keep locale only for display/order helpers if needed).
5. **Admin list search bars** listed above: remove locale constraint on translation `whereHas` / joins used for **search**. Prefer a tiny shared helper (e.g. “translation text matches term in any CatalogLocale”) to avoid drift. Still match `code` / non-translated columns as today.
6. **Tests:**
   - Ca-only product name found via `ProductSearchService` and storefront search API with locale **`es`** and **`en`**.
   - Admin products index search with `Accept-Language: es` (or `app()->setLocale('es')`) finds the same ca-only product by exact name.
   - CA UI still works; dedupe / no duplicate ids.
   - Delete or invert `test_text_search_only_hits_active_locale_content`.
7. No `migrate:fresh` / wipe / seed on stage/prod. Work on `autoagents` branch; project standards + i18n only if new strings (unlikely).

## Acceptance criteria
- [x] Storefront (ES/EN/CA UI): exact paste of ca-only product name returns that product
- [x] Admin **Products** search (ES UI / Accept-Language es): same ca-only name returns the row
- [x] Admin packs / categories / features / feature-names / key-colors / variant-groups search: no longer locale-gated on translation match (spot-check or tests)
- [x] Storefront product+pack listing `search`/`q` params likewise universal
- [x] Results deduped by entity id; PHPUnit green on SQLite; no destructive DB ops
- [x] Elasticsearch aligned or documented if driver active

## Implementation notes (coder)
- Added `CatalogLocale::searchMatchLocales()` for universal `whereIn` on translation search.
- `ProductSearchService`: join all locales, `GROUP BY` / dedupe, preferred-locale rank boost (Postgres + SQLite).
- ES `ElasticsearchEngine::queryClause` + suggest path search all `search_text_*` / `name_*` with preferred boost.
- Admin + storefront listing controllers use `searchMatchLocales()`.

## Testing instructions

### Automated
```bash
php artisan test --filter='ProductCatalogSearchByLocaleTest|ProductSearchServiceTest|CaseInsensitiveSearchTest'
```
Expect: all related tests pass (Postgres-only typo/ranking cases may skip on SQLite).

### Manual / stage
1. Storefront UI language **ES**: paste `COPIA LLAVE IFAM MAGNETICA` in navbar search → product `1COPIFAMAGNET` (or local ca-only fixture) appears.
2. Repeat with UI **EN** and **CA** → same product found.
3. Admin → Products, language **ES**, search same name → row listed.
4. Spot-check Admin Packs / Categories search with a ca-only translated name while UI is ES.
5. Confirm no duplicate product rows for a multi-locale product that matches in more than one locale.
6. If Elasticsearch is enabled on an env: same ES-UI search still finds ca-only text (or falls back to DB).

## Test report

- **Date/time (UTC):** 2026-12-09 11:49:38 – 11:49:48 UTC
- **Log window:** laravel.log reviewed for same window (no new ERROR/Exception from these runs)
- **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, `APP_ENV=local` (PHPUnit/SQLite; no migrate:fresh / wipe / seed)
- **GitHub:** issue #0 (none) — no `agent:testing` label applied

### What was tested
1. Automated filter from Testing instructions:
   `php artisan test --filter='ProductCatalogSearchByLocaleTest|ProductSearchServiceTest|CaseInsensitiveSearchTest'`
2. Code spot-check: `CatalogLocale::searchMatchLocales()` used in Admin + storefront listing controllers; `ProductSearchService` searches full `fallbackChain` (all of `ca`/`es`/`en`) with GROUP BY dedupe + preferred boost; ES `queryClause` includes all `search_text_*`.
3. Manual stage UI (COPIA LLAVE IFAM MAGNETICA) — **not run** in this agent session (no stage browser pass); covered by Feature tests with ca-only fixtures.

### Results (acceptance criteria)

| Criterion | Result | Evidence |
|-----------|--------|----------|
| Storefront ES/EN/CA: ca-only name found | **PASS** | `test_text_search_finds_ca_only_product_from_es_and_en_ui`; `test_storefront_catalog_search_api_finds_ca_only_with_es_locale` |
| Admin Products search with Accept-Language es | **PASS** | `test_admin_products_search_finds_ca_only_name_with_es_accept_language` |
| Admin packs/categories/features/… not locale-gated | **PASS** | `searchMatchLocales()` in AdminPack/Category/Feature/FeatureName/KeyColor/VariantGroup controllers |
| Storefront product+pack listing `search`/`q` universal | **PASS** | `ProductController.php` uses `searchMatchLocales()` for product + pack blocks |
| Dedupe by id; PHPUnit green on SQLite; no destructive DB | **PASS** | `GROUP BY products.id` / groupBy; 9 passed, 2 skipped (Postgres-only); no destructive commands |
| Elasticsearch aligned | **PASS** | `ElasticsearchEngine` builds fields for all `search_text_*` with preferred boost |
| Case-insensitive regression | **PASS** | `CaseInsensitiveSearchTest` storefront + admin |

**PHPUnit summary:** Tests: 2 skipped, 9 passed (36 assertions). Exit 0. Skips: trigram typo + ranking smoke (Postgres-only) — expected on SQLite.

### Overall: **PASS**

### URLs tested
N/A (automated Feature/API tests only; stage manual paste deferred)

### Relevant log excerpts
No search-related ERROR/Exception in `storage/logs/laravel.log` during 11:49:38–11:49:48 UTC. Older unrelated lines (CSRF / Stripe test key / OAuth) outside this window ignored.
