#!/usr/bin/env python3
"""Rebuild mapped-products.csv from the Bilma tarifa XLSX (no DB writes)."""

from __future__ import annotations

import argparse
import csv
import re
from pathlib import Path

try:
    import openpyxl
except ImportError as exc:  # pragma: no cover
    raise SystemExit("Install python3-openpyxl first") from exc


def infer_category(desc: str) -> str:
    # Order matters. Minimum set + kits + copias-llaves.
    # "Cierre ... (cabezal + base)" must not become bases.
    if re.search(r"\bCopia\b", desc, re.I):
        return "copias-llaves"
    if re.search(r"\bLlave\b", desc, re.I):
        return "llaves"
    if re.search(r"\bKIT\b", desc, re.I):
        return "kits"
    if re.search(r"\bAcc\.?\b", desc, re.I):
        return "accesorios"
    if re.search(r"\bExtracci[oó]n\b", desc, re.I):
        return "servicios"
    if re.search(r"\bCierre\b", desc, re.I):
        return "cierres"
    if re.search(r"\bCabezal\b", desc, re.I):
        return "cabezales"
    if re.search(r"\bBase\b", desc, re.I):
        return "bases"
    if re.search(r"\bCil\.?\b|\bCilindr|\bBomb[ií]n", desc, re.I):
        return "cilindros"
    if re.search(r"\bEscudo\b|\bProtector\b", desc, re.I):
        return "escudo"
    if re.search(r"\bCerrojo\b|\bCerradura\b", desc, re.I):
        return "segundo-cerrojo"
    return "sin-clasificar"


def make_name(desc: str, max_len: int = 80) -> str:
    text = re.sub(r"^BILMA\s+", "", desc.strip(), flags=re.I)
    text = re.sub(r"\s+", " ", text).strip()
    if len(text) <= max_len:
        return text
    return text[:max_len].rsplit(" ", 1)[0].rstrip(".,;: ")


def brand_of(desc: str) -> str:
    upper = desc.strip().upper()
    if upper.startswith("TOY"):
        return "TOY"
    if upper.startswith("CASAS"):
        return "CASAS"
    if upper.startswith("BILMA"):
        return "BILMA"
    if "TOY" in upper:
        return "TOY"
    if "CASAS" in upper:
        return "CASAS"
    if "BILMA" in upper:
        return "BILMA"
    return ""


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("xlsx", type=Path)
    parser.add_argument(
        "-o",
        "--output",
        type=Path,
        default=Path(__file__).with_name("mapped-products.csv"),
    )
    args = parser.parse_args()

    wb = openpyxl.load_workbook(args.xlsx, data_only=True)
    ws = wb.active
    rows: list[dict[str, object]] = []
    for row_idx in range(3, ws.max_row + 1):
        articulo = ws.cell(row_idx, 1).value
        descripcion = ws.cell(row_idx, 2).value
        pvp_ex = ws.cell(row_idx, 3).value
        pvp_inc = ws.cell(row_idx, 4).value
        desc = str(descripcion).strip() if descripcion is not None else ""
        if articulo is None and not desc:
            continue
        if articulo is None or desc == "" or not isinstance(pvp_inc, (int, float)):
            continue
        if isinstance(articulo, float) and articulo == int(articulo):
            code = str(int(articulo))
        else:
            code = str(articulo).strip()
        rows.append(
            {
                "excel_row": row_idx,
                "code": code,
                "name": make_name(desc),
                "description": desc,
                "locale": "ca",
                "category_code": infer_category(desc),
                "price": f"{round(float(pvp_inc), 2):.2f}",
                "price_ex_vat": (
                    f"{round(float(pvp_ex), 2):.2f}"
                    if isinstance(pvp_ex, (int, float))
                    else ""
                ),
                "brand": brand_of(desc),
                "is_installed": "1" if re.search(r"\bInstalado\b", desc, re.I) else "0",
                "stock": "0",
                "is_active": "1",
                "source": "bilma-tarifa-2026-01-08",
            }
        )

    fields = [
        "excel_row",
        "code",
        "name",
        "description",
        "locale",
        "category_code",
        "price",
        "price_ex_vat",
        "brand",
        "is_installed",
        "stock",
        "is_active",
        "source",
    ]
    args.output.parent.mkdir(parents=True, exist_ok=True)
    with args.output.open("w", newline="", encoding="utf-8") as handle:
        writer = csv.DictWriter(handle, fieldnames=fields)
        writer.writeheader()
        writer.writerows(rows)
    print(f"Wrote {len(rows)} rows → {args.output}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
