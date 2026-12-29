# Changelog

## [0.2.77] - 2026-12-29

### Fixed
- **Payment confirmation (#64):** Stripe and Revolut checkout confirm now return a customer-safe order stub (`id`, `status`, `kind`) with `has_payment`. Nested catalog rows are omitted. Product JSON hides internal `purchase_price`; admin product APIs still expose it.

## [0.2.76] - 2026-12-29

### Fixed
- **Checkout cart inclusion (#63):** Unchecked cart lines are no longer copied onto the paid order, invoice, or delivery note. They stay on the customer cart. Checkout is refused when no line is included. Session cart merge keeps the include flag.

## [0.2.75] - 2026-12-29

### Fixed
- **Inactive admin access (#62):** Deactivating an admin now ends that account’s existing session. Later admin API calls and shared report routes return 401, and a new login is refused until the account is active again.

## [0.2.74] - 2026-12-29

### Fixed
- **Admin login (#61):** Staging and production no longer show the one-click admin helper, even if `ADMINAUTOLOGIN` is set. The SPA no longer ships default operator credentials. Login and existing admin sessions are rejected when the account still uses the published default password. Local-only helper remains available when `APP_ENV=local`. Operators can set a unique password with `php artisan admin:set-password`.

## [0.2.73] - 2026-12-29

### Fixed
- **Inactive client access:** Deactivated storefront accounts can no longer sign in with password or Google, keep using an existing session, reset the password, or complete email verification. Admin deactivation rotates `remember_token` and drops matching database sessions. (#65)

## [0.2.72] - 2026-12-29

### Changed
- **001 issue intake:** `security` and `security-police` no longer block GitHub pickup. The only human hold is **`waiting for human validation`**. New 016 findings still get that waiting label at birth.

## [0.2.71] - 2026-12-29

### Added
- **016 security police (report-only):** Weekly Laravel/React review on stage. Findings open public GitHub issues labeled `security`, `security-police`, and `waiting for human validation`. Mail and Discord `#project-serra` notify without an LLM. Fingerprint dedupe avoids re-filing the same defect. **001** does not intake those issues while the waiting label stays on.

### Changed
- **Autoagents idle git:** Ignore stray `/var/loop/` digests and treat 016 local stamps as non-committer noise so an idle loop does not ship version-only commits.

## [0.2.70] - 2026-12-14

### Changed
- **Cart installation CTA (light theme):** White/light card with dark title and muted subtitle so the control matches the light cart page. Off: soft grey border, neutral wrench, grey switch. On: brand orange→rust gradient border/icon/switch on the same light fill (no dark `#1c1c1e` inset). Layout and API unchanged.

## [0.2.69] - 2026-12-14

### Changed
- **Cart installation CTA (proposal match):** Dark inset card with wrench icon · title/subtitle · switch. Off: quiet border + neutral wrench + off subtitle. On: brand orange→rust gradient border and switch track, brand wrench, “selected” subtitle. Info **i** kept beside the title; same `installation_requested` API. New i18n keys ca/es/en.

## [0.2.68] - 2026-12-14

### Changed
- **Cart installation CTA polish:** Featured panel uses Serra brand gradient (`#f75211` → `#8b2400`) with a custom switch (check thumb when on). Soft wash when off; filled gradient + glow when on. Info **i** restyled for contrast; same toggle API behaviour and bottom-left placement.

## [0.2.67] - 2026-12-14

### Added
- **Product brands + model:** First-class `brands` (+ translations) with admin CRUD (`/admin/brands`); `products.brand_id` and free-text `products.model`. Product form leads with category · brand · model · code. Storefront product detail meta line shows the four fields (` · ` separators, omit empties). Idempotent `brands:remap-from-features` (also after seed) copies feature `brand` values into brands and sets `brand_id`; feature `brand` kept. Additive migration only.

## [0.2.66] - 2026-12-14

### Changed
- **Cart installation CTA:** Removed the thin top «Solicitar instalación» bar; large selectable panel now sits bottom-left of the cart card (left of totals/checkout). Info **i** tooltip moved into the panel; same `installation_requested` API behaviour.

## [0.2.65] - 2026-12-14

### Changed
- **Admin product form:** «Características» / features collapse opens by default on create and edit (toggle still closes).

## [0.2.64] - 2026-12-14

### Changed
- **autoagents:** Archived CLOSED task `included-keys-count` under `autoagents/tasks/done/2026/12/14/`; queued FEAT tasks for product brand/model special fields and cart installation CTA visual; added cart CTA mockup under `docs/ui-refs/`.

## [0.2.63] - 2026-12-14

### Added
- **Admin image drag-reorder:** Product and pack edit forms support `@dnd-kit` drag-and-drop on gallery thumbnails. `PUT admin/products|packs/{id}/images/reorder` rewrites `sort_order` (first = primary). Pending create files reorder locally only. Hint strings ca/es/en.

## [0.2.62] - 2026-12-14

### Added
- **Product included keys count:** Nullable `products.included_keys_count` when «Contiene llaves» (`contains_keys`) is on; admin requires integer ≥ 1, clears to null when unchecked. Exposed on admin/public product JSON; storefront detail and preview show “+ N keys” (ca/es/en). Additive migration only.

## [0.2.61] - 2026-12-09

### Fixed
- **Universal catalog search:** Storefront navbar/API search, product+pack listing filters, and admin list search (products, packs, categories, features, feature names, key colors, variant groups) match translated text in **any** locale (`ca`/`es`/`en`). Preferred UI locale still boosts ranking; Elasticsearch multi_match/suggest aligned. Fixes ES UI missing ca-only names (e.g. `COPIA LLAVE IFAM MAGNETICA`).

## [0.2.60] - 2026-12-09

### Added
- **Product door hand (left/right):** Admin flag `requires_door_hand` + optional internal label; shopper must choose Izquierda/Derecha with diagram help before add-to-cart. Cart lines are qty 1 and never merge; packs collect per-component hands. Shown on cart, orders, invoice and delivery note (ca/es/en). Additive migration only.

## [0.2.59] - 2026-12-09

### Changed
- **Pack list price visual:** Shared `StrikethroughPrice` (grey text, same size as selling price, red diagonal slash). Shown on pack detail, catalog pack cards (`ProductCard` / `PackCard`), and pack preview modal when `list_price` / discount applies.

## [0.2.58] - 2026-12-09

### Added
- **Per-product / per-pack key colors:** Additive pivots `product_key_color` and `pack_key_color`. Admin assigns a subset of catalog colors when `contains_keys` is on; storefront and cart only offer assigned active colors; cart rejects unassigned `key_color_id` (422). Migration backfills active colors onto existing contains-keys products/packs.

## [0.2.57] - 2026-12-09

### Fixed
- **Case-insensitive search:** Storefront catalog and admin list text filters use Postgres `ILIKE` via `CaseInsensitiveLike` (SQLite keeps `LIKE`). Covers products/packs, clients, orders email, features, key-colors, FAQs, admin chat/explorer, and related admin indexes.

## [0.2.56] - 2026-12-09

### Added
- **Products `contains_keys`:** Additive column independent of `is_extra_keys_available`; backfill sets `contains_keys=true` where extra keys were already on. Storefront key colors gate on `contains_keys`; extra-key qty stays on `is_extra_keys_available`. Admin product form/show warn (ca/es/en) when extra keys are on without contains keys.

## [0.2.55] - 2026-12-07

### Removed
- **Privacy / GDPR:** Dropped DPO/DPD contact (Sandra Gobeaux / Grupo Data) from privacy SPA locales and UI; docs note no DPD appointed (small enterprise); `LegalPagesContentTest` asserts DPO keys absent.

## [0.2.54] - 2026-12-07

### Changed
- **Admin clients:** `/admin/clients/:id` is read-only ficha (details + contacts/addresses); edit, contact/address CRUD, and anonymise live on `/admin/clients/:id/edit` with Edit link on show (same pattern as orders).

## [0.2.53] - 2026-12-07

### Changed
- **Legal fill (admin answers):** Privacy DPO set to Sandra Gobeaux / Grupo Data / `sandra.gobeaux@grupodata.es` (en/ca/es); Terms of Sale withdrawal (14 days), return-shipping split, refund-per-law, and 2-year guarantee wording; extended product “seal” warranty still `[POR ESPECIFICAR]`; additive upsert migration `2026_12_07_174600_*`; `LegalPagesContentTest` + `docs/gdpr-compliance.md` updated.

## [0.2.52] - 2026-12-07

### Changed
- **autoagents:** Archived CLOSED legal FEAT tasks **1706–1709** (EN legal pack, checkout/register consents, CA/ES translations, `/web/` legal align) under `autoagents/tasks/done/2026/12/07/`.

## [0.2.51] - 2026-12-07

### Changed
- **Marketing `/web/` legal pages:** `avislegal` / `privacitat` / `cookies` **301** to shop SPA (`/legal-notice`, `/privacy-policy`, `/cookies`); footer links and apex legacy `*.php` redirects updated; removed from marketing sitemap entries. Shop remains single legal source of truth (no browse-as-consent copy).

## [0.2.50] - 2026-12-07

### Added
- **Legal pages CA/ES:** Catalan and Spanish translations for legal notice, privacy, cookie policy, and Terms of Sale (`terms_ca` / `terms_es` via seeder + additive migration); `[POR ESPECIFICAR]` preserved; `LegalPagesContentTest` asserts per-locale identity and opt-in cookie wording.

## [0.2.49] - 2026-12-07

### Added
- **Checkout Terms of Sale consent:** required unchecked-by-default checkbox on `CheckoutPage` (link to `/terms` + privacy reminder); API `orders/checkout` requires `accept_terms_of_sale` and records `client_consents` type `terms_of_sale` (`app.terms_of_sale_version`); `LegalConsentsTest` covers register privacy gates and checkout reject/accept paths.

## [0.2.48] - 2026-12-07

### Added
- **Admin clients edit + GDPR anonymise:** `PUT admin/clients/{id}`, contact/address CRUD, `POST …/anonymize`; shared `ClientAnonymizationService` with storefront profile destroy; editable ficha UI with confirm modals (deactivate vs anonymise); `AdminClientUpdateAnonymizeTest`.

## [0.2.47] - 2026-12-07

### Added
- **Legal pages (EN pack):** shop routes `/legal-notice`, `/cookies`; rewritten `/privacy-policy`; distance-selling Terms of Sale in `shop_settings` (`terms_en` + temporary EN for ca/es) via seeder and additive migration; footer + cookie banner links; CIF **B67344291** / SERRALLERIA SOLIDARIA S.L.; `LegalPagesContentTest`.

### Changed
- **Privacy / GDPR docs:** controller identity and processors (Stripe, PayPal, Revolut, GTM) updated in `docs/gdpr-compliance.md`; `app.privacy_policy_version` default `2026-12-07`.

## [0.2.46] - 2026-12-07

### Added
- **Cloudflare Turnstile on register:** site/secret via `TURNSTILE_*` env; widget on `RegisterPage` when site key set; server siteverify before creating a client; fail closed on production/staging without secret (`RegisterTurnstileTest`, `docs/CONFIGURACION_TURNSTILE.md`).

## [0.2.45] - 2026-12-07

### Added
- **Register honeypot:** off-screen `website` field on `RegisterPage`; filled honeypot returns benign `200` without creating a client or session (`RegisterHoneypotTest`).

## [0.2.44] - 2026-12-07

### Added
- **Autoagents FEATs:** register honeypot + Cloudflare Turnstile; email/active gate held as HOLD doc (not in active queue).

## [0.2.43] - 2026-12-05

### Fixed
- **Autoagents idle noise:** 001 reviewer stamp is gitignored local memory; loop discards accidental idle `package.json` bumps; 001/committer prompts forbid stamp-only commit/push so Stage CI/CD is not spammed when the task queue is empty.

## [0.2.37] - 2026-12-05

### Added
- **Tarifa import prep:** Artisan `products:import-bilma-tarifa` (dry-run by default; `--execute` to write) plus mapped CSVs/scripts under `tools/imports/bilma-tarifa-2026/` and `tools/imports/disfeco-tarifa-2026/`.

## [0.2.36] - 2026-11-17

### Fixed
- **SEO / GSC:** production nginx redirects use `https://$host/...` so Location is not http behind the TLS edge.

## [0.2.35] - 2026-11-17

### Fixed
- **SEO / GSC:** apex `/index.php` permanently redirects to `/` (stops self-canonical duplicate).
- **SEO / GSC:** legacy apex marketing `*.php` URLs permanently redirect to `/web/{slug}` (nginx + Laravel); `qui-som.php` maps to `/web/nosaltres`.
- **PHPUnit:** set `APP_BASE_PATH` in `tests/bootstrap.php` so a symlinked `vendor/` cannot boot another env tree.

## [0.2.34] - 2026-11-11

### Fixed
- **GTM import JSON:** `consentType.type` enum corrected from lowercase `list` to `LIST` in `docs/gtm/gtm-kgm5zjlj-remaining-ecommerce.json` (reimport-safe).

### Changed
- **Redmine hub #7469:** description aligned to production deploy `0.2.30` on `prod` and integration tip (see ticket; not stored in repo).

## [0.2.33] - 2026-11-11

### Changed
- **Analytics docs:** note that Redmine `#8465` issue description mirrors the full Textile technical documentation for offline/Redmine-first reading.

## [0.2.32] - 2026-11-11

### Added
- **Analytics docs pack:** `docs/analytics/` (architecture, configuration, events, consent, testing, operations, pending purchase validation). Reconcile `docs/analytics-ga4-gtm.md` as entry pointer. Redmine `#8465`.

## [0.2.31] - 2026-11-11

### Changed
- **Analytics docs:** record GTM Merge import complete (17 elements), Preview/DebugView validation passed, container still unpublished, purchase test still pending. See `docs/analytics-ga4-gtm.md`.

## [0.2.30] - 2026-11-11

### Changed
- **Analytics prod:** document GTM `send_page_view=false` / SPA page_view tags already in container; add merge-import JSON `docs/gtm/gtm-kgm5zjlj-remaining-ecommerce.json`; mark production deploy authorized (env + rebuild). GTM publish remains manual.

## [0.2.29] - 2026-11-11

### Added
- **GA4 via GTM:** Consent Mode v2 defaults denied; GTM loads only after analytics consent; shop `dataLayer` ecommerce + SPA page views; marketing `/web` consent banner + GTM loader. See `docs/analytics-ga4-gtm.md` (GTM UI publish still required; prod deploy not auto-run).

## [0.2.28] - 2026-11-11

### Fixed
- **Footer social links:** Instagram `serralleria_solidaria`, LinkedIn company page with accented slug, YouTube `@serralleriasolidaria7307` (aligned shop + marketing footers).

## [0.2.27] - 2026-11-11

### Changed
- **Sitemap:** list canonical marketing pages under `/web` (no `.php`); drop ignored `priority` / `changefreq`; `lastmod` only from real file/DB timestamps.
- **Marketing SEO:** top-level `*.php` URLs 301 to extensionless `/web/{slug}`; pages emit `rel=canonical` (modal is `noindex`, excluded from sitemap).

### Fixed
- **Marketing contact page:** PHPMailer autoload no longer defines removed `__autoload()` on PHP 8.2 (page was fatal before HTML).

## [0.2.26] - 2026-11-10

### Fixed
- **Storefront footer:** X/Twitter points to `@serralsolidaria` (was a 404 handle); corporate/legal site links go to `/web/` on the apex.
- **Marketing site footer:** physical address aligned with the shop (Ignasi Barraquer I Barraquer 15, 08310 Argentona); clear link to the online shop; contact page shows the same address.

## [0.2.25] - 2026-11-09

### Changed
- **Agent pre-push / Stage CI:** require `composer test` before pushing app-code; one push per logical task; Stage workflow concurrency cancels overlapping deploys; `deploy-stage.sh` uses flock + stronger orphan cleanup (fixes false Failed from Docker name races).

## [0.2.24] - 2026-11-09

### Changed
- **Public URL model:** apex `serralleriasolidaria.cat` is the shop; classic marketing site served at `/web` (path prefix, not subdomain).
- **Google OAuth / APP_URL:** production callback on apex `/auth/google/callback`.
- **Sitemap:** shop URLs on apex; marketing entry is `/web`.

## [0.2.23] - 2026-11-09

### Added
- **Marketing site stack:** classic PHP/HTML site under `static-site/` with dedicated Compose project `serra-static` (own nginx + PHP-FPM on `127.0.0.1:18083`) — separate from Laravel PHP.
- **Cross-links:** marketing nav/footer → `tienda.serralleriasolidaria.cat`; shop footer → corporate apex.

### Changed
- **SEO sitemap:** shop URLs use `SITEMAP_BASE_URL` (tienda); marketing apex listed via `MARKETING_BASE_URL` (no `/web` path).
- **Google OAuth docs / prod expectation:** redirect on tienda host while apex serves marketing.
- **Contact form SMTP:** reads `STATIC_SMTP_*` from env (`.env.static` on host); secrets removed from PHP source.

## [0.2.22] - 2026-11-09

### Changed
- **Docker PHP base image:** pin `php:8.2.35-fpm-bookworm` (explicit patch) instead of floating `php:8.2-fpm-bookworm`.

## [0.2.21] - 2026-10-27

### Fixed
- **Sitemap XML:** escape `<?xml` so Blade no longer fatals with “unexpected identifier version” (HTTP 500).

### Changed
- **Sitemap / robots:** canonical host `https://serralleriasolidaria.cat` via `SITEMAP_BASE_URL`; includes `/web` (static site), shop pages, categories, products, and packs.

## [0.2.20] - 2026-10-27

### Fixed
- **Product image upload on prod:** mount persistent `uploads_prod` volume for `public/uploads` (app write + nginx serve); entrypoint ensures ownership.
- **Admin create flow:** after save, redirect to product/pack detail; if image upload fails, still open the ficha with a warning instead of a bare Server Error.

## [0.2.19] - 2026-10-27

### Fixed
- **Admin product/pack create with images:** send JSON body first (so nested `translations` stay an object/array), then upload images via the dedicated endpoint — avoids FormData turning `translations` into `"[object Object]"` and Laravel rejecting with “must be an array”.

## [0.2.18] - 2026-10-27

### Fixed
- **Admin sessions after client purge:** drop FK `sessions.user_id → clients` (shared session table for client + admin guards); admin Configuración / lists no longer 500 with opaque “Server Error”.
- **Admin categories & features:** show API load errors (HTTP status + message) instead of an empty list with no explanation.

## [0.2.17] - 2026-10-27

### Changed
- **Prod/stage DB integrity:** new always-on Cursor rule `prod-db-no-destructive.mdc`; migration policy now prefers **additive** migrations on long-lived DBs (no rewrite + `migrate:fresh` on prod/stage); Artisan blocks `migrate:fresh` / `db:wipe` / `db:seed` when `APP_ENV` is `production` or `staging` (override `SERRA_ALLOW_DESTRUCTIVE_DB=1` only). Maestro Serra CONTEXT + autoagents prompts aligned.

## [0.2.16] - 2026-10-12

### Added
- **Sierra UX:** animated «Cargando.» / «..» / «...» while thinking; Markdown renderer (lists + GFM tables) in the chat bubble.
- **Sierra writing:** `WRITING.md` in the pack (tables/lists, no em dash); tool fallbacks emit Markdown tables; reply sanitizer strips —/–.

## [0.2.15] - 2026-10-12

### Added
- **Sierra:** script-generated fallback banner in chat (reason + «no es el LLM») when Cursor/Ollama fails; UI warning badge.

## [0.2.14] - 2026-10-12

### Fixed
- **Sierra Cursor auth:** single live bind of Maestro’s `/root/.config/cursor/auth.json` (no seeded copies); scratch HOME + symlink only.

## [0.2.13] - 2026-10-12

### Changed
- **Sierra (Maestro’s daughter):** always-answer agent — pack is the action catalog; free-text LLM output accepted; no more dead-end «No estoy segura». Meta/catalog intros from CONTEXT; `stats_get top_products`; Cursor loads `./pack/` like Maestro injects project context.

## [0.2.12] - 2026-10-06

### Fixed
- **Sierra:** if the LLM runs a tool but fails to draft the final reply, still return the tool data (no double heuristic run).

## [0.2.11] - 2026-10-06

### Changed
- **Sierra agent architecture:** LLM-first with admin-chat pack as catalog (Maestro-style); heuristic is deny/hint/fallback only. Multi-intent greetings no longer swallow data questions. `order_search` returns money totals; Cursor uses `--mode ask`.

## [0.2.10] - 2026-10-06

### Fixed
- **Sierra + Cursor:** writable HOME for cursor-agent (auth seed + project dirs); clear tool intents skip LLM; recent invoices, demo/capabilities, list packs/categories.

## [0.2.9] - 2026-10-06

### Fixed
- **Sierra chat:** stick-to-bottom autoscroll on send/receive; pauses when the operator scrolls up.

## [0.2.8] - 2026-10-06

### Changed
- **Sierra:** aggregate counts show total plus active/inactive labels instead of raw `1: N`.

## [0.2.7] - 2026-10-06

### Changed
- **Sierra (admin chat):** assistant renamed to Sierra; greetings/identity reply without tools; product search needs a code/name; tool results formatted in Spanish (no raw `products total=` dumps).
- **Cursor provider:** PHP-FPM uses `ADMIN_CHAT_CURSOR_HOME` so auth is readable by www-data.

## [0.2.6] - 2026-10-06

### Changed
- **Admin chat key:** white disc (not theme base), tighter crop, slightly brighter mark.

## [0.2.5] - 2026-10-06

### Changed
- **Admin chat key:** clean transparent key mark with padding on a white disc (FAB and header); no crop/blend of the full wordmark.

## [0.2.4] - 2026-10-06

### Changed
- **Admin chat:** FAB and header use the key mark only (`serraller_solidaria_logo_key.png`); Gmail-style enlarge/restore on the panel.

## [0.2.3] - 2026-10-06

### Added
- **Admin chat v1:** FAB in the admin shell (Serra colours/logo), `POST /api/v1/admin/chat` with Ollama / Cursor / tools-only providers, read+export tools, context pack in `docs/admin-chat/`.

## [0.2.2] - 2026-10-06

### Changed
- **Admin login background:** static glass-orange still (`/images/admin-login-bg.png`) instead of the animated brand gradient.

## [0.2.1] - 2026-09-20

### Changed
- **Version dump:** storefront/admin semver jumps from the `0.1.x` line to **`0.2.1`** (Revolut Pay checkout + webhook on stage).

### Added
- **Revolut Pay** (from `0.1.420`): Merchant API hosted checkout, HMAC webhook, return confirm, `revolut:register-webhook`.

## [0.1.422] - 2026-09-20

### Fixed
- **PayPalPaymentTest:** availability payload always includes `revolut` (false without keys); assert false instead of missing key (Stage CI #79/#80).

## [0.1.421] - 2026-09-20

### Fixed
- **`revolut:register-webhook --write-env`:** allow creating a new env file when the parent directory is writable; still print the signing secret if write fails.

## [0.1.420] - 2026-09-20

### Added
- **Revolut Pay checkout:** hosted redirect via Merchant API (`REVOLUT_MERCHANT_API_KEY` / sandbox), storefront method alongside Stripe and PayPal, webhook `POST /api/v1/payments/webhooks/revolut` (HMAC), return confirm `POST /api/v1/payments/revolut/checkout/confirm`, and idempotent `php artisan revolut:register-webhook`.

## [0.1.419] - 2026-09-07

### Fixed
- **Autoagents committer identity:** agent commits use Luipy56 / yoelberjaga@gmail.com (loop exports `GIT_AUTHOR_*` / `GIT_COMMITTER_*`; committer prompt forbids `autoagents-committer`).

## [0.1.418] - 2026-09-07

### Added
- **Artisan `products:import-scrape`:** Import competitor scrape JSONL (and optional local images) into the catalog with dry-run/limit options, duplicate code/URL skips, and category mapping from scrape labels.

## [0.1.417] - 2026-09-07

### Added
- **ProductPreviewModal:** clicking a product or pack card opens an intermediate preview modal again (image, price, low-stock warning, description, features/pack contents); “View more info” goes to the detail page; add-to-cart works from the modal.

### Changed
- **ProductCard:** card activation opens the preview modal instead of navigating straight to `/products/:id` or `/packs/:id` (home, product list, favorites, and other `ProductCard` grids).

## [0.1.416] - 2026-06-24

### Fixed
- **Order progress tracker:** Horizontal rail is vertically centered on step markers and clipped to the first/last node centers so it no longer overhangs the ends.

## [0.1.415] - 2026-06-24

### Fixed
- **Google OAuth registration:** New accounts created via Google sign-in now receive the same verification email as password registration; the account stays unverified until the user confirms via the app link (returning Google logins are unchanged).

## [0.1.414] - 2026-06-24

### Fixed
- **Prod deploy migrate failure:** `db:reconcile-key-color-schema` no longer patches `order_lines` before `key_colors` exists; stage/prod deploy runs reconcile again after `migrate` so long-lived databases get key-color columns once the parent table is created.

## [0.1.413] - 2026-06-24

### Changed
- **Order progress tracker:** Custom animated stepper replaces daisyUI steps — brand-gradient fill on mount, done/active/pending states, checkmarks on completed steps, horizontal layout on desktop and vertical timeline on mobile; respects `prefers-reduced-motion`.
- **Admin login:** Submit button uses `.btn-brand-gradient` to match storefront CTAs.

## [0.1.411] - 2026-06-24

### Changed
- **Storefront CTAs:** Cart checkout, checkout submit, and navbar search buttons use the brand gradient (`#F75211` → `#8B2400`) via shared `.btn-brand-gradient`.
- **Order tracker:** Completed steps show the brand gradient on circles and connectors instead of flat primary orange.
- **Home hero:** “See products” button uses the same brand gradient and hover as other primary CTAs.

### Fixed
- **Admin dashboard charts:** Legend labels use theme-aware `text-base-content`; chart colors read CSS variables from the admin `data-theme` drawer so dark mode text is readable.

## [0.1.405] - 2026-06-24

### Fixed
- **Profile change password:** Mismatch and other validation errors now show an alert and inline hints in the password card; the page scrolls to that section instead of jumping to the top with no feedback.

## [0.1.404] - 2026-06-24

### Fixed
- **Admin login gradient (#57):** Background uses theme `--color-primary` → `--color-secondary` (orange to dark red) instead of similar orange mid-tones; respects `prefers-reduced-motion`.

## [0.1.403] - 2026-06-24

### Fixed
- **Cart key color picker (#56):** Color menu opens on swatch click (fixed positioning near trigger), closes on selection or outside click; trigger shows swatch only without color name text.

## [0.1.402] - 2026-06-24

### Changed
- **Product detail key color (#55):** **Color de la llave** is its own collapsible block on `/products/:id`, separate from **Duplicado de llave disponible**; duplicate-key block adds an extra-keys quantity input and passes `extra_keys_qty` when adding to cart.

## [0.1.401] - 2026-06-24

### Fixed
- **Cart extra keys column (#54):** **Llaves extra** table column (desktop header and cells, mobile rows) is hidden when no cart line has `is_extra_keys_available`.

## [0.1.400] - 2026-06-24

### Changed
- **Cart key color (#53):** Cart key-color control shows a color swatch trigger (selected color or “none”) and opens a popover list with small swatches plus labels instead of a plain text `<select>`.

## [0.1.399] - 2026-06-23

### Fixed
- **Cart key color (#52):** Replaced radio swatches under product names with a dedicated **Color llave** column using a compact `<select>`; **Llaves iguales** column only appears when a pack with keys is in the cart. Admin order key-color column label shortened to match.

## [0.1.398] - 2026-06-23

### Fixed
- **Admin key colors list (#51):** `/admin/key-colors` table wrapped in opaque card (same pattern as clients/products) so zebra rows and color swatches render on solid background instead of the admin backdrop.

## [0.1.397] - 2026-06-23

### Fixed
- **CI/CD:** Stage deploy removes stale hash-prefixed Docker containers before `compose up` to avoid scheduler name conflicts; workflow delegates to `scripts/deploy-stage.sh`.

## [0.1.396] - 2026-06-23

### Changed
- **autoagents:** 001 reviewer watermarks stay local — loop and committer skip commit/push for watermark-only diffs; stage CI ignores watermark path.

## [0.1.395] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.394] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.393] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.392] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.391] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.390] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.389] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.388] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.387] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.386] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.385] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.384] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.383] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.382] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.381] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.380] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.379] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.378] - 2026-06-23

### Fixed
- **Product detail page (#50):** Added missing `useDocumentMeta` import in `ProductDetailPage.jsx` so `/products/{id}` renders instead of a client-side `ReferenceError`.

### Added
- **`StorefrontHookImportsTest`:** Static check that storefront pages import custom hooks (`useDocumentMeta`, etc.) when they call them, preventing repeat regressions.

## [0.1.377] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.376] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.375] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.374] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.373] - 2026-06-23

### Fixed
- **Staging deploy migrate failure (#49):** New `php artisan db:reconcile-key-color-schema` records the `key_colors` migration when the table already exists and adds missing `key_color_translations` / `order_lines.key_color_*` columns on long-lived databases; stage/prod deploy runs it before `migrate`.

## [0.1.372] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.371] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.370] - 2026-06-23

### Fixed
- **Staging deploy migrate failure (#48):** `DatabaseSeeder` no longer resets `migrations_id_seq` after `migrate:fresh --seed`; new `php artisan db:sync-postgres-sequences` aligns PostgreSQL serial sequences before `migrate` on stage/prod deploy.

## [0.1.369] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.368] - 2026-06-23

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.367] - 2026-06-23

### Added
- **Key color for products/packs with keys (#47):** Global `key_colors` catalog with ca/es/en translations; optional shopper choice (including “None”) on product/pack detail and cart; snapshots on order lines at checkout; admin CRUD at `/admin/key-colors`; seeded demo colors and first pack with `contains_keys`.

## [0.1.366] - 2026-06-23

### Added
- **Storefront demo modal (#46):** First-visit modal on the public storefront (not `/admin`) when `isDEMO=true`, warning the site is in development; modal code loads only when the flag is enabled; dismissal persisted in `localStorage` (`serra-demo-phase-seen`).

## [0.1.365] - 2026-06-23

### Changed
- **Admin login (#45):** "Auto login" button on `/admin/login` only when `ADMINAUTOLOGIN=true`; login background uses brand gradient (#F75211 → #8B2400).

## [0.1.364] - 2026-06-23

### Changed
- **Admin Help (#44):** Removed Action select from `/admin/help`; all submissions use the human-validation workflow. API ignores client `label` and always stores `waiting for human validation`.

## [0.1.363] - 2026-06-22

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.362] - 2026-06-22

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.361] - 2026-06-22

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.360] - 2026-06-22

### Changed
- **Storefront navbar:** Ofertas link uses the brand gradient (`#F75211` → `#8B2400`) on desktop and mobile drawer so offers stand out from other nav items (#43).

### Fixed
- **autoagents:** `gh-bootstrap-agent-labels.sh` uses `-q` instead of `--jq` for `gh label list`.

## [0.1.359] - 2026-06-22

### Changed
- **Footer:** Updated storefront contact address to Ignasi Barraquer I Barraquer 15, 08310 Argentona (i18n keys `footer.address_line1` / `footer.address_line2`).

## [0.1.358] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.357] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.356] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.355] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.354] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.353] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.352] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — local pass (no cursor-agent); **G001_UNTRACKED_ISSUES=0**; **NEW=0**.

## [0.1.351] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — **#39** closed (archived); **#38** and **#37** skipped (`waiting for human validation`); active queue empty; **NEW=0**.

## [0.1.350] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — **#39** deduped (existing FEAT task, `agent:planned`); **#38** and **#37** skipped (`waiting for human validation`); **NEW=0**.
- **autoagents:** Archived CLOSED task for **#39** (admin Help push-to-prod intake; operational request, no product code changes).

## [0.1.349] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer watermark — **#36** deduped (existing FEAT task, `agent:planned`); **#37** skipped (`waiting for human validation`); **NEW=0**.
- **autoagents:** Archived CLOSED task for **#36** (admin Help to-staging tester smoke; pipeline PASS, no product code changes).

## [0.1.348] - 2026-06-06

### Changed
- **Admin Help:** Label select (`Send to Stage` / `Request validation`) on the intake form; submitted JSON includes the correct `label` key. Success toast and inline stage message replaced by a modal with label-specific copy and a Stage link.

## [0.1.347] - 2026-06-06

### Changed
- **autoagents:** 001 GitHub reviewer pass watermark — open **#35** deduped (`waiting for human validation`); log queue unchanged; **NEW=0**.

## [0.1.346] - 2026-06-06

### Added
- **Admin Help:** Optional `label` on `POST /api/v1/admin/help-requests` — `to-staging` (autoagents queue) or `waiting for human validation` (human triage first); invalid or missing values fall back to human validation.
- **GitHub:** Bootstrap label **`to-staging`** via `gh-bootstrap-agent-labels.sh`.
- **Tests:** Label selection and fallback coverage in `AdminHelpRequestTest`.

### Changed
- **Admin Help processor:** Creates GitHub issues with the label from queue JSON; config uses `allowed_labels` map instead of a single `validation_label`.
- **Docs:** `admin-help-queue-plan.md`, `agent-loop.md`, and `autoissue/admin-help-agent.md` document the two-label intake flow.

## [0.1.345] - 2026-06-06

### Added
- **Docs:** Cursor rule for Redmine `.red` (Textile) exports — English-only prose, Textile code blocks (no Markdown fences).

## [0.1.344] - 2026-06-06

### Changed
- **Admin Help:** Updated intro copy (prompt triage messaging), primary toast on successful submit, and stage preview link after submission (ca/es/en).

## [0.1.343] - 2026-06-04

### Changed
- **Admin dark theme:** Dedicated compressed background image (`home-bg-dark.webp`) instead of reusing `home-bg.jpg`.

## [0.1.342] - 2026-06-04

### Added
- **Admin:** Light/dark theme toggle in the admin header (next to the language switcher), with `serralleria-dark` daisyUI theme and preference persisted in `localStorage`.

## [0.1.341] - 2026-06-04

### Changed
- **Docs:** DEPLOY.md documents cursor-agent bind-mount and `~/.config/cursor` auth for admin-help queue workers on staging.

## [0.1.340] - 2026-06-04

### Fixed
- **Admin Help:** Configurable `ADMIN_HELP_CURSOR_AGENT_PATH` for Docker queue workers using bind-mounted `/opt/cursor-agent`.

## [0.1.339] - 2026-06-04

### Changed
- **Admin Help autoissue:** Align Comment → Issue flow with km0 pattern — `autoissue/admin-help-agent.md` draft prompt, `cursor-agent --yolo`, instant `ProcessAdminHelpIssueJob` on submit, daily scheduler fallback, human-validation gate in autoagents 001 / issue_checker.
- **Docker:** Install `gh` CLI in PHP image for admin-help issue creation; document `cursor-agent` + `GH_TOKEN` for queue workers.

### Added
- **Docs:** `docs/admin-help-queue-plan.md`; admin Help env vars in `.env.example`.
- **Tests:** `AdminHelpDraftParserTest`; queue dispatch assertion in `AdminHelpRequestTest`.

## [0.1.338] - 2026-06-04

### Changed
- **CI/CD:** `STAGE_DEPLOY_ENABLED` set to `true` so pushes to `autoagents` run the staging Docker deploy after tests pass.

## [0.1.337] - 2026-06-04

### Added
- **Admin Help:** New `/admin/help` page for authenticated admins to submit internal requests; stores pending JSON under `storage/app/admin-help/` and processes them via `admin-help:process` (cursor-agent + `gh`) into GitHub issues labeled `waiting for human validation`.
- **API:** `POST /api/v1/admin/help-requests` (admin auth, throttled).
- **i18n:** Help page strings in ca, es, en.

## [0.1.336] - 2026-06-04

### Added
- **autoagents:** LAN task dashboard (`autoagents-dashboard.py` / `.sh`, `--dashboard` on loop); shared `lib/env.py` and `lib/gh_issue_actions.py`; `sync_github_from_tasks.py` for GitHub planned/closed sync.

## [0.1.335] - 2026-06-02

### Fixed
- **Tests:** `CsrfRecoveryTest` forces CSRF enforcement under PHPUnit (`APP_ENV=testing` normally skips it); reset HTTP cookie jar between tests in `TestCase` to avoid XSRF leakage.

### Changed
- **CI:** GitHub Actions workflow also runs on push to **`master`** (same `composer test` gate as prod).
- **AGENTS.md:** prefer **`composer test`** over Docker-only `php artisan test` for parity with CI.

## [0.1.334] - 2026-06-02

### Fixed
- **HTTP 419 / CSRF (SPA):** axios interceptor refreshes `/csrf-cookie` and retries once; auth pages auto-reload once; `/session-expired` auto-reloads after 2 s; tab-focus keep-alive; Google Sign-In refreshes token before submit.

### Added
- **Routes:** `GET /csrf-cookie` (fresh token + XSRF cookie), `GET /api/v1/csrf-ping` (session ping).
- **Observability:** structured log on CSRF token mismatch (path, method, IP, user-agent — no token values).
- **Docs:** `docs/TROUBLESHOOTING_419.md` (production session/cookie checklist).
- **Tests:** `CsrfRecoveryTest` (419 on Google redirect, csrf-cookie, logging).

## [0.1.333] - 2026-06-02

### Added
- **SEO / link previews:** server-side Open Graph and Twitter Card meta on home, catalog, product, pack, and category SPA routes (`SpaShellController`, `ShareMetaService`); ca/es/en fallback strings in `lang/*/seo.php`.
- **Google Merchant Center:** public feed at `GET /feeds/google-merchant.xml` (active products, discounted price, stock availability, 6 h cache + invalidation on product save).
- **Client meta:** `useDocumentMeta` hook updates `document.title` and description on key storefront pages.
- **Docs:** `docs/google-merchant-center.md` (one-time GMC setup, no manual CSV exports).
- **Tests:** `ShareMetaSeoTest`, `GoogleMerchantFeedTest`.

## [0.1.332] - 2026-06-02

### Changed
- **Migrations:** removed additive `2026_06_02_120000_add_google_oauth_columns_to_clients_table` — Google OAuth columns stay in **`0001_01_01_000000_create_users_table.php`** per project standards (no `_add_` migrations in pre-release dev).

## [0.1.331] - 2026-06-02

### Fixed
- **Google OAuth errors:** map missing `google_sub` / SQL schema failures to `schema_outdated`, Socialite state mismatch to `session_expired` (with i18n toasts instead of generic `provider_error`).

### Added
- **CI:** workflow **`.github/workflows/ci.yml`** on `autoagents` push/PR — migrate, build, and test before prod merge.
- **Tests:** `GoogleOAuthSchemaTest` (asserts `google_sub` in initial migration), `GoogleOAuthErrorMapperTest`.

### Changed
- **Prod / integration CI:** run `php artisan migrate --force` before PHPUnit so the full migration set is applied in the pipeline.
- **Google OAuth schema:** `clients.google_sub` + nullable `password` remain in **`0001_01_01_000000_create_users_table.php`** only (no `_add_` migration; existing prod DBs need one-time manual ALTER — see `docs/CONFIGURACION_GOOGLE_OAUTH.md`).

## [0.1.330] - 2026-06-02

### Fixed
- **Google Sign-In:** replace GIS `renderButton` (FedCM popup) with full-page Socialite redirect — fixes blank Google popup, COOP console errors, and immediate `provider_error` on login/register.

## [0.1.329] - 2026-06-02

### Fixed
- **Google Sign-In button:** call GIS `initialize()` before `renderButton()` so the official button renders (fixes console `Failed to render button before calling initialize()`).

### Changed
- **Google OAuth UX:** button moved to the top of `/login` and `/register` (person accounts); implicit privacy notice replaces mandatory checkbox before Google sign-in.
- **Google redirect:** privacy consent is recorded implicitly when the user starts Google OAuth (email/password register still requires the checkbox).

## [0.1.328] - 2026-06-02

### Added
- **Google OIDC (storefront):** optional Sign in with Google on `/login` and `/register` (Laravel Socialite, session auth, account linking by verified email).
- **API:** `GET /api/v1/auth/google-config`; web routes `POST /auth/google/redirect`, `GET /auth/google/callback`.
- **Docs:** `docs/CONFIGURACION_GOOGLE_OAUTH.md`; `.env.example` entries for `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET`.

### Changed
- **`clients`:** nullable `password`, unique nullable `google_sub` (OIDC subject).
- **Profile nudge:** soft completion modal after first Google sign-in when phone or postal code is missing.

## [0.1.327] - 2026-06-02

### Changed
- **Agent pipeline:** migrated from **`agents/`** to **`autoagents/`** (orchestrator **`autoagents-loop.sh`**, Python **`issue_checker_agent.py`** / **`gh_issue_sync.py`**, preflight digest, step 012 handoff).
- **Git:** integration branch is **`autoagents`** (replaces **`agentdevelop`**); sync via **`scripts/git-sync-autoagents-branch.sh`**.
- **Tasks:** new filenames **`FEAT-<N>-…`** / **`CLOSED-<N>-…`**; historical **`done/`** archive unchanged; PayPal cooldown task moved to **`discarded/`**.

### Added
- **Cursor rules:** **`autoagents-workflow.mdc`**, **`autoagents-create-task-from-chat.mdc`**.
- **`scripts/setup-autoagents-gh.sh`**; GitHub label **`agent:untested`**.

### Removed
- **`agents/`** folder and **`laravel-ecommerce-agent-loop.sh`**.

## [0.1.326] - 2026-05-18

### Changed
- **Pack detail page:** full redesign aligned with product detail (gallery, gradient add-to-cart, `PackDetailPage.scss`).
- **Storefront layout:** product-detail white column and side-band background also apply to `/packs/:id`.

## [0.1.325] - 2026-05-18

### Fixed
- **PackDetailPage:** restore `useEffect` import removed by mistake in previous refactor.

## [0.1.324] - 2026-05-18

### Fixed
- **PackDetailPage:** wrap content in `.product-detail-page` shell (same as ProductDetailPage) so the white centered column with gray side bands appears correctly. Removed manual `useEffect` background hack.

## [0.1.323] - 2026-05-18

### Changed
- **PackDetailPage redesign:** same layout as ProductDetailPage — white `main` background via `useEffect`, thumbnails as vertical strip to the left of the main image (fully rounded corners), removed floating card wrapper and prev/next arrows, gradient "Add to cart" button with text, reviews section with 80px top spacing. New `PackDetailPage.scss` added.

## [0.1.322] - 2026-05-18

### Changed
- **Pack detail:** same full-height white-column layout as product detail — `PackDetailShell` wraps content, decorative background visible only in side margins, card chrome removed.
- **Pack detail thumbnails:** GIFs show a still frame and animate only on hover, using `CatalogCardImage` with `content_type` from API.

## [0.1.321] - 2026-05-17

### Changed
- **Demo seeders:** client 2 login and related contacts/solutions use `holaquetal@gmail.com` (password matches) so `ClientContactSeeder` and tests stay aligned.

## [0.1.320] - 2026-05-17

### Changed
- **Product detail thumbnails:** GIFs show a still first frame by default and animate only on thumbnail hover (same behaviour as catalog cards).

## [0.1.319] - 2026-05-17

### Changed
- **Product detail reviews:** remove duplicate faint top border above the reviews block (keep `ReviewsSection` separator only).

## [0.1.318] - 2026-05-17

### Changed
- **Product detail:** white content column stretches from navbar to footer (`product-detail-page`); decorative background remains visible only in the side margins.

## [0.1.317] - 2026-05-17

### Fixed
- **Product detail:** restore missing `</div>` for `product-detail__card` (Vite “Unterminated JSX” build error).

## [0.1.316] - 2026-05-17

### Changed
- **Product detail:** entire content column (product + reviews) uses a white background; decorative storefront background shows only in the side margins.

## [0.1.315] - 2026-05-17

### Changed
- **Product detail:** white panel with margin around product info (back link + gallery + specs); page background image visible outside the panel; reviews sit below on transparent background.

## [0.1.314] - 2026-05-17

### Changed
- **Catalog empty state:** «no results» panel uses white (`base-100`) background with a light border so it reads clearly over the decorative page background.

## [0.1.312] - 2026-05-17

### Changed
- **Navbar search:** submit button shows a search icon instead of localized text (Cercar/Buscar/Search); label remains available via `aria-label`.

## [0.1.311] - 2026-05-17

### Fixed
- **Email verification:** expired or invalid signed links no longer return a JSON 403; the API redirects to **`/verify-email?reason=expired`** (or **`invalid`**) with a clear warning and the existing resend button. Guests are sent through login with **`next`** preserving the reason.

## [0.1.308] - 2026-05-17

### Changed
- **CartPreviewBar:** gradient lines doubled in thickness from 3px to 6px.



### Changed
- **CartPreviewBar:** gradient top/bottom lines (full-width, full-bleed) instead of block border; images enlarged to 200×200 px (+150%); "+" separators use gradient text; cart button uses solid brand color.

## [0.1.306] - 2026-05-17

### Added
- **CartPreviewBar:** new dynamic block on product and pack detail pages (between product info and reviews) showing the current cart contents as a horizontal row of item thumbnails separated by "+" signs, with a cart navigation button at the right end. Hidden when the cart is empty.

## [0.1.305] - 2026-05-17

### Changed
- **ProductDetailPage:** fixed reviews spacing at 80px.

## [0.1.304] - 2026-05-17

### Fixed
- **LoginPage:** toast de verificació d'email ara apareix una sola vegada (eliminació del paràmetre `?verified=1` de la URL just après de mostrar-lo, evitant el doble disparo de React StrictMode).

## [0.1.303] - 2026-05-17

### Changed
- **LoginPage:** email-verified confirmation is now shown as a toast notification instead of an inline alert.

## [0.1.302] - 2026-05-17

### Changed
- **ProductDetailPage:** further increased spacing between product and reviews (80–140px).

## [0.1.301] - 2026-05-17

### Fixed
- **Product cards:** strikethrough list price is hidden when the product has an active discount; only the sale price is shown.

## [0.1.300] - 2026-05-17

### Changed
- **ProductDetailPage:** increased spacing between product block and reviews section (fluid 40–72px).

## [0.1.299] - 2026-05-17

### Changed
- **ProductDetailPage add-to-cart button:** reduced to ~70% size (smaller padding and font-size), font-weight kept bold.

## [0.1.298] - 2026-05-17

### Fixed
- **ProductDetailPage:** white background now applied to the `<main>` element via `useEffect` (restores original background on unmount). Thumbnails moved to a vertical strip on the left of the main image (both inside `.product-detail__media` flex-row).

## [0.1.297] - 2026-05-17

### Changed
- **ProductDetailPage:** white page background; thumbnails separated from main image (appear as a horizontal strip above it, image has full rounded corners on all sides); removed prev/next arrows inside the image; reduced edge padding; thumbnails and image larger.

## [0.1.296] - 2026-05-17

### Changed
- **ProductDetailPage layout:** thumbnails and main image are now grouped in a single white `.product-detail__media` card (thumbs vertical on desktop, horizontal on mobile). Info panel sits directly on the page background with no wrapping box. Price, discount badge and divider line cleaned up.

## [0.1.295] - 2026-05-17

### Fixed
- **ProductDetailPage:** removed floating card background/border from the grid wrapper — content is now integrated directly into the page without a card container.

## [0.1.294] - 2026-05-17

### Changed
- **ProductDetailPage redesign:** 3-column CSS Grid layout on desktop (vertical thumbnail strip on the left, large main image in the center, info panel on the right). Removed the floating `card card-border` wrapper. Thumbnails moved from a horizontal row below the image to a vertical strip. "Add to Cart" button is now full-width with the brand gradient (`#f75211` → `#8b2400`), larger size, text label and cart icon. New dedicated `ProductDetailPage.scss` added.

## [0.1.293] - 2026-05-17

### Changed
- **ProductListPage infinite scroll:** `per_page` set to 16 (multiple of 4) so each page loads exactly 4 full rows.

## [0.1.292] - 2026-05-17

### Changed
- **ProductListPage grid:** explicit column breakpoints — 2 cols mobile, 3 at 640 px, 2 at 768 px (sidebar narrows content), 3 at 1024 px, 4 at 1280 px. Gap reduced to `fluid(14,22)`.

## [0.1.291] - 2026-05-17

### Fixed
- **Storefront background:** reverted veil/`::before` experiments; restored inline `home-bg.jpg` (as before) with a light 10% white wash so the photo stays ~90% visible.

## [0.1.290] - 2026-05-17

### Fixed
- **Storefront background:** restored visible `home-bg.jpg` using a 90% `base-200` veil (~10% image strength) on `.storefront-bg` instead of a broken `::before` layer hidden under opaque fills and z-index stacking.
- **Navbar spacer:** height aligned to the fixed header (`h-[8rem]` / `lg:h-[4.5rem]`) to remove the empty strip above main content.

## [0.1.289] - 2026-05-17

### Changed
- **Storefront background (`home-bg.jpg`):** decorative image renders at 10% opacity via `.storefront-bg::before` so text and cards stay fully opaque; URL moved from inline styles to `app.css`.

## [0.1.288] - 2026-05-17

### Changed
- **Storefront navbar (desktop):** search bar capped at 50% of the logo+search row width on large screens (`lg:max-w-[50%]`).

## [0.1.287] - 2026-05-17

### Removed
- **ProductPreviewModal:** clicking a product or pack card goes straight to `/products/:id` or `/packs/:id`; intermediate preview modal removed.

## [0.1.286] - 2026-05-17

### Changed
- **ProductCard cart button:** gradient direction changed to left→right (orange → dark red), matching the slider-btn style.

## [0.1.285] - 2026-05-17

### Changed
- **Home slider-btn:** gradient direction changed to left→right (orange #f75211 → dark red #8b2400) on border, hover fill, and chevron SVG stroke.

## [0.1.284] - 2026-05-17

### Changed
- **Home featured:** reduced gap between category groups from `fluid(28,40)` to `fluid(22,32)`.

## [0.1.283] - 2026-05-17

### Changed
- **Storefront navbar (desktop):** search bar grows with available space between logo and nav links (removed fixed `max-w-xs` / `max-w-sm` cap).

## [0.1.282] - 2026-05-17

### Changed
- **Home featured grid:** increased card gap from `fluid(16,28)` to `fluid(20,36)`.

## [0.1.281] - 2026-05-17

### Changed
- **Home slider-btn:** added `margin-left: 10px` to push the ">" button a bit further right from the card grid.

## [0.1.280] - 2026-05-17

### Changed
- **Home featured grid:** ">" button moved outside the card grid — it is now a flex sibling via `trending__category-row`, no longer occupying a card column. Grid is cards-only (`repeat(3/4/5, 1fr)` per breakpoint).
- **Home featured grid:** max 5 products shown per category (`.slice(0, 5)` in `CategoryGrid`).

## [0.1.279] - 2026-05-17

### Changed
- **ProductCard:** reduced `__info` vertical padding (`fluid(6,8)`) so the image occupies a larger proportion of the square card.

## [0.1.278] - 2026-05-17

### Changed
- **ProductCard:** card is now perfectly square (`aspect-ratio: 1/1` on the card itself). Image section uses `flex: 1` to fill remaining height after the info block; `object-position: center` centres the photo. Info section uses `flex-shrink: 0` so its height stays fixed.

## [0.1.277] - 2026-05-17

### Changed
- **ProductCard layout:** price is now on the same line as the product name (`__name-row` flex row). Footer reduced to features + cart button only; `__left` wrapper removed.
- **Home featured grid:** reduced column count for wider cards — 2+btn at 768 px, 3+btn at 1024 px, 4+btn at 1280 px.

## [0.1.276] - 2026-05-17

### Fixed
- **Home featured grid:** corrected CSS Grid layout bug — `grid-column: -1` on the slider-btn was resolving to an implicit column past the explicit grid, causing one card to land in the `auto` track and render very wide. Replaced `repeat(N, 1fr) auto` with all-`1fr` grids (`repeat(4,1fr)` / `repeat(5,1fr)` / `repeat(6,1fr)`) and pinned the button with an explicit column number (`grid-column: 4 / 5 / 6` per breakpoint).

## [0.1.275] - 2026-05-17

### Changed
- **Home slider-btn:** inverted gradient direction — dark red (#8b2400) now at top, orange (#f75211) at bottom, on both border and chevron stroke. Chevron uses SVG `linearGradient` driven by `--chev-from`/`--chev-to` CSS variables so hover (white fill) works without JS.

## [0.1.274] - 2026-05-17

### Changed
- **ProductCard image:** aspect-ratio changed from `4/3` to `1/1` (square), giving cards more visual presence and height.
- **ProductCard typography:** product name reduced to `fluid(12,14)`, features to `fluid(10,11)`, price to `fluid(13,15)`.
- **ProductCard footer layout:** price moved to the left column (below features, aligned with the product name); cart button is now the sole element on the right.

## [0.1.273] - 2026-05-17

### Changed
- **Home featured grid:** desktop now uses CSS Grid (no horizontal scroll) — cards wrap into rows. Breakpoints: 3 cols at 768 px, 4 at 1024 px, 5 at 1280 px.
- **Home ">" button:** moved inside the product grid as a grid item; positioned at `grid-column: -1 / grid-row: 1` so it always appears at the right end of the first row. One button per category, links to `/categories/{id}/products`. Mobile retains horizontal drag-scroll with the button at the end.
- **Home section header:** removed the global ">" button from the "Destacats" title row.

## [0.1.272] - 2026-05-17

### Changed
- **Home slider-btn:** gradient border bottom-to-top (#8b2400 → #f75211) via CSS mask; hover fills the circle with the same gradient and turns the icon white.

## [0.1.271] - 2026-05-17

### Changed
- **Storefront nav:** custom-solution link label is «Soluciones personalizadas» / «Solucions personalitzades» / «Custom solutions» (`shop.nav.custom_solution`).

## [0.1.269] - 2026-05-17

### Changed
- **Product cards:** features + cart now share the bottom row (features left, price+cart stacked right); gap between cards increased to fluid(16,28); cards fixed at 210px desktop (~5 visible at 1440px) with horizontal scroll always active; cart button reduced to 30-36px.

## [0.1.270] - 2026-05-17

### Changed
- **Storefront nav:** desktop navbar and mobile drawer order is Soluciones → Productos → Packs → Ofertas → FAQ; shorter nav label `shop.nav.custom_solution` for the custom-solution link.

## [0.1.268] - 2026-05-17

### Added
- **Ofertes (Offers):** new «Ofertes/Ofertas/Offers» section linked from the top navbar (desktop) and the burger-menu drawer (mobile). Navigating to it opens the existing `/products` catalog pre-filtered to items with a discount (`offers_only=1`), showing only products and packs that have a `discount_percent > 0`. The filter is applied silently via a hidden checkbox; no visible UI change to the sidebar.
- **Pack discounts:** `packs` table now has a `discount_percent` column (same semantics as products: 0–100, optional). `Pack::effectivePrice()` applies the discount to the list price. `PackResource` now exposes `price` (effective), `list_price`, and `discount_percent`. Admin pack form includes a discount field. `AdminPackResource` and `AdminPackController` validation updated accordingly.
- **Pack card and detail:** `PackCard` displays a `−X%` badge and a struck-through list price when the pack has a discount. `PackDetailPage` shows the discount badge in the header and the original price struck through next to the discounted price.
- **`IconTag`:** new tag icon added to the shared icon library, used for the Ofertes nav item in the mobile drawer.
- **API:** `GET /api/v1/products` now accepts `offers_only=1` query param, filtering both products and packs to those with `discount_percent > 0`.
- **Tests:** `ProductCatalogOffersOnlyTest` verifies the offers-only filter returns only discounted items (products and packs) and exposes correct `discount_percent`, `list_price`, and effective `price` fields.

## [0.1.267] - 2026-05-17

### Changed
- **Product cards:** increased info area padding (12-16px v, 14-18px h) to match Figma; name and price font bumped to 14-17px; features now show 2 separate truncated lines; slider-btn reduced to 36-44px.

## [0.1.266] - 2026-05-17

### Removed
- **Home:** categories chip section below the hero (category links remain in the navbar and in featured product rows).

## [0.1.265] - 2026-05-17

### Changed
- **Home hero:** wider content column so the title and tagline wrap less on desktop.

## [0.1.264] - 2026-05-17

### Changed
- **Home hero:** text block uses the same `page-container` horizontal inset as section titles (e.g. Destacats), instead of extra left padding.

## [0.1.263] - 2026-05-17

### Changed
- **Home hero:** title, tagline, and CTA align to the left of the banner instead of sitting centered over the lock image.

## [0.1.262] - 2026-05-17

### Fixed
- **Catalan locale flag:** serves `es-ct.svg` (Senyera) instead of misnamed `ca.svg` (Canada in ISO flag sets).

## [0.1.260] - 2026-05-17

### Changed
- **Product cards:** cart button uses the brand orange-to-dark-red gradient instead of flat primary.
- **Home featured:** category titles in primary orange; per-category chevron links to `/categories/{id}/products` (centered beside each scroll row); chevron uses theme primary colors; horizontal card scroll unchanged on mobile.

## [0.1.259] - 2026-05-17

### Fixed
- **Locale flags:** Catalan locale uses the Senyera (`es-ct`) instead of the Canada flag from ISO `ca.svg`; flag thumbnails use rounded corners and a light border to match the navbar design.

## [0.1.258] - 2026-05-17

### Fixed
- **Home hero image:** background photo is absolutely positioned with `object-fit: cover` and `object-position: center` so overflow crops equally from the top and bottom instead of anchoring to the top.

## [0.1.257] - 2026-05-17

### Changed
- **Catalog cards (products and packs):** same GIF-on-hover behaviour on `ProductCard` and `PackCard`; API exposes `content_type` on catalog images so GIF detection works by MIME as well as `.gif` URL.

## [0.1.256] - 2026-05-17

### Changed
- **Product cards:** animated GIF thumbnails stay on the first frame until the card is hovered; product and pack detail pages (`/products/:id`, `/packs/:id`) keep GIFs playing as before. Respects `prefers-reduced-motion` (no hover animation).

## [0.1.255] - 2026-05-17

### Changed
- **Storefront navbar:** brand logo image replaces text label; catalog search sits after the logo on desktop; nav links align right with a pipe separator before locale, cart, and account icons.
- **Language selector:** Catalan, Spanish, and English use flag icons (CA / ES / GB) in the navbar dropdown and mobile drawer.
- **Home hero:** shorter banner height and narrower left-aligned text block to match the updated design.

## [0.1.254] - 2026-05-16

### Changed
- **FeatureSeeder:** colors now have proper CA/EN translations ("Daurat"/"Gold", "Plata"/"Silver"); key types fully translated ("Punts copiables"/"Copyable pins", "Element mòbil"/"Moving element", "Codificació magnètica"/"Magnetic coding", "Punts no copiables"/"Non-copyable pins"); measures unchanged (numeric, locale-neutral).
- **ProductSeeder:** all 30 products now have distinct CA/EN names and descriptions instead of copying the Spanish text. Cylinder products translated (Cilindre/Cylinder, llautó/brass, doble embragament/double clutch); shield products (Escut/Shield, daurat/gold); second deadbolts (segon pestell/second deadbolt). Securemme description fully translated into CA and EN.
- **PackSeeder:** all three packs now have proper CA/EN names and descriptions instead of repeating the Spanish text across all locales.

## [0.1.252] - 2026-05-16

### Fixed
- Feature values were blank in the admin list because `Feature::translatedValue()` had no legacy fallback to the old `value` column; added the same pattern used by Product and Pack models.
- Rebuilt JS bundle so the new per-locale translation inputs in feature-type, feature-value and category forms are served to the browser.

## [0.1.251] - 2026-05-16

### Added
- Admin feature-name (type) forms now include per-locale name inputs (CA / ES / EN) and a required `code` (internal slug) field — both on create and edit pages.
- Admin category forms now include per-locale name inputs (CA / ES / EN) on create and edit pages.
- Admin feature (value) form now includes per-locale value inputs (CA / ES / EN) on both create and edit pages.
- Reusable `TranslationFields` component (`resources/js/components/admin/TranslationFields.jsx`) for rendering locale-aware text fields.
- New i18n keys: `admin.feature_types.code`, `admin.feature_types.code_hint`, `admin.feature_types.name_translations`, `admin.features.value_translations`, `admin.categories.name_translations`, `admin.translations.section` in all three locales (ca / es / en).

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.250] - 2026-05-16

### Fixed
- **Models:** `FeatureName`, `Pack`, `Product`, and `ProductCategory` `translatedName()` / `translatedField()` now fall back to the legacy direct column (e.g. `feature_names.name`, `packs.name`, `products.name`) when no translation rows exist, so feature-type labels and entity names display correctly on legacy databases that have not yet had `catalog:backfill-legacy-translations` applied.

## [0.1.249] - 2026-05-16

### Fixed
- **API:** `GET /api/v1/features` no longer returns 500 when `feature_names.code` column is absent on legacy databases — removed column-constrained eager load (`featureName:id,code`) that caused `undefined column` errors; simplified to `featureName.translations` load.
- **API:** `GET /api/v1/admin/stats/low-stock`, `GET /api/v1/reports/summary`, and `GET /api/v1/admin/orders/:id` no longer return 500 on freshly migrated PostgreSQL databases — replaced direct `products.name` / `packs.name` column selects (column removed from schema in favour of translations) with `->with('translations')` eager loads and accessor-based name resolution.

## [0.1.248] - 2026-05-15

### Added
- **Config:** `config/catalog_feature_name_labels.php` supplies default labels per locale for known `feature_names.code` values; `catalog:backfill-legacy-translations` uses it when translation rows are empty.
- **API:** `feature_name_code` on public product features, admin product features, storefront `GET /api/v1/features`, and admin feature payloads.

### Changed
- **CLI:** `catalog:backfill-legacy-translations` can add a nullable `feature_names.code` on legacy databases, backfill from a legacy `name` column when present, then fill missing `feature_name_translations` from the config map.
- **Storefront layout:** `html`/`body` use `overflow-x: clip` instead of `hidden`; storefront drawer no longer uses `overflow-x-clip` so the catalog filter sidebar can stick to the viewport while scrolling.

### Fixed
- **API:** `FeatureController` eager-loads `featureName` with `code` and `translations` (not the removed `name` column) and orders filter values with `orderByTranslatedValue`.
- **React:** Product detail, cards, preview modal, product list filter groups, and admin product/feature views avoid orphan `": value"` lines when the feature dimension label is missing; optional `shop.feature_label.*` i18n fallback by code.

## [0.1.247] - 2026-05-15

### Added
- **CLI:** `php artisan catalog:backfill-legacy-translations` copies legacy `name` / `description` / `value` columns (when they still exist on parent tables) into `*_translations` for `ca`, `es`, and `en`, then runs `products:rebuild-search-text`. Use `--dry-run` to count rows only. Skips `feature_names` when the `code` column is missing (schema must be aligned first).

### Fixed
- **Deploy:** After `php artisan migrate` adds translation tables to an older PostgreSQL database, run the backfill command so storefront APIs (`/api/v1/categories`, `/api/v1/products/featured`, etc.) resolve names from translations instead of returning null.

## [0.1.246] - 2026-05-15

### Added
- **Admin products:** optional Spanish and English name and description fields (Zod + API `translations`); Catalan remains the primary required fields for the catalog.

### Changed
- **Schema diagram:** `trash/diagramZero.dbml` updated for `*_translations` tables and removal of monolingual translatable columns from parent catalog tables.

### Fixed
- **ProductTranslation / Scout:** do not call `Product::searchable()` when Scout syncing is disabled for `Product` (for example inside `Product::withoutSyncingToSearch`), so tests can mock the Elasticsearch catalog adapter without a live cluster.
- **Tests:** `PurchasedProductsTest`, `OrderPayConfigurationExceptionTest`, `CheckoutPaymentConfigTest`, and `CustomerTransactionalEmailTest` use `TestCase` catalog helpers for the translation schema.

## [0.1.245] - 2026-05-15

### Fixed
- **Changelog:** removed duplicate `## [0.1.241]` block; merged navbar and mobile storefront notes under a single `[0.1.241]` heading.

## [0.1.244] - 2026-05-15

### Changed
- **Catalog sidebar categories:** removed the "Todos" button; category tags now toggle — clicking an already-active category deselects it and resets to the full product list.

## [0.1.243] - 2026-05-15

### Fixed
- **Catalog sidebar sticky:** replaced `overflow-x: hidden` with `overflow-x: clip` on the drawer root in `Layout.jsx`. The `hidden` value coerces `overflow-y` to `auto`, creating a new scroll container that broke `position: sticky` on the filter sidebar. `clip` clips content identically but does not create a scroll container, so the sidebar now correctly follows the user again while accounting for the hide/show navbar offset.

## [0.1.242] - 2026-05-15

### Fixed
- **Home page product cards:** removed `flex-grow` from scroll-row desktop layout so all cards render at a consistent width regardless of how many items are in a row.

## [0.1.241] - 2026-05-15

### Fixed
- **Navbar:** Restore Products and Packs buttons at `sm:inline-flex` (640 px+); commit `6af9d33` had accidentally moved them to `md:inline-flex` (768 px+), hiding them on tablet-sized and narrow laptop screens.
- **Mobile responsiveness:** Added `overflow-x: hidden` to `html, body` in `app.css` and to the daisyUI `drawer` root wrapper in `Layout.jsx` — eliminates lateral (horizontal) scroll on all pages including `/profile`.
- **Navbar mobile:** User dropdown button now shows icon-only on xs screens (`< sm`); username text visible from `sm` breakpoint up — prevents navbar cramping on narrow viewports.
- **Navbar brand link:** Removed `calc(100vw-8.5rem)` (which could produce a 1 px overflow from scrollbar-width difference) in favour of a simple `max-w-[9rem] sm:max-w-[14rem]` with `shrink`.

## [0.1.240] - 2026-05-15

### Fixed
- **npm ci / CI:** regenerated `package-lock.json` with `npm install` so it matches `package.json` (adds `sass-embedded@1.99.0` and required optional platform packages and transitive deps). `npm ci` was failing in GitHub Actions with “Missing: sass-embedded@1.99.0 from lock file”.

## [0.1.239] - 2026-05-15

### Added
- **ProductPreviewModal:** new `ProductPreviewModal.jsx` component opened from **ProductCard** (bottom sheet on small viewports, centered modal on larger screens).

### Changed
- **ProductCard:** card activation opens the preview modal; pack tiles show a Pack badge and up to two contained product names; **ProductCard.scss** trimmed to match.
- **PackDetailPage:** loading and error states use the same max-width layout and “Back” row as the loaded page; savings callout uses primary accent; add-to-cart uses the compact icon control with `aria-label` for screen readers.
- **i18n:** shorter `shop.pack.savings` string in `ca`, `es`, and `en`; added `shop.product.view_more_info` in all three locales.
- **SearchDemoProductSeeder:** Catalan retail description for demo SKU `SEARCH-DEMO-MIX-3030-K1` (replaces internal search-testing copy).

## [0.1.237] - 2026-05-15

### Changed
- **PackDetailPage:** "Volver" link matches **ProductDetailPage** — `flex justify-end mb-4`, `btn btn-ghost btn-sm` text only (no chevron, no muted text classes); loading and error states include the same back row.

## [0.1.233] - 2026-05-15

### Changed
- **ProductPreviewModal:** increased modal width from `max-w-4xl` (56 rem) to `max-w-[68rem]` (~22% wider); cart button now uses `btn btn-primary btn-square rounded-xl` — same orange square style as the product-card cart buttons, independent of the SCSS import.

## [0.1.232] - 2026-05-15

### Changed
- **ProductPreviewModal:** enlarged to `max-w-4xl` (was `max-w-2xl`); image panel widened to 50% with square crop (`aspect-square`); action row reordered — "Veure més informació" button is now smaller (`btn-sm btn-outline`) on the left, cart button uses the same square card style (`cart-btn`) on the right.
- **SearchDemoProductSeeder:** replaced developer test note with a proper Catalan product description for `SEARCH-DEMO-MIX-3030-K1`; updated live product in the database accordingly.

## [0.1.231] - 2026-05-15

### Added
- **Product preview modal:** clicking a product or pack card now opens an intermediate modal (slides up from the bottom on mobile, centered on desktop) showing the large image, name, price, low-stock warning, description, and full features/pack contents. A primary "View more info" button navigates to the existing detail page; add-to-cart is also available directly from the modal.
- **i18n:** added `shop.product.view_more_info` key to `ca`, `es`, and `en` locale files.

### Changed
- **ProductCard:** replaced direct `<Link>` navigation with a modal-trigger click; favourite toggle and cart button still work independently with their own `stopPropagation`.

## [0.1.230] - 2026-05-14

### Added
- **Pack reviews:** new `pack_reviews` table, `PackReview` model, `PackReviewController` and `PackReviewResource`; storefront routes `GET/POST packs/{pack}/reviews` and `GET packs/{pack}/reviews/mine` mirroring the product reviews API.
- **Pack detail page:** savings block showing how much the customer saves vs buying each product individually; product mini-cards inside "Contingut del pack" with thumbnail, name, code, and unit price; `ReviewsSection` wired at the bottom with pack-level reviews.
- **i18n:** added `shop.pack.savings` and `shop.pack.original_total` keys to `ca`, `es`, and `en` locale files.

### Changed
- **ReviewsSection:** generalized to accept either `productId` or `packId` prop; derives API path and React Query keys dynamically; existing product usage unchanged.
- **PackResource:** items now expose `product.price` and `product.image_url` (first active image).
- **PackController:** eager-loads `items.product.images` to support thumbnails without N+1.
- **PackDetailPage:** complete visual redesign — larger price, Pack/contains-keys badges, savings alert, product mini-cards block, improved add-to-cart row.

## [0.1.229] - 2026-05-14

### Changed
- **ProductCard:** tarjetas más grandes (base mínima 240 px, máx 320 px en grid y carrusel); zona de información más compacta (padding reducido, título a 1 línea, features a 1 línea, espaciados menores).

## [0.1.228] - 2026-05-14

### Changed
- **ProductCard:** revertido al diseño original (imagen + bloque de info debajo); la imagen ahora ocupa el ancho completo de la tarjeta sin padding interior (a sangre con los bordes redondeados superiores); eliminados overlay, bottom-sheet y clases del experimento anterior.

## [0.1.227] - 2026-05-14

### Changed
- **ProductCard:** botón de carrito solo con icono (sin texto visible), más compacto; se mantiene `aria-label` para accesibilidad.

## [0.1.226] - 2026-05-14

### Fixed
- **ProductCard:** `aspect-ratio` del bloque de imagen cambiado de `1/1` a `3/4` (retrato) para que la imagen del producto sea visible (~55% de la tarjeta); padding del panel y botón ligeramente reducidos para mayor compacidad.

## [0.1.225] - 2026-05-14

### Fixed
- Removed erroneous `overflow-x-clip`, `min-w-0 max-w-full` overrides on `.drawer` and `drawer-content` in `Layout.jsx` that introduced a right-side gap on the homepage and product list page; restored original clean drawer/main structure.
- Removed `html { overflow-x: clip }` and `.drawer.storefront-drawer` grid override from `app.css` that were not needed and conflicted with page layout.
- Restored `.home-page` and `.catalog-page` SCSS to their original margin-only state, removing `min-width`/`max-width`/`overflow-x` additions that were superfluous.

## [0.1.224] - 2026-05-14

### Changed
- **ProductCard:** nuevo diseño tipo *overlay*: imagen cuadrada (`aspect-ratio: 1`) que ocupa toda la tarjeta; panel inferior (`__details`) con ancho 90% y radio asimétrico arriba-derecha; al hover la tarjeta se oscurece y el panel se expande al 100% sin bordes redondeados; grilla 2 columnas para nombre y precio; botón de carrito con texto y icono; tokens del tema para colores y sombras; soporte `prefers-reduced-motion`.

## [0.1.223] - 2026-05-15

### Fixed
- **Storefront drawer:** daisyUI’s default **`max-content` + `auto`** drawer grid reserved width for the off-canvas **`drawer-side`** (intrinsic aside width) even when closed, so **`main` stayed narrower than the viewport** (right gutter on home and `/products`). Added **`storefront-drawer`** with **`grid-template-columns: 0 minmax(0, 1fr)`** so **`drawer-content` spans the full width**; the mobile drawer still uses **`position: fixed`**.

## [0.1.222] - 2026-05-14

### Fixed
- **Storefront layout:** `main` no longer uses Tailwind **`container mx-auto`**, so home hero / trending and the catalog page span the same width as the navbar and page background (removed the persistent side gutter from the container max-width cap).

## [0.1.220] - 2026-05-14

### Fixed
- **Storefront mobile:** background image uses **scroll** attachment on small viewports (fixed attachment breaks on many mobile browsers); **horizontal overflow** clipped at `html` and storefront **drawer** shell; navbar **brand truncates** on narrow widths, **Products/Packs** links show from **md**; cart uses **stacked line cards** below **md** (table with horizontal scroll from **md** up); **profile** cards, contact/address rows, and modals tightened for ~320–400px; **order detail** tables and totals block avoid **100vw** width traps; **home** and **catalog** pages use **min-width / overflow-x clip** so negative margins cannot widen the document; toasts use **`max-w-[min(100%,100dvw)]`** instead of raw **100vw**.

## [0.1.219] - 2026-05-14

### Changed
- **ProductCard:** storefront product/pack tiles use a **square image** with a **bottom sheet** (name + price grid, features, cart CTA), **hover dim overlay**, and panel **width 90% → 100%** with asymmetric top-right radius; theme tokens for borders and muted text; **prefers-reduced-motion** trims transitions; catalog row/grid min widths tuned for the new aspect ratio.

## [0.1.218] - 2026-05-14

### Fixed
- **Login (`?verified=1`):** email-verified toast no longer appears twice in dev (React 18 **StrictMode** double `useEffect`); one module-level gate per visit, and **`verified`** is stripped from the URL with **`replace`** while preserving other query params (e.g. **`next`**).

## [0.1.217] - 2026-05-14

### Changed
- **i18n (`shop.filters.packs_only`):** storefront nav, drawer, and catalog filter label shortened to **“Packs”** in **ca**, **es**, and **en** (was “Només packs” / “Solo packs” / “Packs only”).

## [0.1.216] - 2026-05-14

### Fixed
- **Storefront navbar:** home / brand link shows the **full company name** (no `truncate` or max-width cap); **`shrink-0`** + **`whitespace-nowrap`** so the label is not ellipsized by the flex row.

## [0.1.215] - 2026-05-14

### Fixed
- **Storefront header:** replaced daisyUI **`navbar-start` / `navbar-end`** (fixed **50%** width each) with a plain **flex** row so left content cannot paint over language, cart, and account; desktop search uses **`flex-1 min-w-0`** with a **max-width** cap instead of a fixed width; **FAQ** and **custom solution** links show from **xl** / **lg** respectively to reduce crowding; spacer height matches the two-row mobile header (**~8rem**); catalog sticky sidebar and toasts use matching offsets by breakpoint.

## [0.1.214] - 2026-05-14

### Fixed
- **Profile:** saving account, password, addresses, or contacts while the login email is still unverified no longer leaves an uncaught Axios **403**; the UI shows a translated warning and a link to **`/verify-email`** (returns to **`/profile`** after confirmation).

## [0.1.213] - 2026-05-14

### Changed
- **Login (`?verified=1`):** “email verified” feedback uses the global top-end toast with brand orange (`.alert-app-success`) instead of an inline green `alert-success` in the form.

## [0.1.212] - 2026-05-14

### Added
- **Storefront footer:** invisible left hit area on the gradient bar linking to **`/admin`**, with translated **`footer.admin_access_aria`** (ca / es / en).

### Changed
- **Docker Compose (dev):** nginx mounts **`default.dev.conf`** (Vite proxy upstream to `node:5173`); **`VITE_DEV_SERVER_URL`** defaults to **`http://localhost:${HTTP_PORT}`** so the browser loads dev assets through nginx; nginx **`depends_on`** **`node`**; **`VITE_DOCKER_PUBLISHED_PORT`** / **`HTTP_PORT`** passed into the **`node`** service for HMR.
- **Vite (Docker dev):** **`server.origin`**, **`allowedHosts: true`**, **`cors: true`**, and HMR **`clientPort`** aligned with the host-mapped Vite port; WebSocket HMR uses **`ws`** with explicit container **`port`** vs browser **`clientPort`**.
- **docker/nginx/default.conf:** comment clarifying prod vs dev mount; **`.cursor/rules/docker-setup.mdc`:** URLs and nginx/Vite roles updated.

## [0.1.211] - 2026-05-14

### Added
- Storefront navbar and mobile drawer: direct link to the catalog filtered with **`packs_only=1`** (`/products?packs_only=1`), reusing **`shop.filters.packs_only`** for labels.

### Changed
- Product catalog sidebar: **`position: sticky`** `top` and **`max-height`** follow navbar show/hide (via **`StorefrontNavbarVisibilityContext`**) so the filter column does not keep a large empty gap at the top when the header slides away on scroll down; transitions match the navbar transform duration.

## [0.1.210] - 2026-05-12

### Changed
- HomePage: categories section now shows tag-style links instead of product cards with labels; uses simpler `/categories` API.
- HomePage: loading state no longer waits for categories query.
- Layout: active drawer nav link uses gradient background instead of plain primary color.
- ProductCard: SCSS refactored and polished.

## [0.1.206] - 2026-05-12

### Added
- Admin: send custom email modal (admin can email clients from the admin panel).
- Public shop settings API: new `usePublicShopSettings` hook for storefront.
- Drag-scroll hook (`useDragScroll`) for horizontal scrollable UI elements.
- Product reviews: full CRUD with publishing workflow (pending/published/rejected), client authorship, denormalized rating on products.
- Shop settings seeder with default configuration values.

### Changed
- CSRF: exempt all `api/*` routes from CSRF token verification (SPA session-cookie auth relies on SameSite cookies + CORS).
- Product review model: `approved` status renamed to `published`; observer and resource updated accordingly.
- ProductSeeder: category IDs now resolved dynamically by code instead of hardcoded numeric IDs.
- DatabaseSeeder: reset PostgreSQL auto-increment sequences before seeding to prevent FK violations when tests use `RefreshDatabase` with transaction rollback.
- Admin layout, order pages, review pages, feature pages, shop settings page: UI and i18n improvements across all three locales (ca, es, en).
- Footer: updated with public shop settings integration.
- HomePage, ProductDetailPage, CheckoutPage, OrdersPage, RegisterPage: various UI refinements.
- Navigation setter: improved route handling.
- ProductCard: styling updates (SCSS and component).

### Fixed
- Test suite: 58 test failures resolved (CSRF 419 on API routes, PostgreSQL sequence drift causing seeder FK violations).

## [0.1.201] - 2026-05-12

### Changed
- Admin pack form: product name in grid cards is now truncated with ellipsis when it overflows; full name visible on hover via tooltip.

## [0.1.202] - 2026-05-12

### Changed
- Admin order detail: moved delivery note and invoice buttons to the bottom of the page instead of the toolbar.

## [0.1.199] - 2026-05-12

### Added
- Admin order detail: delivery note (albarán) and invoice (factura) buttons that open the existing Blade-rendered documents in a new tab.
- Admin API routes: `GET admin/orders/{order}/invoice` and `GET admin/orders/{order}/delivery-note`, reusing the same templates as the client-facing endpoints without ownership/payment restrictions.
- New i18n keys for button labels (ca, es, en).

## [0.1.196] - 2026-05-12

### Changed
- Admin pack form: product selection uses a responsive grid (1/2/3 columns) with fixed-height cards instead of a free-flow flex row.
- Each product card now shows the name in bold with the price below in smaller gray text.
- Double-clicking a product card opens its admin detail page in a new tab.

## [0.1.198] - 2026-05-12

### Changed
- Admin features page: removed all toggle switches; is_active now shown as text (Sí/No) in the values table.
- Feature-name header: only the chevron arrow expands/collapses; clicking the name navigates to the detail/edit view.
- Feature value rows are clickable to navigate to the value detail view.
- Added `common.expand` / `common.collapse` i18n keys (ca, es, en).

## [0.1.195] - 2026-05-12

### Changed
- Admin features page: replaced double-list layout with collapsible feature-name sections, each containing a values table with inline toggle switches for is_active.
- Added API endpoints: GET `admin/feature-names-with-features` (nested response), PATCH `admin/feature-names/{id}/toggle`, PATCH `admin/features/{id}/toggle`.
- Added `IconPencil` and fixed `IconChevronDown` (now a proper angle chevron) in shared icons.
- New i18n keys for the features manager UI (ca, es, en).

## [0.1.194] - 2026-05-12

### Changed
- Admin edit page: password field now requires confirmation (double input) and includes an eye toggle to show/hide the password.
- Added `IconEye` and `IconEyeOff` to the shared icons library.

## [0.1.190] - 2026-05-12

### Changed
- FAQ seeder expanded from 1 entry to 9 realistic trilingual questions covering orders, payment, shipping, returns, accounts, product selection, installation, data privacy, and international shipping (last one seeded as inactive).

## [0.1.185] - 2026-05-12

### Fixed
- Product card image container now uses a fixed 4:3 aspect ratio with object-fit cover, so cards align consistently regardless of image dimensions (e.g. wide GIFs no longer compress the card height).

## [0.1.186] - 2026-05-12

### Changed
- Custom Solution page process steps redesigned: replaced orange gradient numbered circles with icon squares connected by a vertical line; step copy rewritten to be conversational and business-specific (no need to have everything figured out, case-by-case assessment, proposal by email in a few days).

## [0.1.184] - 2026-05-12

### Changed
- Custom Solution page redesigned with a two-column layout: left column shows a hero title, subtitle, and three numbered process steps (with brand orange gradient circles) explaining what the client does, what the team does, and how the client is contacted; right column keeps the existing form with a new overline label and updated submit button label.
- New locale keys added in ca/es/en for the hero copy, process step titles and descriptions, form overline label, and submit button label.

## [0.1.183] - 2026-05-12

### Added
- `ShopSettingSeeder` with default Terms & Conditions content in ca, es, en (10 sections: scope, products & prices, payment, shipping, withdrawal, warranties, liability, disputes, modifications).

### Fixed
- `/terms` page showed "not configured" because `shop_settings` had no seeded terms rows. Seeder now populates them on `migrate:fresh --seed`.

## [0.1.182] - 2026-05-12

### Added
- Admin custom email: "Send email" button on Order, Return, Personalized Solution, and Client detail pages opens a modal where the admin writes a free-text message sent to the customer using the existing transactional email template (logo + gradient band).
- New `AdminCustomMail` Mailable, `AdminSendEmailController`, and shared `SendEmailModal` React component.
- `IconMail` icon added to the icons library.
- i18n keys for the send-email feature in ca, es, en.

## [0.1.180] - 2026-05-12

### Fixed
- Admin edit pages "Volver" (back) button now navigates to the resource show page instead of the list index (products, features, feature names, packs, variant groups, categories).

## [0.1.179] - 2026-05-12

### Added
- GIF support for product and pack images: animated GIFs now work in uploads, thumbnails, detail galleries, zoom panels, and product cards.
- GIF fixture (`seeder-gif-1.gif`) added to seeder fixtures so development data includes animated images.

### Changed
- ProductImageSeeder and PackImageSeeder now auto-detect file format (jpg, png, gif, webp) instead of hardcoding JPEG, storing the correct MIME type and extension.

## [0.1.177] - 2026-05-12

### Changed
- Hero section redesigned: left-aligned layout, heavier h1 (weight 800), left-to-right dark gradient overlay for better text legibility.
- Tagline split into a static prefix line (small, 78% opacity) + a large rotating orange word using daisyUI `text-rotate` (pure CSS, 5 words, 2 s each).
- Added `home.hero.tagline_prefix` and `home.hero.tagline_w1–w5` i18n keys for ca, es, en.



### Changed
- Footer redesigned: 4-column layout (brand, navigation, contact, social) matching the reference design.
- Added "Segueix-nos / Síguenos / Follow us" social media section with circular icon buttons: Facebook, Instagram, X (Twitter), LinkedIn, YouTube — using real Serralleria Solidaria profile URLs.
- Added 5 brand SVG icons (filled) to `icons/index.jsx`: `IconFacebook`, `IconInstagram`, `IconXTwitter`, `IconLinkedIn`, `IconYouTube`.
- Added company address (Carrer Diputació 426, Barcelona) to brand column.
- Legal links (privacy, terms) moved into the navigation column; external site link moved to social column.
- Added `footer.social` i18n key (ca, es, en).



### Changed
- Privacy Policy page expanded into a combined Legal Notice & Privacy Policy page (Avís Legal i Política de Privacitat), now compliant with both LSSI-CE and GDPR.
- Section 1 (Data Controller) updated with full real company data: NIF B-67344291302, registered address (Carrer Diputació 426, Barcelona), representative, and phone.
- Added four new sections sourced from the reference legal notice: Terms of Use (§11), Links Policy (§12), Intellectual and Industrial Property (§13), and Applicable Law & Jurisdiction (§14).
- Page title and footer link label updated across all three locales (ca, es, en).
- Added `common.legal_notice` i18n key (ca, es, en) for the section divider.

## [0.1.181] - 2026-05-12

### Added
- Product detail page (`/products/:id`): shows a warning alert ("Quedan pocas unidades disponibles") when the low stock badge setting is enabled and the product stock is at or below the configured threshold.
- New `IconWarning` icon in the shared icons file.
- i18n keys `shop.product.low_stock_warning` (ca, es, en).

## [0.1.178] - 2026-05-12

### Removed
- Admin settings UI: removed blacklist controls (toggle + product IDs textarea) from both the Low Stock and Overstock sections. Backend keys remain for backward compatibility but are no longer exposed in the admin form.

## [0.1.174] - 2026-05-12

### Added
- Low stock badge on product cards: new admin setting (`show_low_stock_badge`) to display a warning badge on storefront product cards when stock is at or below the configured threshold.
- Public settings API now exposes `show_low_stock_badge` and `low_stock_threshold` for the storefront.
- New `usePublicShopSettings` React hook for cached access to public shop settings.
- i18n keys for badge text and admin toggle label (ca, es, en).

## [0.1.173] - 2026-05-12

### Changed
- Reviews no longer require admin approval. Client reviews are published immediately and visible to all users.
- Admin review workflow simplified: approve/reject/reset replaced with hide/show toggle. Admins can hide inappropriate reviews or delete them entirely.
- Migration: `product_reviews.status` values changed from `pending|approved|rejected` to `published|hidden` (default `published`).
- Removed reviews pending-moderation alert badge from admin sidebar navigation.
- Storefront: removed "pending approval" and "rejected" status badges from the user's own review display.
- Updated all locale keys (ca, es, en) to reflect new published/hidden statuses and hide/show actions.

## [0.1.165] - 2026-05-11

### Fixed
- Translation: replaced incorrect "fusteria/carpintería/carpentry" with "serralleria/cerrajería/locksmith" in hero tagline (ca/es/en) and Blade meta tags.

## [0.1.164] - 2026-05-11

### Fixed
- SEO: added `<title>`, meta description, canonical, Open Graph, and Twitter Card tags to the Blade shell (`welcome.blade.php`).
- Accessibility: corrected invalid ARIA roles in drawer language selector (`role="group"` + `role="option"` to `role="radiogroup"` + `role="radio"`).
- Accessibility: added `aria-hidden` to decorative SVG chevron and `role="status"` to loading spinner on HomePage.
- HomePage sets `document.title` on mount so Lighthouse reads a proper page title.

## [0.1.160] - 2026-05-11

### Changed
- Product card price text, cart button, and pack badge/outline now use `--color-primary` (#fb5412) instead of `--color-primary-light` (#ffb300 yellow). Unified brand color across cards.
- `--color-primary-light` CSS variable updated to match `--color-primary` value; `.btn-primary-light` class now resolves to primary.

## [0.1.159] - 2026-05-11

### Changed
- SCSS visual merge: replaced Tailwind utility classes with SCSS BEM styles on **HomePage**, **ProductListPage**, and **ProductCard** (hero with gradient fallback, catalog sidebar, fluid product grid, price slider, category tags).
- Shared `_fluid.scss` partial with responsive `fluid()` SCSS function used by all three component SCSS files.
- Product card `.cart-btn` and `.product-card__pack-badge` reference `var(--color-primary-light)`.
- Homepage full-bleed background image (`home-bg.jpg`, fixed attachment).
- Section dividers (`border-top`) and consistent bold font-weight + letter-spacing on `.section-title`.
- Register and Custom Solution pages: privacy checkboxes vertically centered, fixed missing space before "Política de privacidad" link, removed `GdprNotice` blocks, privacy link scrolls to top.
- Agent version-bump rule clarified: bump per prompt-response turn, not per plan.

### Added
- `--color-primary-light: #ffb300` theme token in daisyUI `serralleria` theme; `.btn-primary-light` utility class.
- Hero banner image (`public/images/hero.jpg`) and homepage background image (`public/images/home-bg.jpg`).
- Editable number inputs on price range slider (replace static labels) with currency suffix.
- `shop.filters.clear`, `shop.filters.price_min`, `shop.filters.price_max`, `gdpr.accept_privacy_prefix` i18n keys (ca, es, en).

### Fixed
- Navbar-to-hero gap: `.home-page` negative margin extended to fully cancel `<main>` padding (top and bottom).
- Slider-btn (trending section arrow) scrolls to top when navigating to `/products`.
- Clear-filters button resets **all** filters (category, features, packs, price) and moved to top of sidebar.
- `shop_settings.value` column made nullable to prevent SQL integrity constraint error when saving empty textareas.
- Product card footer pinned to bottom via flex column layout with `margin-top: auto`.
- Catalog page top padding reduced for large screens.
- Hero image contained with `overflow: hidden`.

### Removed
- `/test` preview routes and `resources/js/test/` directory.

## [0.1.154] - 2026-05-09

### Fixed
- Sitemap XML no longer calls `toAtomString()` on a null `updated_at` (omit `lastmod` when missing) so `/sitemap.xml` does not return HTTP 500 after `routes:smoke`.

## [0.1.153] - 2026-05-09

### Added
- `POST /api/v1/cart/cancel-pending-checkout` (verified clients): clears deferred PSP checkout state when the buyer returns via cancel URL; `CheckoutPage` calls it on `?payment=ko`.

## [0.1.152] - 2026-05-09

### Changed
- Checkout with real Stripe or PayPal no longer converts the cart row to `kind=order` until payment succeeds (`PaymentCompletionService::markSucceeded`). Addresses and a pending payment are stored on the cart during PSP checkout; failed/canceled PSP flows revert the cart (clear addresses, remove incomplete payments, reset checkout-only shipping/installation pricing fields).
- `OrderPlacedPaymentPending` emails are not sent when checkout is deferred to the PSP; payment-confirmed emails still send after success.
- Stripe and PayPal return/cancel URLs use `/checkout` when the order is still a cart; `CheckoutPage` confirms Stripe sessions and captures PayPal returns without requiring `/orders/{id}` first.
- Cart API includes `payments` for logged-in users; cart line/installation/merge mutations return 422 while a PSP checkout payment is open (`shop.cart.psp_checkout_in_progress`).

## [0.1.149] - 1997-04-25

- `Olga`

## [0.1.149] - 2026-05-07

### Added
- `NullSafeEncrypted` custom Eloquent cast (`app/Casts/NullSafeEncrypted.php`): drop-in replacement for the built-in `'encrypted'` cast that returns `null` instead of throwing `DecryptException` when APP_KEY does not match; used for `Client.identification` and `PersonalizedSolution.problem_description/resolution/improvement_feedback`.
- `TracksDecryptionErrors` model trait (`app/Models/Concerns/TracksDecryptionErrors.php`): records which attributes failed decryption; controllers check `hasDecryptionErrors()` to include `_decryption_error: true` in their responses.
- `DecryptionWarningBanner` React component shown on admin pages when `_decryption_error` is true, with a clear message explaining the APP_KEY mismatch and how to fix it.

### Fixed
- `AdminOrderController::show()` now returns a full 200 response with `_decryption_error: true` instead of a 500 or 422; the order page loads with blank identification and shows the warning banner.
- `AdminClientController` index and show: `_decryption_error` flag propagated to response.
- `AdminPersonalizedSolutionController` index/show: manual per-field try/catch replaced with model-level `hasDecryptionErrors()`.
- `AdminReturnRequestController`: `client._decryption_error` flag propagated.
- All client-facing controllers (UserController, AuthController, PersonalizedSolutionController, PublicPersonalizedSolutionController) now silently get `null` instead of a 500 crash, because the model cast handles it.
- Warning banner added to: AdminOrderShowPage, AdminClientShowPage, AdminClientsPage, AdminPersonalizedSolutionShowPage, AdminPersonalizedSolutionsPage, AdminReturnRequestShowPage.
- Added `common.decryption_warning_title` and `common.decryption_warning_body` locale keys (ca/es/en).

## [0.1.148] - 2026-05-07

### Fixed
- `GET /api/v1/admin/orders/{id}`: catches `DecryptException` on `client.identification` instead of crashing with HTTP 500 "The payload is invalid." — order now loads successfully with the field blank when the encrypted value is unreadable.
- `GET /api/v1/admin/personalized-solutions`: per-row `DecryptException` handling so one corrupt encrypted row no longer crashes the entire list; affected rows carry `_decryption_error: true` with blank fields.
- `AdminPersonalizedSolutionController::show()`: individual catches for `problem_description`, `resolution`, `improvement_feedback`, and `client.identification` encrypted fields.
- Admin order show page now displays a localized, actionable error message instead of the raw cryptic "The payload is invalid." string.

## [0.1.147] - 2026-05-07

### Added

- **Orders — visual status tracker**: new shared `OrderStatusTracker` component renders a horizontal steps chain (daisyUI `steps`, primary/orange) showing the current position in the order workflow. Steps adapt when `installation_requested` is true (adds Instal·lació node). Appears at the top of `/orders/:id` for non-finalized orders, and at the top of `/orders` for the most recent active order.
- **Orders list — active-order banner**: `/orders` now shows a top card with the last open order's tracker and a direct link; if all orders are closed a friendly invite to browse new products is shown instead.

### Changed

- **Orders list (`/orders`)**: cards redesigned with bolder order number, coloured primary total, soft status badge, and full-row clickable link for better usability.
- **Order detail (`/orders/:id`)**: old text-based status history timeline replaced by the visual tracker; non-visual status alerts (awaiting quote, awaiting payment) remain below.

## [0.1.146] - 2026-05-07

### Added

- **Admin settings — Terms & Conditions block**: new collapse section in `/admin/settings` with three plain-text textareas (Catalan, Spanish, English) to edit the shop's terms and conditions. Content is stored in `shop_settings` under `terms_ca`, `terms_es`, `terms_en`.
- **Storefront `/terms` page**: new public page that renders the active language's terms text (fetched from `GET shop/public-settings`); falls back to the first non-empty language. Shows a neutral message when no content has been configured.
- **Footer link**: added "Termes i condicions / Términos y condiciones / Terms & Conditions" link in the legal footer section, alongside the existing privacy-policy link.

## [0.1.145] - 2026-05-07

### Fixed

- **Cookie banner**: replaced plain checkbox + parenthetical annotations ("always active", "optional") with cleaner toggle switches; removed annotation text.
- **Privacy policy**: wrapped each section in a card (`bg-base-100` + border) to match the visual style of other content pages.
- **Navbar user dropdown**: menu now closes automatically when a navigation link is selected (blurs focus so daisyUI CSS dropdown collapses).

## [0.1.144] - 2026-05-05

### Fixed

- **Seeders**: `UserSeeder` and `ClientContactSeeder` were using `DB::table()->insert()`, bypassing Eloquent's `encrypted` cast introduced in v0.1.142. Switched to `Client::create()` / `ClientContact::create()` so `identification`, `phone`, and `phone2` are stored as proper ciphertext; this resolves the `DecryptException: The payload is invalid` 500 error on all admin API endpoints during test runs.
- **Tests**: `ClientEmailVerificationTest` registration payload was missing the now-required `accept_privacy: true` field, causing a 422 rejection.
- **Tests**: `AdminPersonalizedSolutionResolutionPatchTest` was asserting the encrypted `resolution` column via `assertDatabaseHas` (raw DB query — always gets ciphertext). Replaced with a model-level assertion that decrypts via the cast.

## [0.1.142] - 2026-05-05

### Added

- **GDPR/LOPDGDD compliance implementation** (full plan):
  - `PrivacyPolicyPage.jsx` at `/privacy-policy` with all 10 sections (data controller, data inventory, purposes/legal basis, retention periods, recipients, security, subject rights, automated decisions, international transfers, policy changes); linked from Footer Legal nav in all 3 locales (ca/es/en).
  - `GdprNotice` component: compact informational banner (purpose, legal basis, privacy link) added above the submit button on `RegisterPage`, `CheckoutPage`, and `CustomSolutionPage`.
  - `FieldHint` component: daisyUI tooltip info icon on `identification`, `phone`, and address legend fields in `RegisterPage`, `ProfilePage`, and `CustomSolutionPage`.
  - Mandatory privacy-policy acceptance checkbox and optional marketing opt-in checkbox on `RegisterPage` and `CustomSolutionPage`; submit is disabled until privacy checkbox is ticked.
  - `client_consents` migration and `ClientConsent` model; `AuthController::register` records `privacy_policy` and optionally `marketing` consent (with IP, user agent, policy version) at registration.
  - `encrypted` cast on `Client.identification`, `ClientContact.phone`/`phone2`, `PersonalizedSolution.problem_description`/`resolution`/`improvement_feedback`; migrations updated to use `text()` columns to accommodate ciphertext.
  - `GET /api/v1/profile/export` — GDPR Art. 20 DSAR data portability endpoint returns full structured JSON of all client personal data.
  - `DELETE /api/v1/profile` — GDPR Art. 17 right-to-erasure endpoint anonymises the account while retaining financial records.
  - `GET /api/v1/profile/consents` — returns consent history for the authenticated client.
  - `GdprPurgeCommand` (`php artisan gdpr:purge [--dry-run]`) with per-table retention rules (sessions 30 d, personalized solutions 3 y, inactive clients 5 y, order addresses 7 y, payment refs 7 y); scheduled weekly Sunday 02:00 in `routes/console.php`.
  - `CookieConsentBanner` upgraded to v2: granular essential (always on) + analytics (opt-in) categories stored as JSON at `cookie_consent_v2`; includes privacy policy link.
  - `docs/gdpr-compliance.md`: full compliance reference (data inventory, retention matrix, consent recording, security measures, subject rights API, purge command, dev checklist).
  - `docs/database-security.md`: DB access control policy (least privilege, encrypted columns, backup, connection security, incident response).

## [0.1.141] - 2026-05-05

### Fixed

- PayPal refunds now issue a real monetary refund via the PayPal REST API (`POST /v2/payments/captures/{id}/refund`) instead of only updating the database. The capture ID is persisted to `payments.metadata['paypal_capture_id']` at the moment of payment capture. `ReturnRequestService::issueRefund()` now calls `PayPalClient::refundCapture()` for PayPal payments and stores the PayPal refund ID in `return_requests.gateway_refund_reference`, matching the behaviour of Stripe refunds. Payments captured before this fix lack a capture ID and will return a clear error directing the admin to refund manually via the PayPal dashboard.

## [0.1.140] - 2026-05-05

### Changed

- Storefront home (viewports below `sm`): featured products render in horizontal scroll strips, one strip per category (order follows the featured API); products without a category use `shop.featured_uncategorized`. Tablet and up keep the existing multi-column grid.

## [0.1.139] - 2026-05-05

### Changed

- Patch release (no functional changes).

## [0.1.138] - 2026-05-04

### Fixed

- `ProductScoutIndexingTest`: assert Scout `MakeSearchable` / `RemoveFromSearch` using `Queue::fake()` **after** the product row exists, then `searchable()` / `unsearchable()`; avoids `Bus::fake()` with Scout’s `dispatch()` + `PendingDispatch` (jobs never reach `Queue::fake()` when the bus is fully faked).

### Changed

- Transactional Blade mails: centered CTA action `<p>` wrappers (`text-align: center`) for order, installation, returns, and related templates (aligned with the transactional button layout used elsewhere).
- Storefront/admin React: `OrderDetailPage`, `OrdersPage`; RMA admin return request pages; review moderation show page; `ReviewsSection` and `StarRating` behaviour and layout.
- Locales `ca.json`, `es.json`, `en.json` (returns/reviews strings; complete missing English returns keys).
- `.cursor/rules/components.mdc`: shared component / `PageTitle` guidance.

### Test

## [0.1.137] - 2026-05-04

### Added

- English (`en.json`) translations for all 54 missing returns-feature keys: `shop.returns.*` (21 keys), `admin.nav.returns` + `admin.nav.alert_link_suffix_returns` (2 keys), and `admin.returns.*` (31 keys).

## [0.1.136] - 2026-05-04

### Added

- **ProductReviewSeeder:** 6 ressenyes de demo per a les dues pàgines de producte principals (cilStd, escEst, spEst, cilSeg). Mix d'estats: 3 aprovades (amb compra verificada), 2 pendents, 1 rebutjada. Els agregats `avg_rating` i `reviews_count` dels productes s'actualitzen automàticament via observer en executar el seeder.

## [0.1.135] - 2026-05-04

### Added
- `ReturnRequestSeeder`: seeds 4 demo return requests covering all RMA statuses (rejected, pending_review, approved, refunded). The refunded RMA also marks its order as `returned` and its payment as `refunded`.

## [0.1.134] - 2026-05-04

### Fixed

- **Correus transaccionals:** Els botons d’acció tipus «Veure la comanda» (enllaç estil CTA taronja) queden **centrats** al cos del missatge afegint `text-align: center` al paràgraf contenidor a les plantilles Blade que encara el tenien alineat a l’esquerra.

## [0.1.133] - 2026-05-04

### Added

- **Admin comanda en trànsit:** A la fitxa de comanda (`/admin/orders/:id`), si l’estat és «En trànsit», botó per enviar de nou el correu transaccional al client amb una previsió d’arribada (avui mateix / en pocs dies / desconegut). El modal confirma l’acció; si tria «desconegut», el correu usa text amable (p. ex. castellà «le llegará pronto»), no el literal de l’admin.
  - API: `POST /api/v1/admin/orders/{order}/notify-in-transit-mail` amb cos `delivery_eta`: `today` \| `few_days` \| `unknown` (throttle 30/min).
  - `OrderShippedMail` accepta un paràmetre opcional de previsió per al cos del correu; `lang/*/mail.php` amb claus `delivery_estimate_*`.

## [0.1.132] - 2026-05-04

### Added

- **RMA — Sistema de devolucions (Return Merchandise Authorization):** Flux complet de sol·licitud, aprovació i reemborsament de devolucions.
  - Nova taula `return_requests` (`order_id`, `client_id`, `payment_id`, `status`, `reason`, `admin_notes`, `refund_amount`, `refunded_at`, `gateway_refund_reference`).
  - Nou constant `Order::STATUS_RETURNED = 'returned'` i relació `Order::returnRequests()`.
  - Model `ReturnRequest` amb constants de status i scopes (`pendingReview`, `open`).
  - `ReturnRequestService` amb mètodes `create`, `approve`, `reject` i `issueRefund` (Stripe API + fallback manual per PayPal i altres gateways).
  - API REST client: `GET /api/v1/return-requests`, `POST /api/v1/orders/{order}/return-requests`.
  - API REST admin: `GET/GET/PUT /api/v1/admin/return-requests[/{rma}]`, `POST /api/v1/admin/return-requests/{rma}/refund`.
  - 4 mails transaccionals: `ReturnRequestReceivedAdminMail` (admin), `ReturnRequestApprovedMail`, `ReturnRequestRejectedMail`, `ReturnRequestRefundedMail` (client). Registrats via Events+Listeners.
  - `AdminNavAlertsController` ara retorna `returns_need_attention` per a sol·licituds `pending_review`.
  - Frontend client: botó "Sol·licitar devolució" + modal a `OrderDetailPage`, nova pàgina `/my-returns` (`ReturnRequestsPage`), accés des del menú del perfil.
  - Frontend admin: `AdminReturnRequestsPage` (`/admin/returns`) amb cerca, filtre d'estat i paginació; `AdminReturnRequestShowPage` (`/admin/returns/:id`) amb accions aprovar/rebutjar/emetre reemborsament. Afegit a la sidebar de `AdminLayout` (secció Operacions).
  - I18n: claus `shop.returns.*`, `admin.returns.*`, `admin.nav.returns` i `shop.status.returned` a `ca.json` i `es.json`. Claus de correu a `lang/ca/mail.php` i `lang/es/mail.php`.
  - `diagramZero.dbml` actualitzat amb taula `RETURN_REQUESTS` i nou estat `returned` a `order_status`.

## [0.1.131] - 2026-05-04

### Changed

- **Admin:** List toolbar filters (search, type/status/active/period/category, etc.) are persisted in `localStorage` under the key `le-admin-list-filters` so choices survive navigation away from the page and full browser reloads. Applies to orders, personalized solutions, products, clients, categories, FAQs, packs, admins, variant groups, reviews, and both sections of the features page.

## [0.1.130] - 2026-05-04

### Added

- **Ressenyes i valoracions de productes:** Els clients que han comprat un producte poden deixar una valoració (1-5 estrelles + comentari opcional). Les ressenyes queden en estat `pending` fins que un administrador les aprova o rebutja. Només les ressenyes aprovades es mostren a la fitxa de producte.
  - `product_reviews` table: `product_id`, `client_id`, `order_id` (compra verificada), `rating`, `comment`, `status` (pending/approved/rejected), `admin_note`.
  - Columnes `avg_rating` i `reviews_count` denormalitzades a la taula `products`, actualitzades automàticament via `ProductReviewObserver`.
  - API pública `GET /api/v1/products/{id}/reviews` (llista paginada + agregat de distribució).
  - API de client autenticat `POST/GET .../reviews` per enviar i consultar la pròpia ressenya (amb verificació de compra completada).
  - API d'admin `GET/PATCH/DELETE /api/v1/admin/reviews/{id}` per moderar.
  - **Storefront:** `ReviewsSection` + `ReviewForm` afegits a la fitxa de producte; formulari condicionat a compra verificada; estat de ressenya pròpia visible.
  - **Admin:** `AdminReviewsPage` (cua de moderació, filtre per estat, cerca), `AdminReviewShowPage` (detall + aprovar/rebutjar/eliminar).
  - Alerta de punt taronja al menú lateral de l'admin quan hi ha ressenyes pendents.
  - Component compartit `StarRating.jsx` (daisyUI `mask-star-2`).
  - i18n afegit per `admin.reviews.*` i `shop.reviews.*` en ca/es/en.

## [0.1.129] - 2026-05-04

### Added

- **Sitemap XML dinámico:** `GET /sitemap.xml` generado por `SitemapController` con todas las páginas estáticas (home, productos, FAQ, juegos) más URLs dinámicas para cada categoría activa (`/categories/{id}/products`) y cada producto activo (`/products/{id}`). Resultado cacheado 6 horas; cache invalidada automáticamente cuando se guarda o elimina un producto o categoría.
- **robots.txt dinámico:** La ruta `/robots.txt` pasa por Laravel y emite la directiva `Sitemap:` con la URL absoluta correcta según `APP_URL`, para que cualquier entorno genere el valor adecuado. Se eliminó el fichero estático `public/robots.txt`.
- **Nginx:** `docker/nginx/default.conf` actualizado para enrutar `/robots.txt` a través de PHP (`try_files $uri /index.php?$query_string`) en lugar de servirlo solo como fichero estático.

## [0.1.128] - 2026-05-04

### Added

- **Buscaminas:** Juego de Buscaminas (fthielke/html-minesweeper, MIT) añadido en `public/games/buscaminas/`. Cadenas de UI traducidas al español ("Nueva partida", "Minas", "Tiempo").
- **Wordle ES:** Wordle en castellano (danielrouco/wordle) añadido en `public/games/wordle-es/`. Dependencia de Google Fonts eliminada; botón de reinicio sustituido por carácter unicode.
- **Wordle CA:** Wordle en català (patobottos/catalan-wordle-js) añadido en `public/games/wordle-ca/`. Instrucciones reducidas para mejorar el ajuste en el iframe.
- **Config compartido de juegos:** `resources/js/config/games.js` extrae el array `GAMES` para ser importado desde `GamesPage`, `NotFoundPage` y `ErrorPage`, eliminando la duplicación.
- **i18n:** Claves `games.game_buscaminas_title`, `games.game_wordle_es_title`, `games.game_wordle_ca_title` añadidas en `ca.json`, `es.json`, `en.json`.

## [0.1.116] - 2026-05-04

### Added

- **Minijuegos:** Se añaden 3 minijuegos de código abierto (2048, Dinosaurio corredor, Tetris) accesibles desde las páginas de error 404 y 500, y desde el menú de perfil del usuario. Los juegos se alojan localmente en `public/games/` sin dependencias externas.
- **Componente `MiniGameEmbed`:** iframe reutilizable con estado de carga y fallback de error ("Juego no disponible") para cuando el archivo no se pueda cargar.
- **Página `/games`:** Nueva página dedicada con selector de juego y vista embebida.
- **Página `ErrorPage` y `ErrorBoundary`:** Captura errores de React no controlados y muestra la página de error con acceso a juegos.
- **Vistas Blade de error:** `resources/views/errors/500.blade.php` y `404.blade.php` para errores PHP previos a la carga del SPA, con enlace a `/games`.
- **i18n:** Claves `games.*` y `errors.server_error_*` añadidas en `ca.json`, `es.json`, `en.json`.

## [0.1.115] - 2026-05-04

### Fixed

- **Email de confirmación de pago enviado dos veces con Stripe:** `PaymentCompletionService::markSucceeded` usaba un `SELECT` normal dentro de la transacción, lo que permitía una condición de carrera entre el webhook `checkout.session.completed` de Stripe y el endpoint `/payments/stripe/checkout/confirm` llamado automáticamente al volver del checkout. Ambos leían el pago como pendiente antes de que el otro confirmara y los dos despachaban `OrderPaymentSucceeded`. Corregido usando `lockForUpdate()` (SELECT FOR UPDATE) al releer el registro, garantizando que solo uno de los dos caminos procese la transición y envíe el email.

## [0.1.114] - 2026-05-04

### Fixed

- **Checkout: flujo de pago PayPal inline no abandonaba la página de checkout.** Tras pulsar "Finalizar pedido" con PayPal como método de pago, el cliente ya no es redirigido a `/orders/:id`; los botones de pago de PayPal aparecen directamente en la misma página de checkout con scroll automático al panel de pago, permitiendo completar el pago sin abandonar el flujo.
- **Checkout: pantalla "carrito vacío" tras crear pedido con pago pendiente.** Cuando el carrito se vaciaba al crear el pedido (antes de que el cliente completara el pago), la página mostraba "carrito vacío" en lugar del panel de pago inline. Ahora el guard de carrito vacío se ignora mientras haya un pago activo en proceso.

### Changed

- **Cart (móvil): nombre de producto truncado.** En pantallas pequeñas el nombre del producto en la tabla del carrito se trunca con elipsis (`…`) para evitar filas muy altas, y los atributos (marca, color, etc.) se ocultan en móvil. En escritorio se muestra el nombre completo con todos los atributos sin cambios.

## [0.1.113] - 2026-05-04

### Fixed

- **`lang/ca/mail.php` PHP syntax error:** Catalan apostrophes in array string values were unescaped inside single-quoted PHP strings, causing a `ViewException` (`syntax error, unexpected identifier "enllaç"`) whenever any email view was rendered with the `ca` locale.
- **`priceRange` API endpoint (HTTP 500):** `GET /api/v1/products/price-range` threw a `ValueError` from `min([])` / `max([])` when the database contained no active products or packs (empty test DB). Now returns `{min: 0, max: 0}` when no data is available.
- **Admin pending-payment email not sent:** `SendOrderPaymentPendingAdminEmail` listener was accidentally de-registered from the `OrderPlacedPaymentPending` event in a previous commit. Re-registered so admin receives the notification when an order is placed with a pending payment.
- **`CustomerTransactionalEmailTest` assertion mismatch:** Test expected `"Resumen de tu solicitud"` (informal) but the Spanish translation was updated to the formal `"Resumen de su solicitud"` in a later commit; test now matches the current translation.

## [0.1.112] - 2026-05-04

### Changed

- **Albarán (delivery note) PDF/HTML view (`resources/views/pdf/delivery_note.blade.php`):** Reworked as a proper proof-of-delivery document. Now uses an `ALB-{year}-{order_id}` document number, drops the price / unit-price / line-total / shipping / installation / total columns (delivery notes have no fiscal value), shows a quantity-only line table with a "Total units" footer, and adds a recipient signature block (signature line + date) plus a free-form delivery-remarks box. A prominent "no fiscal validity" banner explains the document's purpose and points at the separate invoice for VAT.
- **Factura (invoice) PDF/HTML view (`resources/views/pdf/invoice.blade.php`):** Reworked as a Spanish legal invoice. Adds an `FAC-{year}-{order_id}` invoice number, the issue date (paid date when available), an "ISSUER" panel with brand name + tax ID (NIF/CIF) + fiscal address, a "BILL TO" panel with the client name, identification (DNI / NIE / CIF) and email/phone, an IVA breakdown row (taxable base, VAT amount, total with VAT) computed from a configurable `INVOICE_VAT_RATE_PERCENT` (default 21 %), a payment block (method, paid-at, gateway reference) shown only when a successful payment exists, a "PAID" stamp in the header, and a legal-validity notice for accounting / VAT-deduction purposes.

### Added

- **Issuer fiscal config** in `config/mail.php` under `mail.brand`: `tax_id` (NIF/CIF/VAT), `fiscal_address` (multiline registered address) and `vat_rate_percent` (default 21). Wired to env vars `MAIL_BRAND_TAX_ID`, `MAIL_BRAND_FISCAL_ADDRESS`, `INVOICE_VAT_RATE_PERCENT` and documented in `.env.example`. Stored product prices are treated as VAT-inclusive (Spanish B2C standard); the invoice deducts the base from the grand total using the configured rate.
- **i18n keys for invoice + delivery note** in `lang/ca.json` / `lang/es.json` / `lang/en.json` (`shop.invoice_number_label`, `shop.invoice_issue_date`, `shop.invoice_tax_id`, `shop.invoice_fiscal_address`, `shop.invoice_taxable_base`, `shop.invoice_vat_label`, `shop.invoice_total_with_vat`, `shop.invoice_vat_included_note`, `shop.invoice_payment_*`, `shop.invoice_legal_notice`, `shop.delivery_note_title`, `shop.delivery_note_subtitle`, `shop.delivery_note_no_fiscal_value`, `shop.delivery_note_signature_label`, `shop.delivery_note_signature_hint`, `shop.delivery_note_total_units`, `shop.delivery_note_carrier_notes`, `shop.delivery_note_footer`, `shop.delivery_note_received_on`, `shop.delivery_note_ship_to`). The previously broken `__('shop.delivery_note_*')` calls (which fell through to the literal key string) now resolve in all three locales.

### Fixed

- **N+1 on invoice render:** `OrderController@invoice` now eager-loads the `payments` relation alongside lines/addresses/client; the new invoice template reads it for the "PAID" stamp and the payment block.

## [0.1.108] - 2026-05-04

### Removed

- **i18n:** Dropped unused `checkout.payment.bizum` (ca / es / en). Checkout only exposes `card` and `paypal` methods in the UI; Bizum is included under the Stripe card flow. **`admin.orders.payment_bizum` is kept** — it is still resolved when an order payment row has `payment_method` `bizum`.

## [0.1.105] - 2026-05-04

### Fixed

- **Storefront orders list:** Empty state no longer reused the cart message; it now shows `shop.orders.empty` (orders-specific copy in ca / es / en).

## [0.1.104] - 2026-05-04

### Added

- **Admin shop settings:** Short one-line subtitles on collapse headers for Home, Custom solutions, and Admin list columns; “List defaults” and “Closed prices” keep their existing help lines.

## [0.1.103] - 2026-05-04

### Changed

- **Admin shop settings:** Removed the long collapse subtitle under “Home · automatic highlights” / “Inicio · destacados automáticos”; in-section copy (limits hint, field labels) is unchanged.

## [0.1.102] - 2026-05-04

### Changed

- **Admin shop settings:** Removed the long subtitle under “Admin list columns” / “Columnas de listas del admin”; per-table hints inside the section remain.

## [0.1.99] - 2026-05-03

### Removed

- **Offline payments (bank transfer / Bizum manual):** Complete removal of all offline payment infrastructure — `PaymentOfflineInstructions` support class, `Payment::METHOD_BANK_TRANSFER` / `METHOD_BIZUM_MANUAL` / `GATEWAY_MANUAL` / `isOfflineCheckoutMethod()`, five `ShopSetting` keys and defaults (`bank_transfer_iban`, `bank_transfer_beneficiary`, `bank_transfer_reference_hint`, `bizum_manual_phone`, `bizum_manual_instructions`), admin settings UI section, `recordManualSettlement` admin API endpoint and route, `OfflinePaymentInstructionsBlock` React component, all related checkout/order-detail UI branches, and offline locale keys in JS and PHP i18n files. Stripe Checkout Bizum (online, via `card` method) is unaffected.

## [0.1.97] - 2026-05-03

### Added

- **Storefront — price range filter:** New dual-handle range slider in the product list sidebar (below "Solo packs") lets shoppers set a min/max price. The slider bounds are fetched from a new `GET /api/v1/products/price-range` endpoint. When the range matches the global min/max no filter is sent; a "Cualquier precio" link resets it. The `price_min` / `price_max` params are persisted in the URL and forwarded to both product and pack queries.

## [0.1.96] - 2026-05-03

### Fixed

- **Admin nav alert — orders:** Removed an `orWhere` clause from the `orders_need_attention` query that incorrectly triggered the sidebar dot for orders with `installation_requested=true` and `installation_status=pending` regardless of the order's main status (e.g. already-sent orders). The dot now only activates for orders whose status is `pending`, `awaiting_payment`, `awaiting_installation_price`, or `installation_pending`.

## [0.1.95] - 2026-05-03

### Fixed

- **Locale (es/ca):** Period filter option "all time" corrected to "Todos los tiempos" (es) and "Tots els temps" (ca).

## [0.1.94] - 2026-05-03

### Added

- **Admin Orders & Personalized Solutions — period filter:** Both list pages now include a time-range select (Last week / Last month / Last year / All time). The backend `AdminOrderController` and `AdminPersonalizedSolutionController` accept a `period` query param and apply a `created_at >=` date constraint accordingly.
- **Admin Settings — default period:** New "List defaults" section in `/admin/settings` lets admins choose which period is pre-selected when the Orders and Personalized Solutions pages are first opened. Persisted in `shop_settings` under key `admin_list_default_period`; default is "last week".

## [0.1.93] - 2026-05-03

### Changed

- **Admin lists (all):** Replaced prev/next pagination buttons with infinite scroll (IntersectionObserver sentinel) across all 11 admin list pages: Products, Categories, Features (both sub-lists), Variant Groups, Packs, Orders, Clients, Personalized Solutions, Admins, FAQs, and Data Explorer. New items are appended automatically as the user scrolls to the bottom; a small spinner appears while loading more.

## [0.1.89] - 2026-05-03

### Changed

- **Client portal (personalized solution):** Removed "Ronda de mejoras: X" from the client view — it's irrelevant information for the client.
- **Client portal (personalized solution):** Improvement request textarea now pre-fills with the client's last sent message on page load and after a successful submit, so the previous text is not lost.
- **Admin personalized solution show:** The client's improvement feedback text is now visually highlighted with a left warning border and tinted background so it stands out as the key text to read.
- **Locales (ca/es):** Renamed "Última petició/petición de millores/mejoras" → "... del client/cliente" to clarify it refers to the client's message.

## [0.1.88] - 2026-05-03

### Fixed

- **Personalized solution improvement request email (500):** Laravel reserves the `$message` variable in Blade email views (injected as `Illuminate\Mail\Message`). The mailable was passing `'message' => $clientMessage` in `with: [...]`, which Laravel silently overwrote with its own mail object, causing `htmlspecialchars()` to receive an object and throw a fatal 500. Renamed the data key to `clientMessage` in the mailable and updated the blade template accordingly.

## [0.1.87] - 2026-05-03

### Changed

- **Cursor rules (`commit-changelog-version.mdc`, `agent-task-version-bump.mdc`, `app-version-cadence.mdc`):** Ship-ready changelog bullets must use **versioned sections** **`## [X.Y.Z] - YYYY-MM-DD`** aligned with root **`package.json`** after each bump; do not accumulate long lists under **`[Unreleased]`** so operators and Admin About always tie changes to a semver.

## [0.1.86] - 2026-05-03

### Fixed

- **PayPal "normativas internacionales" on retry:** `invoice_id` was built from the shop order ID only (`ORD-{order_id}`), so every failed attempt reused the same value. PayPal's compliance engine blocks duplicate `invoice_id` across multiple orders and returns a compliance-violation decline. Fixed by including the payment ID: `ORD-{order_id}-PAY-{payment_id}`, making each attempt unique.

- **Stripe not loading:** `.env` had `STRIPE_PUBLISHABLE_KEY`/`STRIPE_SECRET_KEY` but `config/services.php` reads `STRIPE_KEY`/`STRIPE_SECRET`; renamed the variables so `StripeCredentials::areConfigured()` returns `true` and Stripe Checkout sessions can be created.
- **Stripe excluded from checkout:** `PAYMENTS_CHECKOUT_METHODS` was set to `paypal` only; changed to `card,paypal` so the Stripe (card) option appears in the payment selector.
- **PayPal inline buttons never rendered:** `CheckoutPage.jsx` and `OrderDetailPage.jsx` checked `c.approval_url` before `c.client_id && c.paypal_order_id && c.payment_id`; since PayPal always returns an `approve` link, the inline buttons branch was dead code and `PayPalInlineButtons` was never mounted. Swapped the branch order so the inline SDK flow is always preferred.
- **PayPal capture missing after popup redirect:** Added capture call in the `payment=paypal_return` handler in `OrderDetailPage.jsx`; reads the `token` query param (PayPal order ID injected by PayPal on redirect), finds the matching pending payment, and calls `POST payments/paypal/capture` to complete the payment server-side.

### Added

- **Storefront favorites:** Authenticated clients can favorite products and packs via **`POST /api/v1/favorites/toggle`**, list IDs with **`GET /api/v1/favorites/ids`**, list items with **`GET /api/v1/favorites`**, and remove a line with **`DELETE /api/v1/favorites/lines/{orderLine}`** (favorites stored as a dedicated **`orders.kind = like`** basket). React: **`FavoritesPage`**, **`FavoriteToggle`**, **`useFavoriteIdsQuery`**, nav link from **`Layout`**.

- **Payments (PSP + offline):** Configurable **`bank_transfer`** and **`bizum_manual`** checkout methods (whitelist via **`PAYMENTS_CHECKOUT_METHODS`** / `config/payments.php`); shop settings for IBAN / Bizum instructions; checkout and **`POST orders/{id}/pay`** return **`payment_checkout.gateway`** `manual` plus **`payment_instructions`** without calling Stripe/PayPal. **`POST /api/v1/payments/stripe/checkout/confirm`** (authenticated, verified client) completes a paid Stripe Checkout session server-side (shared logic with the Stripe webhook). **`POST /api/v1/admin/orders/{order}/payments/{payment}/record-manual-settlement`** marks an offline pending payment succeeded and advances the order. Storefront: checkout/order pay UI, order detail Stripe return handling with **`session_id`**, offline instructions panel; admin shop settings and order “record manual settlement” action. API: **`GET payments/config`** and **`GET orders/{id}`** expose offline method flags and instruction hints.

- **Admin · shop configuration:** Collapsible sections (daisyUI **`collapse`**); **default flat shipping (EUR)** and **automatic installation pricing** (quote threshold + editable tiers) persisted in **`shop_settings`** (`shipping_flat_eur`, `installation_auto_pricing`); cart, checkout, order totals, PDFs, and admin order updates use these values. Placeholder block for **shipping by postal code** (not implemented). **`App\Support\InstallationAutoPricing`**; **`Order::automaticInstallationFeeFromMerchandiseSubtotal`** accepts optional merged settings for unit tests without a database.

- **Docker:** **`docker-compose.yml`** for local development (PostgreSQL, Nginx, PHP 8.2 FPM, Vite, queue worker, named volumes for `vendor` / `node_modules`), **`docker-compose.prod.yml`** for production builds, multi-stage **`docker/php/Dockerfile`**, **`docker/nginx/default.conf`**, **`docker/nginx/Dockerfile.prod`**, **`.dockerignore`**, and **`docker/php/docker-entrypoint.sh`**. **`config/trustedproxy.php`** wires **`TRUSTED_PROXIES`** into Laravel’s **`TrustProxies`** middleware. **`vite.config.js`** supports **`DOCKER=1`** for HMR behind the dev server.

### Changed

- **Order status badges (admin + storefront):** Status chips use **`badge-outline`** with semantic colors (warning / success / info / neutral) for stronger hue than soft fills while keeping an open, table-friendly look (tinted text and border, not a solid block). **`awaiting_installation_price`** stays on the warning hue (not info blue).

- **Product list sidebar:** **Packs only** toggle sits **below** the **Categories** block (same **`space-y-6`** spacing as before).

- **Storefront mobile drawer · account rows:** **Perfil**, **Comandes**, **Compres**, and guest **login** use the same **`drawerNavClass`** / **`drawerIconClass`** treatment as the main links (**`NavLink`** + **`IconUser`**, **`IconClipboardList`**, **`IconPackage`**, **`IconLogIn`**).

- **Storefront mobile drawer:** **Perfil** / **Comandes** / **Compres** (session) and guest **login** sit directly under the main nav list, separated by a thin **`hr`**; footer strip keeps language + brand only.

- **Storefront mobile drawer · locale panel:** Removed the redundant **close (X)** row inside the language card; the trigger, outside tap, and **Escape** remain sufficient.

- **Storefront mobile drawer (`Layout.jsx`):** Hamburger panel restyled (brand line, header close, icon + active state on primary nav, footer with brand/tagline, account shortcuts, language control). Shared **`STOREFRONT_LANGUAGE_OPTIONS`**; daisyUI **`dropdown-close`** when the locale menu is shut so the panel does not stay open on **`:focus-within`**; blur focused controls inside the widget; outside **`pointerdown`** (capture) to dismiss.
- **Navbar:** Below **`lg`**, hide the locale control and guest **login** (available in the mobile drawer). Navbar locale dropdown uses the same **`dropdown-open` / `dropdown-close`** pattern as the drawer; sync **`locale`** state when **`i18n.language`** changes.
- **Navbar (logged-in user):** Desktop account menu uses a **card** panel (gradient header, avatar chip on trigger, **`IconChevronDown`**) and the same icon set as the mobile drawer (**`IconUser`**, **`IconClipboardList`**, **`IconHeart`**, **`IconPackage`**, **`IconLogOut`**) on rounded hover rows; logout separated with error styling.
- **Icons (`icons/index.jsx`):** **`IconHome`**, **`IconGrid`**, **`IconSparkles`**, **`IconHelpCircle`** for drawer links; **`IconLogOut`** for account sign-out.

### Added

- **`resources/js/lib/storefrontLanguageOptions.js`:** Single source for storefront locale labels (ca / es / en) used by **Navbar** and **Layout**.

### Fixed

- **Transactional email sender name:** When **`APP_NAME`** was unset or still the framework default, **`MAIL_FROM_NAME="${APP_NAME}"`** (as in **`.env.example`**) resolved to **“Laravel”** in clients’ inboxes. **`config/app.php`** now defaults **`APP_NAME`** to **Serralleria Solidària**, matching **`MAIL_FROM_NAME`** / branding.

- **Icons (`IconUser`, `IconHelpCircle`):** SVG **`d`** arc flags were glued to coordinates (`011-7.5`, `0118`), which broke React’s DOM parser and distorted the profile icon; paths now use explicit separators (`0 1 1 -7.5`, `0 0 1 18`, etc.).

- **Password reset API:** **`POST /api/v1/reset-password`** no longer reads **`password_confirmation`** from **`validated()`** (Laravel omits it even when **`password`** uses **`confirmed`**), which caused an undefined index and HTTP **500**. The confirmation value is taken from the request body.

- **Admin · index column settings:** Sortable column rows use **`items-center`** so the drag handle, checkbox, and label align vertically in **`AdminIndexColumnsFieldset`**.

- **Client verification email:** Laravel routes notification mail to an `email` attribute; storefront clients only have `login_email`, so verification (and password-reset) messages were skipped. **`Client::routeNotificationForMail()`** now returns `login_email`. Registration and **resend verification** set **`MailLocale`** from **`Accept-Language`** like other transactional mail.

### Added

- **Cursor rules:** **`agent-verification-opt-in.mdc`** — unless the user explicitly requests verification, agents **skip** running **`php artisan test`**, **`routes:smoke`**, **`npm run build`**, **`migrate:fresh --seed`** for QA gates; **mandatory** root **`package.json`** patch bump before **`git push`** when tracked files changed (overrides default **testing-verification** / smoke execution). **`AGENTS.md`** and **`docs/agent-cursor-rules.md`** updated.

- **Cursor rules:** **`agent-task-version-bump.mdc`** — mandatory root **`package.json`** patch bump after **each agent-completed task** that commits; **`app-version-cadence.mdc`** / **`commit-changelog-version.mdc`** aligned; **`docs/agent-cursor-rules.md`** inventory updated.

- **Storefront auth:** `clients.email_verified_at` and `remember_token`; `Client` implements email verification and password reset; JSON routes **forgot-password**, **reset-password**, **email/resend**, signed **email/verify/{id}/{hash}**; middleware **`client.verified`** on sensitive storefront APIs; **`GET reports/summary`** with **`auth.client_or_admin`** (shop metrics for admins, scoped metrics for verified clients).
- **FAQ:** `faqs` table, public **`GET /faqs`**, admin **`apiResource`**, storefront FAQ page and admin CRUD (ca / es / en).
- **Delivery note (albarán):** **`GET /orders/{order}/delivery-note`** (same rules as invoice), Blade **`pdf/delivery_note`**, links on order detail and orders list.

- **Storefront / admin navigation:** React routes **`/faq`**, **`/forgot-password`**, **`/reset-password`**, **`/verify-email`**, admin **`/admin/faqs`** (and new/edit); **FAQ** and **forgot password** links in navbar, footer, and login; **register** hint about the verification screen; **login** success line when opening **`/login?verified=1`** after email verification.

### Changed

- **Production ops:** Base URL in server **`.env`** corrected (production deployment).

- **Admin · About (`/admin/about`):** Laia Martín is linked to **GitHub** (**ViperBite03**), same pattern as Yoel Berjaga’s site link.

- **Transactional email addresses:** Registration, login, password reset, and personalized-solution **`POST`** validate **`login_email` / `email`** with **RFC + DNS (MX-capable domain)** via **`ValidationRules::emailDns()`**; clearer validation messages in **ca / es / en**. Does not prove a mailbox exists on third-party hosts. Feature tests use **`@ietf.org`** sample addresses because **`example.com`** / **`example.org`** publish null MX (RFC 7505).

- **Cart · quantity column:** Quantity **`input`** uses **`w-16`** like extra-keys (was **`w-20`**).

- **Cart line · extra keys column:** The **input** is vertically centered in the row; the **€/u** line sits **`absolute`** under the input so it does not shift the centering anchor (inner wrapper height = input only).

- **Admin · shop settings (Inici):** **General** only has **max manual** featured; **max tendència** sits in **Stock baix** / **Sobrestock** blocks without redundant «(stock bajo)» / «(sobrestock)» in labels. New i18n **`admin.settings.section_general`**.

- **Login page:** Primary **Iniciar sesión** / **Log in** submit uses the **brand gradient** (**`from-primary` → `to-secondary`**) and shadow like **verify-email** and the scroll FAB.

- **Auth notification HTML (verify + reset):** **Verify email** and **reset password** mails use the same **branded** **`emails.layouts.transactional`** layout as other shop mail (logo, orange gradient, CTA), with copy in **`lang/*/mail.php`**; **`App\Support\FrontendPasswordResetUrl`** builds the SPA reset link.

- **Forgot password:** **`auth.forgot_sent`** (ca / es / en) is now a short confirmation that a **recovery email was sent**, instead of the conditional “if the email exists…” wording.

- **Register (`RegisterPage`):** Removed the global mandatory-field legend line; required fields remain marked with **`*`** on labels.

- **Verify email page:** Removed the **Home / Inicio** ghost button from **`EmailVerifyPage`**; navigation to **`next`** after verification is unchanged. Primary **resend** control is **centered** in the card.

- **Storefront navbar · language menu:** Replaced the plain **dropdown** with a **card** panel (title, **close** control, **gradient** highlight for the active locale, checkmark), **click-outside** and **Escape** to dismiss; trigger shows **CA/ES/EN** with clearer styling. New **`IconX`**, i18n **`common.language`**.

- **Email verification UX:** Removed **`EmailVerificationBanner`**. Dedicated **`/verify-email`** page (copy, **resend** with cooldown, **poll** **`GET user`**, **`navigate`** to **`next`** when verified); **register** → **`/verify-email?next=/`**, unverified **login** → **`/verify-email?next=…`**; **`AuthContext`** **`login`** / **`register`** now return **`user`** for redirects.

- **Storefront / admin forms:** On failed submit (Zod or API error), the UI scrolls so feedback is visible: **`scrollWindowToTopOnFormError()`** for full-page and drawer forms, **`scrollOpenModalBoxToTop()`** for daisyUI modals (profile address/contact). Shared helpers in **`resources/js/lib/formScroll.js`**; pattern documented in **`.cursor/rules/react-use.mdc`**.

- **Admin · shop settings · index columns:** Visible columns and **column order** are configurable per table (drag-and-drop in settings); list pages render columns in **`orderedVisibleColumnIds`** order. **`AdminIndexColumns::normalize()`** preserves stored order.

- **Scroll to top:** FAB uses **brand gradient** (**`from-primary` → `to-secondary`**), subtle **inset ring**, stronger shadow on hover, and **motion-safe** press feedback (still **`btn-circle`**).

- **App version in SPA:** **`welcome.blade.php`** sets **`window.__LARAVEL_APP_VERSION__`** from **`config('app.version')`**; **`resources/js/config/version.js`** prefers it over Vite **`define`** so admin sidebar / footer match **`package.json`** without restarting the dev server.

- **Admin layout:** Sidebar **`menu`**: first block = Panel + sorted **catalog / ops** links; second block = **Settings**, **Data explorer**, **FAQ**, **About**, **Back to shop** (horizontal rule between).

- **Custom solution (`/custom-solution`):** With an active session, **email**, **phone**, and **address** fields pre-fill from **`GET /api/v1/user`** (primary contact + first saved address); empty fields only so late auth load does not overwrite user typing.

- **API + storefront locale:** `Accept-Language` (ca / es / en) is sent on all **`api`** requests and middleware **`SetApiLocaleFromAcceptLanguage`** sets the app locale so **validation** messages (e.g. postal **regex**) match the UI language. Custom **`lang/*/validation.php`** entries for postal fields; **`CustomSolutionPage`** shows API errors via **`messageFromApiValidationError`** and maps **`fieldErrorsFromApiValidation`** onto inputs (red borders / hints).

- **Admin / personalized solution resolution modal:** Title is a single word (**`resolution_modal_title`**); status field uses **`select-md`**, **`text-base`**, **`max-w-md`**, and **`gap-8`** before the textarea; textarea label **`resolution_modal_text_label`** (*Texto de la resolución* / …).

- **Admin · shop settings:** Toggle and checkbox labels use **`w-full min-w-0`**, **`items-start`**, **`shrink-0`** on controls, and **`min-w-0 flex-1`** on **`label-text`** so long strings wrap on narrow viewports instead of overflowing the card.

- **Admin · About · team:** Simplified to two lines (Yoel Berjaga as link to **ldeluipy.es**, Laia Martín); removed intro and bios; i18n names updated in **ca** / **es** / **en**.

## [0.1.33] - 2026-04-30

### Changed

- **Postal codes (digits only):** Shared **`resources/js/lib/postalInput.js`** (`sanitizePostalCodeDigits`, `coercePostalCodeFieldValue`) used on **CustomSolution**, **Register**, **Checkout**, **Profile** addresses, **client personalized-solution** portal, and **admin personalized-solution edit**. Inputs use **`inputMode="numeric"`**, **`pattern="[0-9]*"`**, and **`autoComplete="postal-code"`** where appropriate.
- **Zod:** **`postalCodeRequired`** / **`postalCodeLoose`** and checkout’s optional installation postal require **1–20 digits**; new i18n **`validation.postal_digits`** (ca / es / en).
- **API:** Laravel validation uses **`regex:/^\d{1,20}$/`** (or **`^\d{0,20}$`** for nullable installation postal when installation is off) on register, personalized solutions, profile addresses, and order checkout.

## [0.1.30] - 2026-04-30

### Added

- **Admin · About (`/admin/about`):** Sidebar entry **About / Quant a / Acerca de** with application version (**`APP_VERSION`**), development team (Luipy56, Laia Martín de la Fuente), technical stack summary (ca / es / en), and the **full repository changelog** loaded dynamically from **`CHANGELOG.md`** via **`GET /api/v1/admin/changelog`** (**`AdminAboutController`**). Markdown rendered in the SPA with **react-markdown**.

### Changed

- **Admin order detail (`AdminOrderShowPage`):** One desktop **table** for both Products and Packs so column widths align; header **`admin.orders.line_name`** (Nom / Nombre / Name); order total uses **`text-end`**; **Llaves iguales** shows **No** when the field does not apply (no blank cells).

- **Vite dev:** `npm run dev` now sets **`LARAVEL_VITE_NO_AUTO_RELOAD=1`** with **cross-env** (Windows-safe), disabling WebSocket HMR, React Fast Refresh, and Laravel plugin full-page refresh; use **`npm run dev:hmr`** for the previous default. Added devDependency **cross-env**; **`vite.config.js`** uses explicit **`hmr: true`** when hot reload is enabled.

- **Admin / personalized solution:** **Send to client** opens a **confirmation dialog** before **`POST …/notify-resolution`** (**`email_client_confirm_*`** i18n).

- **Admin / personalized solution modal:** Removed the duplicate **Send to client** button from the modal footer; it remains on the detail toolbar.

## [0.1.28] - 2026-04-29

### Added

- **Admin layout:** Sidebar subtitle under the shop title shows **Admin** and the app semver (**`admin.sidebar.subtitle`**, same source as the storefront footer: **`APP_VERSION`** / `package.json`).

- **Admin settings · column visibility:** Registry (`config/admin_index_columns.php` + `adminIndexColumnsRegistry.js`) lists **all** list columns per table (IDs, product destacat/tendència, order installation/shipping/timestamps, personalized solution client login email, feature type ID, etc.). Matching `<th>` / `<td>` on admin index pages; new i18n keys under **`admin.common.*`**, **`admin.orders.column_*`**, **`admin.personalized_solutions.client_login_email`**, **`admin.features.feature_name_id`**.

### Changed

- **Cursor rules:** Clarify that **`footer.version`** / **`__APP_VERSION__`** come from root **`package.json`** (nothing auto-bumps per prompt); document **patch semver** on each shippable task before push and **`prod`** merge (**`app-version-cadence.mdc`**, **`commit-changelog-version.mdc`**, **`testing-verification.mdc`**).

- **Admin / personalized solution modal:** Status **select** uses **`select-sm`**, **`max-w-xs`**, and **`min-w-0`** so it does not stretch full modal width; modal title (**`resolution_modal_title`**) includes a **line break** after “o” / “or”; **`h2`** uses **`whitespace-pre-line`**.
- **Admin / personalized solution detail:** Toolbar **`admin.personalized_solutions.email_client_short`** label is **Enviar al cliente / Enviar al client / Send to client**; **`resolution_modal_open`** remains **Resolución / Resolució / Resolution**.
- **Storefront / order detail:** Status timeline no longer lists the synthetic **`current`** step (same label as the **Estado** badge above).
- **Storefront i18n:** **`shop.shipping_flat`** is shortened to **Envío / Enviament / Shipping** (removed flat-rate parenthetical); used on cart, checkout, and order detail totals.
- **Storefront / order detail (`/orders/:id`):** **Estado** and **fecha** are shown in a compact **summary card** (status badge, locale-aware date). Order lines match admin: **Productes** and **Packs** sections (hidden when empty), **totals** in a separate shaded footer; new i18n keys under **`shop.order.*`**.
- **Storefront / custom solution:** Success toast copy (**`shop.custom_solution.success`**) reminds the user to **check email** (ca / es / en).
- **Storefront / navbar:** The **`header-gradient-line`** loading animation tracks **all in-flight `api` (axios) requests**, not only **React Query**, so cart, profile, orders, checkout, etc. show the same bar as the product catalog (respects **`prefers-reduced-motion`**).

## [0.1.25] - 2026-04-28

### Changed

- **Admin order detail:** Order lines are split into **Products** and **Packs** (each block omitted when empty); desktop table and mobile cards reuse the same row layout as before.

- **Admin dashboard:** Filters next to postal code now include **year** (defaults to calendar anchor when “All”; narrows chart to Y vs Y−1) and **month** (optional; one month vs same month prior year). `GET admin/stats/sales-by-period` and `GET admin/stats/top-products` accept `year` and `month` query params; top sellers use the same period when either filter is set. Shared `admin.dashboard.filter_all` for all “All” options.

- **Order invoice (HTML):** `GET /api/v1/orders/{order}/invoice` now uses the same **logo and brand** sources as transactional mail (`MAIL_BRAND_LOGO_URL` / `MAIL_BRAND_DEFAULT_LOGO`, `MAIL_BRAND_DISPLAY_NAME`, optional `MAIL_FOOTER_CONTACT_LINE`), a clearer **header** (reference `ORD-*`, date, status), **bill-to** panel with shipping and optional installation address, line columns for **unit price** and **line amount**, a right-aligned **summary** block, and neutral typography suitable for print.
- **Transactional email:** The personalized-solution **acknowledgement** (`PersonalizedSolutionReceivedMail`) includes a **summary** of the request (problem text, optional phone and address lines, attachment filenames). Very long descriptions are truncated in the email with a note to open the portal for the full text.

### Added

- **Admin settings · list columns:** Visible columns on admin **index** tables (products, categories, clients, variant groups, orders, packs, administrators, personalized solutions, feature types, feature values) are configurable under **Configuration**; preferences persist in **`shop_settings`** (`admin_index_columns`, JSON). **`App\Support\AdminIndexColumns`** and **`GET/PUT admin/settings`** normalize values so unknown column ids never break the UI. React registry: **`config/admin_index_columns.php`** + **`resources/js/config/adminIndexColumnsRegistry.js`** (keep in sync; see **`.cursor/rules/admin-shop-settings.mdc`**).

- **Storefront catalog:** Query param **`packs_only=1`** on **`GET /api/v1/products`** returns **only packs** (same `category_id`, `feature_ids`, and `search` filters as the mixed catalog), SQL-paginated. The product list sidebar includes a **toggle** (“Packs only” / i18n) that sets this param.

- **Admin custom solution detail:** A **modal** (primary **Resolution / quote**) edits **resolution or budget** and **status** without opening the full edit screen; **`PATCH /api/v1/admin/personalized-solutions/{id}/resolution`** saves those fields. A short **Email client** action (toolbar and modal) calls the existing **notify-resolution** endpoint so the mail uses the **currently saved** resolution (tooltip reminds to save first after edits).

- **Admin sidebar:** `GET /api/v1/admin/nav-alerts` exposes whether any **orders** or **custom solutions** need attention (English status codes in DB: e.g. `pending`, `awaiting_payment`, `awaiting_installation_price`, `installation_pending`, installation quote `pending`; solutions `pending_review` or non-empty `improvement_feedback`). The admin layout shows a small **warning** dot on **Orders** and **Custom solutions** when applicable.

- **Transactional email:** If checkout finishes **without** a successful payment in the same request (Stripe redirect, PayPal, etc.), the client receives **`OrderPaymentPendingMail`**. When **`MAIL_ADMIN_NOTIFICATION_ADDRESS`** is set, ops also get **`OrderPaymentPendingAdminMail`**. New installation-quote checkouts also notify that address with **`OrderInstallationQuoteRequestedAdminMail`**. `OrderInstallationQuoteRequested` now carries the resolved mail locale from `Accept-Language`.

- **Checkout (demo / stacks):** Optional **`CHECKOUT_DEMO_SKIP_PAYMENT`** skips payment when set (demo environments without a configured PSP).

### Fixed

- **Events:** `Application::configure()->withEvents()` was scanning `app/Listeners` while the same classes were also registered in `AppServiceProvider`, so each `handle()` ran **twice** (duplicate transactional emails, etc.). Event discovery is disabled in `bootstrap/app.php`; listeners remain the explicit `Event::listen` registrations only.

### Changed

- **Developer docs:** API HTML under **`docs/phpdoc`** uses phpDocumentor’s **`default`** template (modern layout and search UI) instead of legacy **`clean`**; run **`composer phpdoc`** after changing `app/` or `routes/` PHPDoc.

- **Storefront / custom solution:** Removed the optional **“open case / access code”** block and hash scroll on **`/custom-solution`**. Short paths **`/client/personalized-solutions`**, **`/mi-solucion`**, and **`/my-solution`** now redirect to **`/custom-solution`** without a hash. Direct portal access remains **`/client/personalized-solutions/:token`**; removed dead **`resources/js/lib/personalizedSolutionCode.js`**.
- **Transactional email layout:** Default logo is **`public/images/serraller_solidaria_logo_key.png`** (config `mail.brand.default_logo` / `MAIL_BRAND_DEFAULT_LOGO`); optional `MAIL_BRAND_LOGO_URL` still overrides. **Visible** brand from `mail.brand.display_name` (`MAIL_BRAND_DISPLAY_NAME`, default Serralleria Solidària), not `MAIL_FROM_NAME`. Personalized-solution subjects and body use the request mail locale via `trans(..., $locale)`.
- **Personalized solution API:** 8s idempotency for duplicate POST (same IP, email, start of description) to cut double emails; storefront submit uses an in-flight ref on top of the confirmation modal.
- **`.env.example`:** Clarified Gmail SMTP variables (do not leave `MAIL_MAILER` empty) and `MAIL_ADMIN_NOTIFICATION_ADDRESS` for personalized-solution admin alerts.

### Fixed

- **Storefront (custom solution):** Duplicate acknowledgements are mitigated with an in-flight ref on submit, the confirmation modal single-confirm guard, and a short **POST** idempotency window; personalized-solution mail templates no longer add the footer URL or access-code block; subjects are explicitly translation-based for the mail locale.
- **Admin data explorer:** Session statement timeout is applied with MariaDB `max_statement_time`, MySQL 8.0.3+ `max_execution_time`, or skipped on older MySQL, so `POST /api/v1/admin/data-explorer/query` no longer fails with unknown system variable on MariaDB / legacy MySQL. Unsupported-variable errors from `SET SESSION` are ignored as a last resort. Aggregate values on the explorer page use `ca-ES` / `es-ES` number formatting for Catalan vs Spanish UI.

### Added

- **Tests:** **`AdminDataExplorerMysqlTimeoutTest`** locks in MySQL/MariaDB timeout `SET SESSION` resolution.

### Changed

- **Agent pipeline:** archived closed PayPal sandbox CSP/CORS console task (**`CLOSED-20260419-1734-paypal-sandbox-csp-cors-console-errors.md`**) under **`agents/tasks/done/2026/04/19/`**; **log reviewer** latest pass (**2026-04-19T18:13Z**) recorded in **`agents/001-log-reviewer/time-of-last-review.txt`**.

## [0.1.24] - 2026-04-28

### Changed

- **Release:** Patch version bump (`package.json` / `package-lock.json`) to trigger CI/CD rebuild and deploy.

## [0.1.23] - 2026-04-25

### Added

- **Admin shop configuration** (`/admin/settings`): persisted `shop_settings` (low stock / overstock rules with optional product ID blacklists, toggle for new custom solution requests), **recalculate automatic highlights** (`is_trending` on active products from rules), public **`GET /api/v1/shop/public-settings`**, and homepage featured list uses **`is_featured` OR `is_trending`** (no duplicate rows).

## [0.1.22] - 2026-04-25

### Changed

- **Storefront / custom solution (follow-up code):** Input placeholder is a **64‑hex example pattern** instead of the generic “64 characters” wording (ca / es / en).

## [0.1.21] - 2026-04-25

### Changed

- **Storefront / custom solution:** Removed the global **“* Campo obligatorio”** line above the main form (fields keep their own `*` labels).

## [0.1.20] - 2026-04-25

### Changed

- **Storefront / client personalized solution portal:** Removed the **“Solución personalizada”** link to `/custom-solution` from the bottom action row; only the delete request action remains.

## [0.1.19] - 2026-04-25

### Changed

- **Storefront / custom solution (follow-up code):** Lighter block surface (`bg-base-100`, `rounded-box`, `shadow`); lead text shortened; removed secondary hint and optional disclaimer under the code field (ca / es / en).

## [0.1.18] - 2026-04-25

### Changed

- **Storefront / custom solution:** The standalone **“Acceder con código”** page is removed. **`/custom-solution`** has a **discreet** optional block (border, no `alert-info`) to enter the **64‑hex access code** only; copy does not push URLs. Navigation uses [`resources/js/lib/personalizedSolutionCode.js`](resources/js/lib/personalizedSolutionCode.js). **Navbar / drawer / footer** links to the removed page are gone. **`/client/personalized-solutions`**, **`/mi-solucion`**, and **`/my-solution`** **redirect** to **`/custom-solution#custom-solution-followup`**; **`/client/personalized-solutions/:token`** (portal) is unchanged.

## [0.1.17] - 2026-04-25

### Added

- **Storefront / personalized solution access:** Page **`/client/personalized-solutions`** to paste a **64‑character code** or full portal URL (access page, later folded into 0.1.18). Links from **navbar**, **drawer**, **footer**, and a callout on **`/custom-solution`**. Short redirects **`/mi-solucion`** and **`/my-solution`**.

## [0.1.16] - 2026-04-25

### Fixed

- **Storefront / product detail (`/products/:id`):** The product page uses **`@tanstack/react-query`** (same as the catalog) for fetch state, so a **generic error** no longer flashes while `GET /api/v1/products/{id}` is still in flight (e.g. first paint, remount, or **React Strict Mode** when the aborted request’s `finally` had cleared loading). While pending: spinner and **Back** link; error text only on real failure or missing product.

## [0.1.15] - 2026-04-25

### Added

- **i18n (English):** Third language **`en`** for the React storefront and admin: `resources/js/locales/en.json`, `lang/en.json`, and `lang/en/mail.php` for server-side strings and emails. `config('app.available_locales')` is `['ca', 'es', 'en']`; the navbar and admin header add **English**; `MailLocale`, `GET` invoice HTML (`locale` query and `Accept-Language`), and Stripe Checkout `locale` accept English. `scripts/build_react_en_locale.py` can rebuild `en.json` from `es.json` (optional `deep-translator` in a venv). Developer note: `docs/email-notifications.md` and **`.cursor/rules/i18n.mdc`** list all three UI locales.

## [0.1.14] - 2026-04-25

### Fixed

- **Catalog / `GET /api/v1/products`:** Multiple `feature_ids` for the same characteristic (e.g. two brands) now use **OR**; different characteristics still combine with **AND**. Packs in mixed catalog use the same grouping.

### Added

- **Tests:** **`ProductCatalogFeatureFilterTest`** for same-characteristic OR and cross-characteristic AND on the product list API.

## [0.1.13] - 2026-04-24

### Fixed

- **App version:** Storefront and admin now use the same version as root **`package.json`**: Laravel **`config('app.version')`** reads that file at bootstrap (with optional **`APP_VERSION`** override); Vite injects **`__APP_VERSION__`** so **`resources/js/config/version.js`** no longer drifts from releases. Documented in **`.env.example`**.

### Changed

- **Agent pipeline:** closed GitHub [#22](https://github.com/Luipy56/laravel-ecommerce/issues/22) task archived as **`agents/tasks/done/2026/04/24/CLOSED-20260424-1602-version-not-displayed-correctly.md`**; removed **`agents/tasks/FEAT-20260424-1602-version-not-displayed-correctly.md`**.

## [0.1.12] - 2026-04-19

### Fixed

- **SQLite / Artisan:** In non-`production` environments, the app now creates the on-disk database file (and parent directory) when `DB_DATABASE` is a file path that does not exist yet, avoiding `Database file at path […] does not exist` on first `artisan` / web boot (e.g. `DB_DATABASE=/tmp/…` overrides). Documented in **`README.md`**.

### Changed

- **PayPal:** Checkout/pay payloads include **`paypal_mode`** (`sandbox`/`live`) next to **`client_id`** so the SPA matches Smart Buttons loader context with **`PAYPAL_MODE`** / REST hosts; **`PayPalInlineButtons`** documents the shared SDK URL and keys script elements by mode. **`docs/CONFIGURACION_PAGOS_CORREO.md`** CSP/CORS section ties **`bootstrap/app.php`** (no app CSP), REST vs SDK behaviour, and GitHub [#14](https://github.com/Luipy56/laravel-ecommerce/issues/14) / [#19](https://github.com/Luipy56/laravel-ecommerce/issues/19).

### Added

- **Tests:** **`SqliteDatabaseBootstrapTest`**; **`PayPalPaymentTest`** / **`CheckoutPaymentConfigTest`** extended for **`paypal_mode`** in payment config.

## [0.1.11] - 2026-04-19

### Added

- **Personalized solution client portal (token access without login):** `public_token` on **`personalized_solutions`**; public API **`/api/v1/public/personalized-solutions/{token}`** (read, update contact/address, opt-out, request improvements); storefront route **`/client/personalized-solutions/:token`** (`ClientPersonalizedSolutionPage`); **`PublicPersonalizedSolutionController`**; feature test **`PublicPersonalizedSolutionPortalTest`**.
- **Email:** Shared Blade layout under **`resources/views/emails/layouts/`**; customer **`PersonalizedSolutionResolvedMail`**; admin **`PersonalizedSolutionImprovementRequestedAdminMail`**; **POST** **`/api/v1/admin/personalized-solutions/{id}/notify-resolution`** to resend resolution. Order and installation-related customer templates updated to the shared layout.
- **Admin / model:** Improvement feedback fields (`iterations_count`, `improvement_feedback`, `improvement_feedback_at`); admin personalized solution show surfaces portal URL, status, and resolution actions.

### Changed

- **Custom solution** submit flow, **order** integration, **admin** personalized-solution edit/show, **lang** (ca/es, including `mail.php`), **`docs/email-notifications.md`**, **`.env.example`**, **`config/mail.php`**, and **`trash/diagramZero.dbml`** aligned with the portal and notification behaviour; **`PersonalizedSolutionSeeder`** updates.
- **Agent pipeline:** archived closed tasks under **`agents/tasks/done/2026/04/19/`** (replacing superseded **`agents/tasks/`** entries).

## [0.1.10] - 2026-04-19

### Added

- **Admin:** Data explorer for allowlisted tables — schema, filtered query with pagination, CSV export, and aggregates (**`AdminDataExplorerService`**, **`AdminDataExplorerController`**, **`config/admin_data_explorer.php`**); routes **`/api/v1/admin/data-explorer/*`** (throttled); React **`AdminDataExplorerPage`** and admin nav link; **`AdminDataExplorerTest`**; smoke list includes **`GET /api/v1/admin/data-explorer/schema`** in **`AdminUserJourneyTest`**.
- **Installation pricing:** Automatic tiered installation fees from merchandise subtotal when installation is requested; above **€1000** merchandise the flow awaits a **manual quote** (**`Order::INSTALLATION_MERCHANDISE_AUTOMATIC_MAX_EUR`**, **`Order::automaticInstallationFeeFromMerchandiseSubtotal()`**). Cart API adds **`installation_quote_required`** and **`installation_fee_eur`**; checkout sets **`installation_price`** / **`installation_status`** when priced. **`OrderInstallationPricingTest`**; **`CustomerTransactionalEmailTest`** covers automatic tier (no quote mail, payment confirmed).

### Changed

- **Checkout / cart:** Payment block and validation when installation is **priced** vs **awaiting a custom quote**; summary includes installation fee and estimated total; **`checkoutFormSchema`** takes installation options; Catalan/Spanish strings; **`CartContext`** and **`CartPage`** updated for installation metadata; add-line response includes cart id and **`installation_requested`**.
- Agent log reviewer: latest pass appended to **`agents/001-log-reviewer/time-of-last-review.txt`** (2026-04-19T16:22Z).

## [0.1.9] - 2026-04-11

### Fixed

- **Checkout:** Payment method selector and submit wait for `GET /api/v1/payments/config` so only **enabled** methods appear (no flash of card+PayPal before config loads). PHPUnit clears `PAYMENTS_CHECKOUT_METHODS` from the developer `.env` so tests do not inherit a `paypal`-only whitelist.
- **Docs:** README and `docs/CONFIGURACION_PAGOS_CORREO.md` troubleshooting when only PayPal shows despite Stripe keys (`PAYMENTS_CHECKOUT_METHODS` whitelist).

### Added

- **`CheckoutPaymentConfigTest`:** asserts `data.methods.card` and `data.methods.paypal` are both true when both providers are configured and whitelisted.

## [0.1.8] - 2026-04-11

### Changed

- **PayPal (hosted redirect):** PayPal `approval_url` opens in a **new tab** so the storefront tab stays open; if the browser blocks the popup, a warning and a user-triggered link appear on checkout and order pay (`shop.payment.paypal_popup_blocked`, `shop.payment.paypal_open_link` in ca/es). Inline Smart Buttons are unchanged.
- **PayPal:** REST `createOrder` sends storefront **`return_url`** and **`cancel_url`** for hosted approval; cancelled or incomplete flows show explicit warnings (inline `onCancel`, return/cancel query handling); after opening approval in a new tab the client navigates to **order detail** with a short hint toast; the **orders list** shows a payment-due badge for payable unpaid orders. `PayPalPaymentTest` asserts these URLs in the create-order payload.
- Agent pipeline: archived closed PayPal tasks (`agents/tasks/done/2026/04/11/CLOSED-20260411-2000-checkout-paypal-open-new-tab-not-same-page.md`, `agents/tasks/done/2026/04/11/CLOSED-20260411-2015-paypal-cancel-failure-cart-retry.md`).
- Agent log reviewer: latest pass appended to **`agents/001-log-reviewer/time-of-last-review.txt`** (2026-04-11T19:43Z).

## [0.1.7] - 2026-04-11

### Changed

- **Order detail:** Removed the blue simulated-payment development notice (`checkout.payment.simulated_mode_notice`) from the pay-again section; the key remains for checkout copy where needed.
- **Order detail:** Pending-payment notice no longer mentions PayPal explicitly (`shop.order.awaiting_payment_notice` in `ca` / `es`).
- **Storefront / Admin:** Unified global app toasts (`ToastProvider`): fixed **top-end** placement below the main navigation (with offsets on admin routes); a single stack for cart “added”, custom-solution submit success, admin success, and `emitAppToast` from non-React code. Success styling uses brand orange (`.alert-app-success`) instead of semantic green. Removed standalone `CartAddedToast`; `AdminToastProvider` delegates to `ToastContext`; `CartContext` triggers feedback via `emitAppToast`.
- **Profile:** Inline “saved” confirmation uses `alert-app-success` for consistency with the global success tone.
- Agent pipeline: archived closed unified app notifications task (`agents/tasks/done/2026/04/11/CLOSED-20260411-1800-unified-app-notifications-top-right-orange-success.md`).

### Removed

- **Storefront:** `PayPalUserEducation` (large blue `alert-info` blocks) removed from checkout and order pay; related i18n keys removed. Short `checkout.payment.paypal_help` next to PayPal buttons is unchanged.

## [0.1.6] - 2026-04-11

### Changed

- **PayPal checkout:** New order status **`awaiting_payment`** until the server captures the payment; then the order moves to **`pending`** as before. Customer invoice download and the orders list invoice link require a successful payment. Catalan and Spanish copy on the order detail page when payment is still pending.
- **Checkout:** Payment section no longer uses large blue `alert-info` banners; simulated mode and credential hints use muted small text. **`PAYMENTS_CHECKOUT_METHODS`** is documented in **`config/payments.php`**, **`.env.example`**, and **`docs/CONFIGURACION_PAGOS_CORREO.md`** (empty = card + PayPal; `paypal`-only hides Stripe card even when `STRIPE_*` are set).
- Agent pipeline: archived closed checkout payment UI task and PayPal defer-until-captured task (`agents/tasks/done/2026/04/11/CLOSED-20260411-1900-checkout-remove-info-alerts-stripe-methods.md`, `agents/tasks/done/2026/04/11/CLOSED-20260411-1901-paypal-defer-order-until-payment-captured.md`).
- Agent log reviewer: latest pass appended to **`agents/001-log-reviewer/time-of-last-review.txt`** (2026-04-11T18:44Z).

## [0.1.5] - 2026-04-11

### Added

- **Storefront:** Customer purchased products (**`/purchases`**): authenticated **`GET /api/v1/purchases`** with pagination and optional **`date_from`** / **`date_to`** filters; rows link to product or pack detail and to the originating order; user menu entry alongside Orders (GitHub **#9**).
- **Tests:** `PurchasedProductsTest`; `ProductCatalogIndexPaginationTest` asserts paginated mixed catalog responses for infinite-scroll clients.

### Fixed

- **Storefront:** Rapid catalog search no longer shows a misleading “could not connect” toast when React Query aborts a superseded `GET /api/v1/products` request (axios cancellation is no longer treated as a network failure in `resources/js/api.js`).

### Changed

- **Payments:** Checkout uses **Stripe Checkout** (hosted redirect) for card/wallets/Bizum (configurable `STRIPE_CHECKOUT_PAYMENT_METHOD_TYPES`); PayPal exposes **`approval_url`** when the REST order includes an approve link (redirect before Smart Buttons). Stripe webhooks handle **`checkout.session.completed`** with idempotency (`stripe_webhook_events` table); Redsys/Revolut removed from storefront and public webhook routes. `PAYMENTS_CHECKOUT_METHODS` accepts only `card` and `paypal`.
- **Storefront:** Product catalog (`/products`, `/categories/:id/products`) uses **infinite scroll** (incremental `page` loads via Intersection Observer) instead of prev/next pagination; legacy `?page=` query params are ignored/stripped.
- Agent pipeline: archived closed Laravel search service PostgreSQL `pg_trgm` task (`agents/tasks/done/2026/03/30/CLOSED-20260330-1825-laravel-search-service-postgresql-trgm.md`).
- Agent pipeline: archived closed Elasticsearch Scout mapping / queue sync task and catalog search API task (Elasticsearch primary, PostgreSQL fallback) (`agents/tasks/done/2026/03/30/CLOSED-20260330-1835-elasticsearch-scout-mapping-queue-sync.md`, `agents/tasks/done/2026/03/30/CLOSED-20260330-1845-search-api-elasticsearch-primary-postgresql-fallback.md`).
- Agent pipeline: archived closed customer purchased products view task (`agents/tasks/done/2026/04/11/CLOSED-20260411-1617-customer-purchased-products-view.md`).
- Agent log reviewer: latest pass appended to **`agents/001-log-reviewer/time-of-last-review.txt`** (2026-04-11T16:57Z).

## [0.1.4] - 2026-03-31

### Added

- **Search operator tooling:** Artisan **`products:reindex-elasticsearch`** (flush / recreate index / import with optional `--chunk` and `--queued`; skips safely when Scout is not on Elasticsearch). **`products:rebuild-search-text`** gains **`--stale`** and **`--chunk`**. **`SearchDemoProductSeeder`** adds deterministic `SEARCH-DEMO-*` products for manual search checks after **`migrate:fresh --seed`**.
- **Tests:** `ReindexElasticsearchProductsCommandTest`, PostgreSQL **`idx_products_search_text_trgm`** presence check, and stale rebuild coverage in **`ProductSearchTextTest`** (catalog search fallback remains covered in **`ProductCatalogSearchApiTest`**).
- **Search synonyms:** `config/search_synonyms.php` drives token expansion in `ProductSearchService` (PostgreSQL / SQLite paths) and merges an Elasticsearch `synonym_graph` + `product_synonym` analyzer into the products index definition when groups are non-empty. **`config/search_locales.php`** documents future multilingual index strategies without schema changes.

### Changed

- **Storefront:** Navbar catalog search updates the URL after **300 ms** debounce while typing; preserves **`category_id`** and **`feature_id`** filters on **`/products`** and **`/categories/:slug/products`**. Submit runs navigation immediately (clears pending debounce).
- Agent pipeline: PostgreSQL extensions / search-text GIN task tracking renamed from **`UNTESTED`** to **`WIP`** (`agents/tasks/WIP-20260330-1815-postgresql-extensions-search-text-gin.md`).
- Agent pipeline: archived closed Scout **`EngineManager`** boot binding task (**`CLOSED-20260331-0943-scout-enginemanager-binding-resolutionexception.md`**) under **`agents/tasks/done/2026/03/31/`**.
- Agent pipeline: closed storefront navbar debounced search task (**`agents/tasks/done/2026/03/31/CLOSED-20260331-1200-storefront-searchbar-debounced-live-update.md`**).
- Agent log reviewer: latest pass appended to **`agents/001-log-reviewer/time-of-last-review.txt`** (2026-03-31T10:03Z).

## [0.1.3] - 2026-03-30

### Added

- Product catalog **`search_text`** (normalized name, code, description) with PostgreSQL **`pg_trgm` GIN** index on `products.search_text`; on PostgreSQL the baseline migration enables **`pg_trgm`**, **`citext`**, and **`unaccent`**, and uses **`citext`** for `clients.login_email` and `password_reset_tokens.email`.
- **`App\Services\ProductSearchTextRebuildService`**, contract **`RebuildsProductSearchText`**, and Artisan **`products:rebuild-search-text`** to rebuild `search_text` in bulk.
- **Catalog search** over HTTP: **`GET /api/v1/products/search`** (validated query and limit; **Elasticsearch** via Scout when configured, **PostgreSQL** `ILIKE` plus `pg_trgm` word similarity / similarity when on `pgsql`, token-wise `LIKE` on other drivers) with **`throttle:60,1`**; tuning via **`config/product_search.php`**.
- **Laravel Scout** with optional **Elasticsearch** for `Product`: custom **`App\Scout\ElasticsearchEngine`** using **`elasticsearch/elasticsearch`** (Scout 11–compatible), completion-oriented mapping for future autocomplete, queued **`MakeSearchable`** / **`RemoveFromSearch`** when **`SCOUT_QUEUE=true`**, default **`SCOUT_DRIVER=null`** for CI and environments without a cluster. See **`docs/elasticsearch.md`**.
- **Documentation:** **`docs/postgresql.md`** (PostgreSQL setup, `pdo_pgsql`, SSL, extensions, search); Elasticsearch notes in **`docs/elasticsearch.md`**.
- **Tests:** product search text, catalog search API, PostgreSQL search service, Scout indexing, optional live Elasticsearch integration (**`ES_TEST_HOST`**), and Scout mapping unit coverage.
- Agent task files under **`agents/tasks/`** for search/PostgreSQL/Elasticsearch work items and a closed **`db:show`** connectivity task archive.

### Changed

- **`.env.example`:** commented PostgreSQL and MySQL connectivity guidance (**`DB_SSLMODE`**, **`127.0.0.1`** vs **`localhost`**, Docker hostnames), plus Scout and Elasticsearch variables (**`ES_TEST_HOST`** for integration tests).
- **`README.md`:** PDO extension requirements per database driver, PostgreSQL recommendation, connectivity troubleshooting, link to **`docs/postgresql.md`**.
- **`config/database.php`:** PostgreSQL schema search path and SSL mode from environment.
- **`AppServiceProvider`:** bindings for catalog search and product search-text rebuild abstractions.
- **`Product` model:** `search_text` in **`$fillable`**, Scout **`Searchable`**, and search-text normalization helpers.
- **`ProductController`:** catalog search action wired to the search service contract.
- **`ProductSeeder`:** populates **`search_text`** for seeded products.
- **`phpunit.xml`:** default **`ES_TEST_HOST`** for optional Elasticsearch feature tests.
- **`routes/api.php`:** **`throttle:60,1`** on **`products/search`**.
- **`trash/diagramZero.dbml`:** schema notes aligned with search-related columns and PostgreSQL indexes.
- Agent log reviewer: latest pass appended to **`agents/001-log-reviewer/time-of-last-review.txt`** (2026-03-30T10:12Z).

### Fixed

- **`CustomerTransactionalEmailTest`:** set **`payments.checkout_method_keys`** in simulated Bizum scenarios so checkout payment config matches test expectations.

## [0.1.2] - 2026-03-29

### Added

- `scripts/gh-bootstrap-agent-labels.sh`: idempotent `gh` helper to create GitHub labels used by the multi-agent workflow (`agent:planned`, `agent:wip`, `agent:testing`, `production-urgent`).

### Changed

- PayPal storefront: SDK script URL uses `intent=capture` and `commit=true`; checkout copy (ca/es) and `docs/CONFIGURACION_PAGOS_CORREO.md` clarify popup/overlay vs full-page redirect and that server capture implies PayPal-side approval.
- Agent pipeline (GitHub #2 smoke): removed queue pickup `agents/tasks/UNTESTED-20260327-1614-test.md`; updated archived `agents/tasks/done/2026/03/27/CLOSED-20260327-1614-test.md` with tester report; added `agents/tasks/done/2026/03/27/CLOSED-20260327-1614-test-hello-world-coder-artifact.md` for verification traceability.
- Agent pipeline: closed PayPal sandbox E2E verification task (`agents/tasks/UNTESTED-20260327-1401-paypal-checkout-sandbox-e2e.md` → `agents/tasks/done/2026/03/27/CLOSED-20260327-1401-paypal-checkout-sandbox-e2e.md` with tester report); `agents/001-log-reviewer/time-of-last-review.txt` updated.
- Agent pipeline: archived PayPal buyer-approval UI task (`agents/tasks/CLOSED-20260327-1745-paypal-approval-ui-popup-vs-redirect.md` → `agents/tasks/done/2026/03/27/CLOSED-20260327-1745-paypal-approval-ui-popup-vs-redirect.md`).
- Agent log reviewer: latest pass appended to `agents/001-log-reviewer/time-of-last-review.txt` (2026-03-27T18:14Z).
- Agent pipeline: Stripe order-pay task tracking moved to `agents/tasks/WIP-20260329-2114-stripe-not-configured-order-pay.md` (coder + tester notes).

### Fixed

- Order pay / Stripe: when card checkout is started without valid Stripe keys, respond with **422** and `code: payment_method_not_configured` (translated message) instead of treating it as an application failure; `PaymentProviderNotConfiguredException` is not reported to the log; `GET /api/v1/payments/config` availability aligns with the same credential rules as checkout start (`dontReport` in `bootstrap/app.php`).

## [0.1.1] - 2026-03-27

### Added

- Multi-agent workflow documentation and tooling (`AGENTS.md`, `agents/`, `docs/agent-loop.md`, `docs/agent-cursor-rules.md`, `scripts/git-sync-agent-branch.sh`).
- Cursor rules for commit/changelog/version workflow and git integration branch policy (`.cursor/rules/commit-changelog-version.mdc`, `.cursor/rules/git-agent-branch-workflow.mdc`).
- PayPal sandbox E2E operator checklist in `docs/CONFIGURACION_PAGOS_CORREO.md`.
- Feature test for PayPal-only checkout payments config (`CheckoutPaymentConfigTest`).

### Changed

- Default multi-agent integration branch is **`agentdevelop`** (`AGENT_GIT_BRANCH` overrides). Sync script and docs updated accordingly.
- **`laravel-ecommerce-agent-loop.sh`:** invoke **`cursor-agent`** with **`--print`** and the prompt file contents (current CLI; `-p` is `--print`, not a path).
- **`.cursor/rules/auth.mdc`:** cross-link to testing verification for unauthenticated `api/*` behaviour.

### Removed

- Obsolete agent task file `agents/tasks/UNTESTED-20260327-1542-paypal-authorizedjson-stdclass-typeerror.md`.
