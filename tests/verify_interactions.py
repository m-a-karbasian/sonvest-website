"""Mobile interaction smoke test: add a product to the quote basket (local only, nothing submitted),
check the basket badge, open the navigation drawer and screenshot it.

Usage: python tests/verify_interactions.py [out_dir]   (default tests/output/interactions)
"""
import base64
import json
import subprocess
import sys
import tempfile
import time
import urllib.request
from pathlib import Path

src = (Path(__file__).parent / "verify_site.py").read_text(encoding="utf-8").replace("\nmain()\n", "\n")
vs = {}
exec(compile(src, "verify_site", "exec"), vs)
OUT = Path(sys.argv[1]) if len(sys.argv) > 1 else vs["OUTPUT"] / "interactions"
OUT.mkdir(parents=True, exist_ok=True)


def js(cdp, expr):
    r = cdp.call("Runtime.evaluate", expression=expr, awaitPromise=True, returnByValue=True)
    return r["result"].get("value")


def shot(cdp, name):
    (OUT / name).write_bytes(base64.b64decode(cdp.call("Page.captureScreenshot", format="png")["data"]))


def main():
    sys.stdout.reconfigure(encoding="utf-8")
    proc = subprocess.Popen([vs["EDGE"], "--headless=new", "--disable-gpu", f"--remote-debugging-port={vs['PORT']}",
                             f"--user-data-dir={tempfile.mkdtemp(prefix='sonvest-int-')}", "--no-first-run", "about:blank"],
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
        cdp.call("Emulation.setDeviceMetricsOverride", width=390, height=844, deviceScaleFactor=2, mobile=True)
        cdp.call("Emulation.setTouchEmulationEnabled", enabled=True)
        cdp.call("Page.navigate", url=vs["BASE"] + "/shop/")
        cdp.wait_event("Page.loadEventFired")
        time.sleep(1)
        before = js(cdp, "document.querySelector('[data-sh-basket-count]').dataset.count")
        js(cdp, "document.querySelector('[data-sh-add]').click()")
        time.sleep(1.2)
        after = js(cdp, "document.querySelector('[data-sh-basket-count]').dataset.count")
        toast = js(cdp, "(() => { const t = document.getElementById('sh-toast'); return t && !t.hidden ? getComputedStyle(t).backgroundColor + ' | ' + t.innerText.slice(0, 60) : 'hidden'; })()")
        print(f"basket count: {before} -> {after}; toast: {toast}")
        shot(cdp, "interaction-toast-mobile.png")
        js(cdp, "document.querySelector('[data-sh-open=\"nav-drawer\"]').click()")
        time.sleep(0.6)
        print("drawer open:", js(cdp, "document.getElementById('nav-drawer').open"))
        shot(cdp, "interaction-drawer-mobile.png")
        # Leave the browser profile's basket clean.
        js(cdp, "localStorage.clear()")
    finally:
        proc.terminate()


main()
