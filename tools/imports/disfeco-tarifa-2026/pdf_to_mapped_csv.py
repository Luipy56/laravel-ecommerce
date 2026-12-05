#!/usr/bin/env python3
"""Parse DISFECO Excel→PDF tarifa into mapped-products.csv (no DB writes)."""
from __future__ import annotations

import argparse
import csv
import json
import re
import unicodedata
from pathlib import Path

from pypdf import PdfReader

PRICE_RE = re.compile(
    r"^(?P<code>\S+)\s+(?P<name>.+?)\s+(?P<price>\d{1,3}(?:\.\d{3})*,\d{2}|\d+[.,]\d{2})\s*$"
)


def parse_price(raw: str) -> float:
    s = raw.strip()
    if "," in s:
        s = s.replace(".", "").replace(",", ".")
    return round(float(s), 2)


def slug_cat(label: str) -> str:
    text = unicodedata.normalize("NFKD", label)
    text = "".join(c for c in text if not unicodedata.combining(c)).lower()
    text = re.sub(r"[^a-z0-9]+", "-", text).strip("-")
    return text[:50] or "sin-clasificar"


def is_category_line(line: str) -> bool:
    if PRICE_RE.match(line):
        return False
    if " " not in line and len(line) <= 30 and re.fullmatch(r"[A-Za-z0-9/&\.-]+", line):
        if re.search(r"\d", line) and len(line) >= 6:
            return line.isupper() and len(line) < 12
        return True
    if (
        line.upper() == line
        and 1 < len(line.split()) <= 6
        and len(line) <= 50
        and not re.search(r"\d+[.,]\d{2}", line)
    ):
        return True
    return False


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument("pdf", type=Path)
    ap.add_argument("-o", "--output", type=Path, default=Path(__file__).with_name("mapped-products.csv"))
    args = ap.parse_args()

    reader = PdfReader(str(args.pdf))
    current_cat, current_label = "sin-clasificar", "SIN CLASIFICAR"
    rows: list[dict[str, object]] = []
    skipped: list[dict[str, object]] = []
    cat_order: list[tuple[str, str]] = []
    seen: set[str] = set()

    for page_idx, page in enumerate(reader.pages):
        for raw in (page.extract_text() or "").splitlines():
            line = raw.strip()
            if not line:
                continue
            if is_category_line(line):
                current_label = line
                current_cat = slug_cat(line)
                if current_cat not in seen:
                    seen.add(current_cat)
                    cat_order.append((current_cat, current_label))
                continue
            match = PRICE_RE.match(line)
            if not match:
                skipped.append({"page": page_idx + 1, "line": line})
                continue
            name = re.sub(r"\s+", " ", match.group("name")).strip()
            name = re.sub(r"\*{3}PVP\*{3}", "", name)
            name = re.sub(r"\s+", " ", name).strip()
            price = parse_price(match.group("price"))
            rows.append(
                {
                    "pdf_page": page_idx + 1,
                    "code": match.group("code"),
                    "name": name[:120],
                    "description": name,
                    "locale": "ca",
                    "category_code": current_cat,
                    "category_label": current_label,
                    "price": f"{price:.2f}",
                    "price_zero": "1" if price == 0 else "0",
                    "stock": "0",
                    "is_active": "0" if price == 0 else "1",
                    "source": "disfeco-tarifa-2026-08-06",
                }
            )

    fields = list(rows[0].keys()) if rows else []
    args.output.parent.mkdir(parents=True, exist_ok=True)
    with args.output.open("w", newline="", encoding="utf-8") as fh:
        writer = csv.DictWriter(fh, fieldnames=fields)
        writer.writeheader()
        writer.writerows(rows)

    summary = {
        "mapped": len(rows),
        "skipped": skipped,
        "categories": {c: sum(1 for r in rows if r["category_code"] == c) for c, _ in cat_order},
    }
    args.output.with_name("summary.json").write_text(
        json.dumps(summary, indent=2, ensure_ascii=False) + "\n", encoding="utf-8"
    )
    print(f"Wrote {len(rows)} rows → {args.output} (skipped={len(skipped)})")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
