#!/usr/bin/env python3
"""Rakit template.html + assets/*.svg menjadi satu file mandiri: cetakpro-mockup.html

Pemakaian:  python3 build.py
"""
import base64
import pathlib

root = pathlib.Path(__file__).resolve().parent
assets = {
    "hero": "hero.svg",
    "kartu": "p-kartu-nama.svg",
    "banner": "p-banner.svg",
    "brosur": "p-brosur.svg",
    "stiker": "p-stiker.svg",
    "kaos": "p-kaos.svg",
    "mug": "p-mug.svg",
    "box": "p-box.svg",
    "poster": "p-poster.svg",
}

html = (root / "template.html").read_text(encoding="utf-8")
for key, name in assets.items():
    data = base64.b64encode((root / "assets" / name).read_bytes()).decode()
    html = html.replace(f"@@{key}@@", "data:image/svg+xml;base64," + data)

left = html.count("@@")
if left:
    raise SystemExit(f"Masih ada {left} placeholder gambar yang belum terisi")

out = root / "cetakpro-mockup.html"
out.write_text(html, encoding="utf-8")
print(f"OK: {out.name} ({len(html):,} byte)")
