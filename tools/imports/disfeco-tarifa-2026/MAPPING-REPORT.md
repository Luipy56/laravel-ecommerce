# DISFECO tarifa 2026 — locked decisions

## Decisions
1. Price = **IVA incluido** → `products.price`
2. Categories = **PDF section headers** (create as needed)
3. Zero-price rows = import as **`is_active=0`**
4. Target = **stage first** (always)

## Parse
- Source: TARIFA_DISFECO_06-08-2026.pdf (75 pages)
- Mapped: 4080 products, 48 categories, 46 inactive zeros, 0 unparsed
- Locale: ca only
- Command: `products:import-bilma-tarifa --csv=tools/imports/disfeco-tarifa-2026/mapped-products.csv`
