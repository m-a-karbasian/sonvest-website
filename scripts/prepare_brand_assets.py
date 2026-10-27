"""Prepare web versions of the SONVEST brand assets.

Originals in brand/ are never modified. Outputs go to
src/themes/solarhub-theme/assets/brand/ (logos, icons) and .../assets/fonts/ (Manrope woff2).

Usage: python scripts/prepare_brand_assets.py [brand_dir] [theme_dir] [manrope_ttf]
       (defaults: brand/ and src/themes/solarhub-theme/ in this project)
"""
import sys
from pathlib import Path

import numpy as np
from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
BRAND = Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / "brand"
THEME = Path(sys.argv[2]) if len(sys.argv) > 2 else ROOT / "src" / "themes" / "solarhub-theme"
OUT = THEME / "assets" / "brand"
OUT.mkdir(parents=True, exist_ok=True)

NOISE = 0.10  # alpha below this is treated as background noise from the source render


def load(name):
    return np.asarray(Image.open(BRAND / name).convert("RGB")).astype(np.float64)


def bg_color(img):
    """Median of the four 20px corner patches: the flat background of the source image."""
    p = 20
    corners = np.concatenate([img[:p, :p], img[:p, -p:], img[-p:, :p], img[-p:, -p:]]).reshape(-1, 3)
    return np.median(corners, axis=0)


def color_to_alpha(img, bg):
    """GIMP-style colour-to-alpha: the minimal alpha that explains each pixel over `bg`,
    then un-premultiply so anti-aliased edges keep the true ink colour."""
    # Denominators are floored: with a 254 background, a stray 255 pixel must not read as solid ink.
    hi = np.where(img > bg, (img - bg) / np.maximum(255 - bg, 48), 0)
    lo = np.where(img < bg, (bg - img) / np.maximum(bg, 48), 0)
    a = np.clip(np.maximum(hi, lo).max(axis=2), 0, 1)
    a = np.clip((a - NOISE) / (1 - NOISE), 0, 1)  # drop render noise in the flat background
    safe = np.maximum(a, 1e-6)[..., None]
    rgb = np.clip((img - bg * (1 - safe)) / safe, 0, 255)
    return rgb, a


def solid(rgb, a, color):
    """Recolour ink to an exact palette value; keep the computed alpha for smooth edges."""
    out = np.empty_like(rgb)
    out[:] = color
    return out, a


def trim(rgb, a, pad_ratio=0.02):
    ys, xs = np.where(a > 0.02)
    y0, y1, x0, x1 = ys.min(), ys.max() + 1, xs.min(), xs.max() + 1
    pad = int(round(max(y1 - y0, x1 - x0) * pad_ratio))
    h, w = a.shape
    y0, x0 = max(0, y0 - pad), max(0, x0 - pad)
    y1, x1 = min(h, y1 + pad), min(w, x1 + pad)
    return rgb[y0:y1, x0:x1], a[y0:y1, x0:x1]


def to_image(rgb, a):
    data = np.dstack([rgb, a[..., None] * 255]).round().astype(np.uint8)
    return Image.fromarray(data)


def save_png(im, name, height=None, width=None):
    if height:
        im = im.resize((round(im.width * height / im.height), height), Image.LANCZOS)
    elif width:
        im = im.resize((width, round(im.height * width / im.width)), Image.LANCZOS)
    path = OUT / name
    im.save(path, optimize=True)
    print(f"{name}: {im.width}x{im.height}, {path.stat().st_size // 1024} KB")
    return im


def hex_rgb(h):
    return np.array([int(h[i:i + 2], 16) for i in (1, 3, 5)], dtype=np.float64)


# --- Full logos -------------------------------------------------------------
img = load("01-primary-logo.png")
rgb, a = color_to_alpha(img, bg_color(img))
logo = to_image(*trim(rgb, a))
save_png(logo, "sonvest-logo.png", height=360)

img = load("02-monochrome-logo.png")
rgb, a = color_to_alpha(img, bg_color(img))
rgb, a = solid(rgb, a, hex_rgb("#103F3A"))
save_png(to_image(*trim(rgb, a)), "sonvest-logo-mono.png", height=320)

img = load("03-white-logo.png")
rgb, a = color_to_alpha(img, bg_color(img))
rgb, a = solid(rgb, a, hex_rgb("#FFFFFF"))
save_png(to_image(*trim(rgb, a)), "sonvest-logo-white.png", height=360)

# --- Icon: keep the teal tile (and the white S inside it), remove only the outer background.
img = load("04-icon.png")
bg = bg_color(img)
near_bg = np.abs(img - bg).max(axis=2) < 60
outside = np.zeros_like(near_bg)
outside[0, :] = outside[-1, :] = outside[:, 0] = outside[:, -1] = True
outside &= near_bg
while True:  # flood fill from the border through background-coloured pixels
    grown = outside.copy()
    grown[1:] |= outside[:-1]; grown[:-1] |= outside[1:]
    grown[:, 1:] |= outside[:, :-1]; grown[:, :-1] |= outside[:, 1:]
    grown &= near_bg
    if (grown == outside).all():
        break
    outside = grown
# Anti-aliased rim: a 3px band next to the outside region gets colour-to-alpha.
band = outside.copy()
for _ in range(3):
    b = band.copy()
    b[1:] |= band[:-1]; b[:-1] |= band[1:]; b[:, 1:] |= band[:, :-1]; b[:, :-1] |= band[:, 1:]
    band = b
rgb_ca, a_ca = color_to_alpha(img, bg)
rgb = np.where(band[..., None] & ~outside[..., None], rgb_ca, img)
a = np.where(outside, 0.0, np.where(band, a_ca, 1.0))
rgb, a = trim(rgb, a, pad_ratio=0)
icon = to_image(rgb, a)
side = max(icon.size)
sq = Image.new("RGBA", (side, side), (0, 0, 0, 0))
sq.paste(icon, ((side - icon.width) // 2, (side - icon.height) // 2))
for size in (512, 192, 32):
    im = sq.resize((size, size), Image.LANCZOS)
    if size > 32:  # three-colour artwork: a 64-colour palette removes render noise without visible loss
        im = im.quantize(colors=64, method=Image.FASTOCTREE)
    save_png(im, f"sonvest-icon-{size}.png")
# iOS fills transparency with black, so the touch icon sits on the warm off-white background.
touch = Image.new("RGBA", (180, 180), (247, 248, 242, 255))
small = sq.resize((152, 152), Image.LANCZOS)
touch.alpha_composite(small, (14, 14))
touch.convert("RGB").save(OUT / "sonvest-apple-touch-icon.png", optimize=True)
print("sonvest-apple-touch-icon.png: 180x180")
sq.save(OUT / "favicon.ico", sizes=[(16, 16), (32, 32), (48, 48)])
print("favicon.ico: 16/32/48")

# --- Manrope woff2 ----------------------------------------------------------------
if len(sys.argv) > 3:
    from fontTools.ttLib import TTFont

    font = TTFont(sys.argv[3])
    font.flavor = "woff2"
    dest = THEME / "assets" / "fonts" / "Manrope[wght].woff2"
    font.save(dest)
    print(f"{dest.name}: {dest.stat().st_size // 1024} KB")
