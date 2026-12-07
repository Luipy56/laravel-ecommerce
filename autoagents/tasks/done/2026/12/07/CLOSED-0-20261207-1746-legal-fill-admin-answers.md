---
## Closing summary (TOP)

- **What happened:** Legal pack still had `[POR ESPECIFICAR]` for DPO, withdrawal/returns, and warranty after FEATs 1706–1709; operator answers were available to fill them.
- **What was done:** Filled DPO (Sandra Gobeaux / Grupo Data / email), statutory 14-day withdrawal, return-shipping split, and 2-year guarantee in en/ca/es locales, terms seed files, additive upsert migration, and GDPR docs; left extended “seal” warranty as `[POR ESPECIFICAR]`; version 0.2.53.
- **What was tested:** Migrate upsert, locale/terms/docs checks, LegalPagesContentTest (3/3, 107 assertions), and `npm run build` all **PASS**; live SPA shell N/A (MissingAppKeyException on local serve).
- **Why closed:** All acceptance criteria passed; overall test report PASS.
- **Closed at (UTC):** 2026-12-07 16:56
---

# Fill legal `[POR ESPECIFICAR]` from client admin answers


## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Luipy)
- **Number:** #0

## Problem / goal
Legal pack FEATs **1706–1709** are CLOSED but still show **`[POR ESPECIFICAR]`** for DPO, withdrawal/returns, and warranty. The shop operator answered. Replace placeholders in **en + ca + es** (privacy i18n, terms in `shop_settings` / seeder / additive migration, `docs/gdpr-compliance.md`, and static `/web/` if those strings were copied).

Update `LegalPagesContentTest` so it no longer requires `[POR ESPECIFICAR]` for fields that are now filled; keep the marker only where still unknown (see below).

## Confirmed answers (use these)

### 1 — DPO
- **Yes.** Data Protection Officer / contact for data protection matters:
  - **Name:** Sandra Gobeaux
  - **Role:** Directora Territorial Catalunya i Balears
  - **Organisation:** Grupo Data
  - **Email:** `sandra.gobeaux@grupodata.es` (confirmed by operator)
- Do **not** leave DPO email as `[POR ESPECIFICAR]`. Optional org site if useful: Grupo Data (`grupodata.es`) — do not invent other personal URLs.

### 2 — Withdrawal (14 days)
- Client: *“Según la legalidad vigente.”*
- Write Terms of Sale / privacy as: consumers have the **statutory right of withdrawal for distance contracts under Spanish/EU law currently in force** (typically **14 calendar days** from delivery for most goods).
- State that **exceptions under applicable law** apply (e.g. goods made to the consumer’s specifications / clearly personalised — personalized solutions / bespoke work), without inventing a longer custom policy.

### 3 — Who pays return shipping + refund timing
- **Shipping on return:**
  - If the return is due to **our error** (wrong/defective/damaged item, our mistake) → **SERRALLERIA SOLIDARIA S.L. pays** return shipping.
  - If the return is due to the **customer’s decision / customer’s fault** (change of mind, wrong order by customer, etc.) → **customer pays** return shipping.
- **Refund delay:** client did not give a number → state refund within the **period required by applicable law** (commonly **14 days** from the day the trader is informed of withdrawal / receives the goods, as applicable). Do not invent a shorter shop-only deadline. If you must mark anything: only a short note that operational SLA may be refined later — prefer the legal wording above over another `[POR ESPECIFICAR]`.

### 4 — Warranty
- Client states commercial/conformity messaging as **2 years**, and that **extended warranty (e.g. “seal” up to 5 years) is under discussion / not decided**.
- In Terms of Sale:
  - Document **legal conformity guarantee as presented by the seller: 2 years** from delivery (wording must not invent a 3-year promise if the client insists on 2).
  - Add a clear line that a **possible commercial extended warranty (up to 5 years via product “seal”)** is **`[POR ESPECIFICAR]`** / not yet offered until the shop publishes the seal programme.
- Do **not** implement product “seal” features in code — text only.

## High-level instructions for coder
- Replace DPO / withdrawal / returns / warranty placeholders in:
  - `resources/js/locales/{en,ca,es}.json` (privacy + any legal_notice keys)
  - `terms_en` / `terms_ca` / `terms_es` (additive migration upsert and/or seeder source of truth — same pattern as 1706/1708)
  - `docs/gdpr-compliance.md`
  - static `/web/` legal PHP if they still say `[POR ESPECIFICAR]` for these topics
- Keep identity: **SERRALLERIA SOLIDARIA S.L.**, CIF **B67344291**.
- EN/CA/ES in **this same FEAT** (small fill-in; no separate translate task).
- Tests: adjust `LegalPagesContentTest` (and any terms assertions) for new strings; assert DPO name **Sandra Gobeaux** / **Grupo Data**; assert return-shipping split (our error vs customer); assert no stale blank DPO-only `[POR ESPECIFICAR]` where name should appear.
- No destructive DB commands; work on `autoagents` branch.

