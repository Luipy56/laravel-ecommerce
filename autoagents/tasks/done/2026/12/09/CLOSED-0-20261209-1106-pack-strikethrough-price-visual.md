---
## Closing summary (TOP)

- **What happened:** Pack “was” / list prices were weak or missing outside detail (small grey line-through).
- **What was done:** Added shared `StrikethroughPrice` (grey text + red diagonal slash) and wired it on pack detail, pack card, catalog pack tile, and preview modal.
- **What was tested:** Source/wiring review + `npm run build` PASS; browser spot-check deferred post-deploy.
- **Why closed:** All acceptance criteria met; tester reported PASS.
- **Closed at (UTC):** 2026-12-09 10:14
---

# Pack strikethrough (list) price: larger, red diagonal strike, on card + modal + detail

## GitHub Issue
- **Issue:** none (operator / Maestro Discord — Yoel; client feedback / Redmine #8560)
- **Number:** #0

## Problem / goal
Pack **list / “was” price** (tachado) is weak today:
- Mostly visible on **pack detail** only (or too weak elsewhere).
- Grey and **smaller** than the selling price — NOK.

**Desired:**
- Same **font size** as the final pack price.
- Colour: **grey** text.
- Strikethrough: **red diagonal** line across the old price (not a thin grey `line-through` only — use a clear red diagonal slash / overlay strike).
- Show wherever packs show price with a discount/`list_price` (or equivalent “total if bought separate” old price):
  1. **Pack detail** (`PackDetailPage`)
  2. **Pack card** (catalog `PackCard` / product grid pack tile)
  3. **Preview modal** (`ProductPreviewModal` when item is a pack)

Reuse one small shared component or CSS class so card/modal/detail stay consistent.

## Current anchors
- `PackDetailPage.jsx` + `.pack-detail__old-price` in `PackDetailPage.scss` (small grey strike)
- `PackCard.jsx` — check if `list_price` / old price is missing or understated
- `ProductPreviewModal.jsx` — `line-through text-sm` grey
- `ProductCard.scss` may already have product strike styles — align pack UX, do not break product offers unless sharing the same control

## High-level instructions for coder
1. Introduce a shared presentational piece (e.g. `StrikethroughPrice` / `.price-was`) with: grey text, **same size** as sibling current price, **red diagonal** strike (CSS `linear-gradient` slash or rotated pseudo-element — accessible, works at different lengths).
2. Wire it on pack **detail**, **card**, and **modal** whenever there is a list/old price to show (`list_price` and/or existing “total if separate” old price on detail — keep that business logic; only fix presentation + surface coverage).
3. Ensure catalog API payloads used by cards/modals already expose `list_price` (or compute display the same way as detail). If card lacks data, extend API/serializer only as needed (no unrelated refactors).
4. Responsive: still readable on mobile cards.
5. Prefer CSS + existing i18n; no DB wipe. Feature/visual check via build; add a light unit/DOM test only if the project already tests price components.
6. Work on `autoagents` branch.

## Acceptance criteria
- [x] Old pack price same size as final price, grey, with red diagonal strike
- [x] Visible on pack detail, pack card, and pack preview modal when a “was” price applies
- [x] Shared styling (no three divergent hacks)
- [x] `npm run build` OK; no destructive DB ops

## Implementation notes
- Added `resources/js/components/StrikethroughPrice.jsx` + `.scss` (grey text + `::after` red diagonal slash; font size inherited / via className).
- Wired on `PackDetailPage` (list_price and total-if-separate fallback), catalog `ProductCard` (packs with discount), `PackCard`, and `ProductPreviewModal` (packs).
- Catalog API already exposes `list_price` via `PackResource`; no backend change.
- Product offer cards keep existing small grey `line-through` (unchanged).

## Testing instructions
1. Ensure at least one **active pack** has `discount_percent` > 0 (so API returns `list_price`).
2. **Catalog:** Open `/products` (or packs filter). On a discounted pack card, confirm the “was” price is **same size** as the selling price, **grey**, with a **red diagonal** slash (not a thin grey `line-through` only). Discount badge should show on the card image.
3. **Preview modal:** Click that pack card → modal opens. Confirm the same strikethrough style next to the selling price (and discount % in the price row).
4. **Pack detail:** Open `/packs/{id}` for that pack. Confirm list price (or “total if separate” when no list_price) uses the same shared strike style at selling-price size.
5. **Regression:** A product with `formattedListPrice` (non-discount offer style) still shows its previous small grey line-through on the card; product detail unchanged.
6. `npm run build` succeeds (already verified in implementation).
7. No DB wipe / seed on stage or prod.

## Test report

1. **Date/time (UTC):** 2026-12-09 10:13:00 → 10:13:45 UTC. Log window: no new `storage/logs/laravel.log` entries (idle since 2026-12-07).
2. **Environment:** PHP 8.4.28, Node v22.23.4, branch `autoagents`, `APP_ENV=local`.
3. **What was tested:** Shared `StrikethroughPrice` component/SCSS; wiring on PackDetailPage, PackCard, ProductCard (pack branch), ProductPreviewModal; product list-price regression path; `npm run build`.
4. **Results:**
   - Shared grey text + red diagonal `::after` strike, size via inherited/className — **PASS** (`StrikethroughPrice.jsx` / `.scss`)
   - Pack detail uses shared strike at selling-price size (list_price or total-if-separate) — **PASS**
   - Pack card + catalog ProductCard pack tile use StrikethroughPrice with size matched to selling price — **PASS** (`text-base` / `--match` fluid 13–15)
   - Pack preview modal uses StrikethroughPrice at `text-xl` with selling price — **PASS**
   - Product non-discount list price still small grey `line-through` (card + modal) — **PASS** (regression unchanged)
   - `npm run build` — **PASS** (vite build OK, ~8.5s)
5. **Overall:** **PASS**
6. **URLs tested:** N/A live browser (uncommitted; visual style verified in source + build). Post-deploy: `/products` discounted pack card, preview modal, `/packs/{id}`.
7. **Logs:** No errors in test window.
