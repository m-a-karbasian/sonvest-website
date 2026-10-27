"""Keyboard focus walk on the home page (real Tab key events) plus WCAG contrast for palette pairs.

Usage: python tests/verify_focus_contrast.py [out_dir]   (default tests/output/focus)   (needs websocket-client; reuses verify_site.CDP)
"""
import base64
import json
import subprocess
import sys
import tempfile
import time
import urllib.request
from pathlib import Path

# Reuse the CDP client and settings from verify_site.py without running its main().
src =(Path(__file__).parent / "verify_site.py").read_text(encoding="utf-8").replace("\nmain()\n", "\n")
vs = {}
exec(compile(src, "verify_site", "exec"), vs)
OUT = Path(sys.argv[1]) if len(sys.argv) > 1 else vs["OUTPUT"] / "focus"
OUT.mkdir(parents=True, exist_ok=True)


def lum(h):
    c = [int(h[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    c = [x / 12.92 if x <= 0.03928 else ((x + 0.055) / 1.055) ** 2.4 for x in c]
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]


def ratio(a, b):
    la, lb = sorted((lum(a), lum(b)), reverse=True)
    return (la + 0.05) / (lb + 0.05)


PAIRS = [
    ("body text charcoal on off-white", "#172B29", "#F7F8F2", 4.5),
    ("headings/links teal on off-white", "#103F3A", "#F7F8F2", 4.5),
    ("teal on pale sage", "#103F3A", "#DCE8DE", 4.5),
    ("muted text on off-white", "#4A5E5A", "#F7F8F2", 4.5),
    ("muted text on white card", "#4A5E5A", "#FFFFFF", 4.5),
    ("neutral text on pale sage", "#3D504C", "#DCE8DE", 4.5),
    ("teal text on amber button", "#103F3A", "#FFB627", 4.5),
    ("teal text on amber hover", "#103F3A", "#E9A00F", 4.5),
    ("teal text on amber active", "#103F3A", "#DE9600", 4.5),
    ("white on teal (hero/footer)", "#FFFFFF", "#103F3A", 4.5),
    ("off-white on teal", "#F7F8F2", "#103F3A", 4.5),
    ("footer secondary text on teal", "#C9DACE", "#103F3A", 4.5),
    ("hero caption on teal", "#A9C2B6", "#103F3A", 4.5),
    ("amber eyebrow/focus on teal", "#FFB627", "#103F3A", 3.0),
    ("disabled primary text", "#4A5E5A", "#DCE8DE", 4.5),
    ("input border on white (non-text)", "#6F837E", "#FFFFFF", 3.0),
    ("focus ring teal on off-white (non-text)", "#103F3A", "#F7F8F2", 3.0),
    ("warning text on warning bg", "#92400E", "#FFFBEB", 4.5),
    ("error text on error bg", "#B91C1C", "#FEF2F2", 4.5),
    ("success text on success bg", "#166534", "#F0FDF4", 4.5),
]

FOCUS_JS = """(() => { const e = document.activeElement; const cs = getComputedStyle(e);
 return JSON.stringify({ el: e.tagName + (e.className && typeof e.className === 'string' ? '.' + e.className.split(' ')[0] : ''),
  text: (e.innerText || e.getAttribute('aria-label') || e.value || '').trim().slice(0, 30),
  outline: cs.outlineStyle + ' ' + cs.outlineWidth + ' ' + cs.outlineColor, shadow: cs.boxShadow }); })()"""


def main():
    sys.stdout.reconfigure(encoding="utf-8")
    print("Contrast (WCAG 2.x):")
    fails = 0
    for name, fg, bg, need in PAIRS:
        r = ratio(fg, bg)
        ok = r >= need
        fails += not ok
        print(f"  {'OK ' if ok else 'LOW'} {r:5.2f}:1 (needs {need}) {name}  {fg} on {bg}")
    print(f"  {fails} pair(s) below threshold\n")

    profile = tempfile.mkdtemp(prefix="sonvest-focus-")
    proc = subprocess.Popen([vs["EDGE"], "--headless=new", "--disable-gpu", f"--remote-debugging-port={vs['PORT']}",
                             f"--user-data-dir={profile}", "--no-first-run", "about:blank"],
                            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        for _ in range(50):
            try:
                page = next(t for t in json.load(urllib.request.urlopen(f"http://127.0.0.1:{vs['PORT']}/json")) if t["type"] == "page")
                break
            except Exception:
                time.sleep(0.3)
        cdp = vs["CDP"](page["webSocketDebuggerUrl"])
        cdp.call("Page.enable")
        cdp.call("Emulation.setDeviceMetricsOverride", width=1280, height=900, deviceScaleFactor=1, mobile=False)
        cdp.call("Page.navigate", url=vs["BASE"] + "/")
        cdp.wait_event("Page.loadEventFired")
        time.sleep(0.8)
        print("Keyboard focus walk (home, desktop):")
        for i in range(1, 15):
            for t in ("keyDown", "keyUp"):
                cdp.call("Input.dispatchKeyEvent", type=t, key="Tab", code="Tab", windowsVirtualKeyCode=9)
            info = json.loads(cdp.call("Runtime.evaluate", expression=FOCUS_JS, returnByValue=True)["result"]["value"])
            print(f"  Tab {i:2}: {info['el']:<28} {info['text']:<30} outline={info['outline']} shadow={info['shadow'][:40]}")
            if i in (2, 4, 11):
                shot = cdp.call("Page.captureScreenshot", format="png")
                (OUT / f"focus-tab{i}.png").write_bytes(base64.b64decode(shot["data"]))
    finally:
        proc.terminate()


main()
