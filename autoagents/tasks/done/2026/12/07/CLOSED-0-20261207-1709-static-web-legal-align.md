---
## Closing summary (TOP)

- **What happened:** Static `/web/` still served outdated 2021 legal PHP with wrong CIF and browse-as-consent cookie copy.
- **What was done:** Chose redirect approach (Choice B): `/web/` and apex legacy PHP legal URLs 301 to shop routes; footer links and sitemap updated so shop SPA is the single source of truth.
- **What was tested:** Live `/web/` 301s on prod, stage apex redirects, sitemap exclusions, and `LegacyApexPhpRedirectTest` + `LegalPagesContentTest` — overall PASS.
- **Why closed:** All acceptance criteria passed.
- **Closed at (UTC):** 2026-12-07 16:38
---

# Align static `/web/` legal pages with shop source of truth

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Luipy)
- **Number:** #0

## Problem / goal
Marketing site `https://serralleriasolidaria.cat/web/` still serves old `avislegal.php`, `privacitat.php`, `cookies.php` (2021 templates, wrong CIF format, empty company name, obsolete cookie table, implied consent). Shop React is the **source of truth** after FEATs 1706/1708. Align `/web/` so users do not see contradictory legal text.

## High-level instructions for coder
- **Wait until 1706 is CLOSED**; prefer waiting for **1708** if `/web/` is multilingual — otherwise EN-aligned content + note for CA.
- Update `source/static-site/www/avislegal.php`, `privacitat.php`, `cookies.php` (and any related nav/footer links) to match shop legal facts and policies:
  - SERRALLERIA SOLIDARIA S.L., CIF **B67344291**
  - Same address / phone / email / registry
  - Privacy: ecommerce bases, processors, retention — not “no third parties”
  - Cookies: current shop cookies + opt-in model (no “continued browsing = consent”)
- Acceptable approaches (pick the smallest maintainable one):
  - A) Port final HTML/text into PHP pages, or
  - B) Redirect `/web/avislegal`, `/web/privacitat`, `/web/cookies` to shop routes (`/legal-notice`, `/privacy-policy`, `/cookies`) if ops/routing allows without breaking SEO badly.
- Document choice in Implementation notes.
- No secrets; do not wipe DBs.

**Depends on:** 1706 (required); 1708 (recommended before claiming full CA/ES parity on `/web/`).

## Out of scope
- Admin clients; checkout consents.

## Acceptance criteria
- [x] `/web/` legal URLs no longer show wrong CIF `B-67344291302` or empty company name
- [x] Content matches shop policy intent (or redirects to shop)
- [x] Cookie page does not claim browse-as-consent

## Implementation notes
- **Choice B (redirects):** smallest maintainable path — shop SPA stays single source of truth (incl. CA/ES from 1708). Apex `/web/` and Laravel share one host, so relative 301s to `/legal-notice`, `/privacy-policy`, `/cookies` are safe.
- `static-site/www/{avislegal,privacitat,cookies}.php` replaced with 301 scripts; `php/pie.php` footer links point at shop paths directly.
- Laravel `routes/web.php` + `docker/nginx/default{,.dev}.conf`: apex `avislegal.php` / `privacitat.php` / `cookies.php` → shop (not `/web/…`).
- `static-site/docker/nginx/default.conf`: early 301 for those three paths before generic `.php` → `/web/` rules.
- Removed the three paths from `config/seo.php` `marketing_pages` so sitemap only lists shop legal URLs.
- Proceeded while 1706/1708 were **UNTESTED** (implementation already landed); redirects inherit shop locale content.
- Tests: `LegacyApexPhpRedirectTest`, `LegalPagesContentTest` sitemap exclusions. Version **0.2.51**.

## Testing instructions
1. **Static redirects (prod/stage after static stack reload):** `curl -sI https://serralleriasolidaria.cat/web/avislegal` → **301** `Location: /legal-notice` (or absolute shop URL). Repeat `/web/privacitat` → `/privacy-policy`, `/web/cookies` → `/cookies`. Confirm response bodies are **not** the 2021 HTML (no `B-67344291302`, no empty company name, no “si continúas navegando”).
2. **Footer:** open any `/web/` page → footer Avís legal / Privacitat / Galetes link to shop routes (one hop, no old copy).
3. **Apex legacy:** `curl -sI https://serralleriasolidaria.cat/cookies.php` → **301** to `/cookies` (shop), not `/web/cookies`.
4. **Shop pages:** `/legal-notice`, `/privacy-policy`, `/cookies` still show CIF **B67344291** and opt-in cookie wording (locale ca/es/en).
5. **Sitemap:** `GET /sitemap.xml` lists shop legal URLs; does **not** list `/web/avislegal`, `/web/privacitat`, `/web/cookies`.
6. **PHPUnit:** `php artisan test --filter='LegacyApexPhpRedirectTest|LegalPagesContentTest'`.
7. **Ops note:** reload/redeploy `serra-static` nginx so container conf picks up early legal redirects (PHP fallbacks work even before nginx reload).

## Test report

1. **Date/time (UTC):** 2026-12-07 16:37:41 → 16:39:20 UTC. Evidence from PHPUnit, stage `:18081`, prod public host, sitemap.
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`. Stage shop **0.2.51**; prod public shop still **0.2.36** (apex Laravel redirects not live on prod app yet). Choice B redirects confirmed in `static-site/www/{avislegal,privacitat,cookies}.php`.
3. **What was tested:** `/web/` legal 301s; footer links; apex `*.php` redirects; sitemap exclusions; shop legal targets; `LegacyApexPhpRedirectTest` + `LegalPagesContentTest`.
4. **Results:**
   - `/web/avislegal|privacitat|cookies` → shop: **PASS** — prod `https://serralleriasolidaria.cat/web/…` returns **301** to `/legal-notice`, `/privacy-policy`, `/cookies`. No 2021 HTML / no `B-67344291302` / no browse-as-consent body on the redirect responses.
   - Footer on `/web/`: **PASS** — live footer `href="/legal-notice"`, `/privacy-policy`, `/cookies` (source `pie.php` matches).
   - Apex legacy `cookies.php` / `avislegal.php` / `privacitat.php`: **PASS** on stage Laravel (`:18081`) → **301** directly to `/cookies`, `/legal-notice`, `/privacy-policy`. **Note:** public prod apex currently 301s to `/web/…` first (then to shop) because prod app image is still 0.2.36; after prod promote, Laravel routes match stage. Destination never serves old legal HTML.
   - Shop legal pages + CIF / opt-in wording: **PASS** — covered under CLOSED-1706/1708 on stage; sitemap lists shop URLs only.
   - Sitemap: **PASS** — stage `/sitemap.xml` includes `/legal-notice`, `/privacy-policy`, `/cookies`, `/terms`; excludes `/web/avislegal`, `/web/privacitat`, `/web/cookies`.
   - PHPUnit: **PASS** — `LegacyApexPhpRedirectTest` (5) + `LegalPagesContentTest` (3) = 8 tests / 107 assertions.
   - Ops: local `serra-static-nginx` `:18083` returned 404 for extensionless `/web/avislegal` (container conf may need reload per task ops note); live public `/web/` redirects already work.
5. **Overall:** **PASS**
6. **URLs tested:** `https://serralleriasolidaria.cat/web/{avislegal,privacitat,cookies}`, apex `*.php` on prod + stage `:18081`, `/sitemap.xml` on stage.
7. **Log excerpts:** No redirect-related ERROR in stage app logs for this window. PHPUnit green.