## Still `[POR ESPECIFICAR]` after this FEAT
- Extended “seal” **5-year** commercial warranty programme details (not live yet)
- DPO phone (only if you would otherwise invent one — omit phone)

## Acceptance criteria
- [x] Privacy shows Sandra Gobeaux / Grupo Data / role / **sandra.gobeaux@grupodata.es**
- [x] Terms: statutory withdrawal per applicable law (14 days); return shipping split as above; refund per law
- [x] Terms: 2-year guarantee wording + extended seal left as pending / `[POR ESPECIFICAR]`
- [x] ca + es + en updated; tests updated; no prod DB wipe
- [x] Tests assert DPO email present; no `[POR ESPECIFICAR]` on DPO email field

## Implementation notes (coder)
- Updated `privacy.s1_dpo_value` in `en`/`ca`/`es` locale JSON.
- Rewrote sections 2, 7, and 8 in `database/data/legal/terms_{en,ca,es}.txt` (seeder source of truth).
- Additive migration `2026_12_07_174600_upsert_shop_terms_of_sale_filled_admin_answers` upserts all three terms keys on long-lived DBs.
- `docs/gdpr-compliance.md` DPO line filled; `/web/` has no remaining `[POR ESPECIFICAR]` copies (SPA is source of truth after FEAT-1709).
- Version **0.2.53**.

## Testing instructions
1. **Migrate (stage/prod-safe):** `php artisan migrate` — confirms `shop_settings` `terms_en` / `terms_ca` / `terms_es` include statutory 14-day withdrawal, return-shipping split (Seller error vs Customer), refund per applicable law, **2 years** guarantee, and remaining `[POR ESPECIFICAR]` only on the extended “seal” warranty line; CIF **B67344291** unchanged.
2. **Privacy SPA:** open `/privacy-policy` in **en**, **ca**, and **es** — DPO row shows **Sandra Gobeaux**, **Grupo Data**, **Directora Territorial Catalunya i Balears**, and **sandra.gobeaux@grupodata.es** (not `[POR ESPECIFICAR]`).
3. **Terms SPA:** open `/terms` in en/ca/es — withdrawal + return-shipping + 2-year guarantee wording present; seal/extended warranty still marked `[POR ESPECIFICAR]`.
4. **Docs:** `docs/gdpr-compliance.md` DPO line matches the above (no invented phone).
5. **PHPUnit:** `php artisan test --filter=LegalPagesContentTest` (3 tests).
6. **Optional build:** `npm run build` if verifying embedded app version **0.2.53** in footer after this patch bump.

## Test report

1. **Date/time (UTC) and log window:** 2026-12-07 16:55:29 UTC → 16:56:12 UTC. Log window inspected in `storage/logs/laravel.log`.
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, `APP_ENV=local`, package version **0.2.53**.
3. **What was tested:** Additive migrate upsert of terms; locale DPO strings (en/ca/es); terms seed files + post-migrate `shop_settings`; `docs/gdpr-compliance.md`; `LegalPagesContentTest` (3); `npm run build` + bundle embeds; attempted live SPA shell (blocked by missing `APP_KEY` on artisan serve — not a product defect).
4. **Results:**
   - Migrate `2026_12_07_174600_upsert_shop_terms_of_sale_filled_admin_answers` → **PASS** (`DONE` 16.83ms). Post-migrate EN/CA/ES terms: 14-day withdrawal, seller/customer return-shipping split, 2-year guarantee, seal `[POR ESPECIFICAR]`, CIF `B67344291` all present.
   - Privacy locales en/ca/es `privacy.s1_dpo_value` → **PASS** — Sandra Gobeaux · Directora Territorial Catalunya i Balears · Grupo Data · sandra.gobeaux@grupodata.es; no `[POR ESPECIFICAR]` in locale JSON.
   - Terms source files en/ca/es → **PASS** — statutory withdrawal, return-shipping split, refund per law, 2 years / 2 anys / 2 años, extended seal still `[POR ESPECIFICAR]`.
   - `docs/gdpr-compliance.md` → **PASS** — DPO line matches; phone marked not published.
   - `php artisan test --filter=LegalPagesContentTest` → **PASS** — 3 tests, 107 assertions.
   - `npm run build` → **PASS** — built `e-commerce@0.2.53`; bundle contains `Sandra Gobeaux`, `sandra.gobeaux@grupodata.es`, and `0.2.53`.
   - Live `/privacy-policy` + `/terms` browser → **N/A / environment** — `php artisan serve` returned `MissingAppKeyException` (log); verified via locales + seeded DB terms + production build assets instead.
5. **Overall: PASS**
6. **URLs tested:** N/A (SPA shell not reachable under local artisan serve without APP_KEY). Content verified from source of truth + DB after migrate + built assets.
7. **Log excerpts:** During the window, `laravel.log` only showed `MissingAppKeyException` from the attempted `artisan serve` SPA check — unrelated to the legal fill change. No application errors from migrate or PHPUnit.
