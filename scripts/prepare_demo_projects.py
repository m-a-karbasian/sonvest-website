"""Hypothetical case-study images: preserve the supplied originals and build optimized 16:9 WebP heroes.

    python scripts/prepare_demo_projects.py [--from DIR] [--root DIR]

--root is the project folder (default: this script's parent folder). The originals named in
data/demo-projects/cases.json are copied from --from (default: 1/up) into media/demo-projects/originals/ when
they are not there yet; existing originals are never overwritten. Each hero is center-cropped to 16:9 (the
supplied images are 1672x941, so less than one pixel row is removed), resized to 1600px wide without upscaling
and saved as WebP below 300 KB where quality permits. WordPress builds the responsive sizes (768, 1024, 1536)
on import. The image entries in cases.json (dimensions, SHA-256) are then rewritten; nothing else changes.
A missing image stops the script: another case's image is never substituted.
"""
import argparse
import hashlib
import io
import json
import shutil
import sys
from pathlib import Path

from PIL import Image

TARGET_W = 1600
MAX_BYTES = 300 * 1024


def sha256(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def crop_16_9(im):
    w, h = im.size
    if w * 9 > h * 16:  # too wide
        nw = round(h * 16 / 9)
        left = (w - nw) // 2
        return im.crop((left, 0, left + nw, h))
    nh = round(w * 9 / 16)
    top = (h - nh) // 2
    return im.crop((0, top, w, top + nh))


def build(original, target):
    im = Image.open(original).convert('RGB')
    im = crop_16_9(im)
    w = min(TARGET_W, im.width)  # never upscale
    im = im.resize((w, round(w * 9 / 16)), Image.LANCZOS) if w != im.width else im
    for quality in (82, 78, 74, 70):
        buf = io.BytesIO()
        im.save(buf, 'WEBP', quality=quality, method=6)
        if buf.tell() <= MAX_BYTES:
            break
    target.write_bytes(buf.getvalue())
    return im.size, quality


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--root', type=Path, default=Path(__file__).resolve().parent.parent)
    ap.add_argument('--from', dest='src', type=Path, help='folder with the supplied original images (default: 1/up)')
    args = ap.parse_args()
    root = args.root.resolve()
    src_dir = args.src or root / '1' / 'up'
    cases_path = root / 'data' / 'demo-projects' / 'cases.json'
    data = json.loads(cases_path.read_text(encoding='utf-8'))
    (root / 'media' / 'demo-projects' / 'originals').mkdir(parents=True, exist_ok=True)

    missing = []
    for c in data['cases']:
        dest = root / c['image']['original']
        if not dest.is_file():
            src = src_dir / dest.name
            if src.is_file():
                shutil.copy2(src, dest)
            else:
                missing.append(f"{c['key']}: {dest.name} (looked in {src_dir})")
    if missing:
        sys.exit('Missing supplied images (nothing was changed in cases.json):\n  ' + '\n  '.join(missing))

    hashes = set()
    for c in data['cases']:
        img = c['image']
        original = root / img['original']
        target = root / img['file']
        if target.stem != c['key']:
            sys.exit(f"Image file name must match the case key: {c['key']} -> {img['file']}")
        (w, h), quality = build(original, target)
        digest = sha256(target)
        if digest in hashes:
            sys.exit('Duplicate image: ' + c['key'])
        hashes.add(digest)
        img.update({
            'original_sha256': sha256(original),
            'width': w,
            'height': h,
            'mime_type': 'image/webp',
            'sha256': digest,
        })
        print(f"{c['key']}: {w}x{h}, quality {quality}, {target.stat().st_size // 1024} KB")

    cases_path.write_text(json.dumps(data, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
    print('Updated', cases_path.relative_to(root))


if __name__ == '__main__':
    main()
