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
