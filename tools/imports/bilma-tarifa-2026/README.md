# Bilma tarifa 2026 — bulk import prep

Source Excel: `Tarifa_Seguridad_Bilma_21_P.V.P._2026-01.08.26.xlsx` (sheet `TARIFA BILMA 21`).

## Artifacts

- `mapped-products.csv` — 351 product rows, ready for Artisan
- `MAPPING-REPORT.md` — field map, category inference, open decisions
- `summary.json` — counts

## Import command

Dry-run (default, **no DB writes**):

```bash
php artisan products:import-bilma-tarifa
```

Optional filters:

```bash
php artisan products:import-bilma-tarifa --brand=BILMA --limit=20
```

Persist only after operator approval:

```bash
php artisan products:import-bilma-tarifa --execute
```

Prefer **stage** before prod.
