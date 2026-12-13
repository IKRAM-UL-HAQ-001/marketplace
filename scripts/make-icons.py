#!/usr/bin/env python3
"""Regenerate the PWA / favicon artwork in public/icons from the brand colours.

    python3 scripts/make-icons.py [--bg "#B5173B"] [--fg "#F5EEE2"]

Needs Pillow. Run it again after changing the brand colours or the mark.
"""
import argparse, math, os
from PIL import Image, ImageDraw

def star_points(cx, cy, R):
    r = R * 0.7654
    pts = []
    for k in range(16):
        rad = R if k % 2 == 0 else r
        a = math.radians(-90 + k * 22.5)
        pts.append((cx + rad * math.cos(a), cy + rad * math.sin(a)))
    return pts

def render(size, bg, fg, maskable=False, rounded=True):
    scale = 4
    s = size * scale
    img = Image.new("RGBA", (s, s), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    if maskable:
        d.rectangle([0, 0, s, s], fill=bg)          # full bleed; the OS applies its own mask
        R = s * 0.30                                  # keep the mark inside the 80% safe zone
    else:
        d.rounded_rectangle([0, 0, s - 1, s - 1], radius=s * (0.22 if rounded else 0), fill=bg)
        R = s * 0.36
    cx = cy = s / 2
    d.polygon(star_points(cx, cy, R), fill=fg)
    hole = R * 0.24
    d.ellipse([cx - hole, cy - hole, cx + hole, cy + hole], fill=bg)
    return img.resize((size, size), Image.LANCZOS)

ap = argparse.ArgumentParser()
ap.add_argument("--bg", default="#B5173B")
ap.add_argument("--fg", default="#F5EEE2")
args = ap.parse_args()

out = os.path.join(os.path.dirname(__file__), "..", "public", "icons")
os.makedirs(out, exist_ok=True)
for size in (192, 512):
    render(size, args.bg, args.fg).save(os.path.join(out, f"icon-{size}.png"))
    render(size, args.bg, args.fg, maskable=True).save(os.path.join(out, f"icon-maskable-{size}.png"))
render(180, args.bg, args.fg, maskable=True).save(os.path.join(out, "apple-touch-icon.png"))
render(48, args.bg, args.fg).save(os.path.join(out, "..", "favicon.ico"), sizes=[(48, 48), (32, 32), (16, 16)])
print("icons written to", os.path.abspath(out))
