"""Render representative catalog pages in headless Edge (desktop 1280x900, mobile 390x844 @2x) and check
horizontal overflow, broken images, console errors, RTL direction and LTR model isolation.

Usage: python tests/verify_catalog_visual.py [out_dir]   (reuses verify_site.CDP; needs websocket-client;
default out_dir tests/output/catalog)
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
vs = {"__name__": "verify_site", "sys": sys}
sys_argv = sys.argv
sys.argv = [sys.argv[0], str(Path(tempfile.gettempdir()) / "unused")]
exec(compile(src, "verify_site", "exec"), vs)
sys.argv = sys_argv
OUT = Path(sys.argv[1]) if len(sys.argv) > 1 else vs["OUTPUT"] / "catalog"
OUT.mkdir(parents=True, exist_ok=True)

PAGES = {
    "shop": "/shop/",
    "category-hybrid-filtered": "/product-category/inverters/hybrid-inverters/?brand[]=solis",
    "search-model": "/?s=SE-F&post_type=product",
    "product-with-image": "/product/growatt-max-350k-x/",
    "product-no-image": "/product/sungrow-sg20-p2-cn/",
    "product-long-specs": "/product/noursun-clean-solar-panel/",
    "product-no-price": "/product/longi-hi-mo-7-lr8-66hgd-longi-solar-panel/",
    "product-conflict": "/product/kaco-ongrid-inverters-25/",
    "product-context-image": "/product/dyness-lithium-battery-2/",
    "empty-search": "/?s=zzqqxx&post_type=product",
}

CHECK = r"""(async () => {
  await document.fonts.ready;
  const imgs = [...document.images].filter(i => i.loading !== 'lazy' || i.getBoundingClientRect().top < innerHeight);
  const broken = imgs.filter(i => i.complete && i.naturalWidth === 0).map(i => i.src.split('/').pop());
  const over = [...document.querySelectorAll('body *')].filter(e => { const r = e.getBoundingClientRect();
    return r.width && (r.right > innerWidth + 1 || r.left < -1) && getComputedStyle(e).position !== 'fixed' && !e.closest('.table-scroll, dialog'); })
    .slice(0, 5).map(e => e.tagName + '.' + (typeof e.className === 'string' ? e.className.split(' ')[0] : ''));
  const bdi = [...document.querySelectorAll('.pc-model bdi, .id-list bdi, .spec-table bdi')].slice(0, 50);
  return JSON.stringify({ title: document.title, dir: document.documentElement.dir, scrollW: document.documentElement.scrollWidth, innerW: innerWidth,
    overflowing: over, broken, cards: document.querySelectorAll('.product-card').length,
    ltrIsolates: bdi.length, ltrOk: bdi.every(b => getComputedStyle(b).direction === 'ltr'),
    cardImgFit: [...document.querySelectorAll('.pc-media img')].slice(0, 3).map(i => getComputedStyle(i).objectFit) });
})()"""


def main():
    sys.stdout.reconfigure(encoding="utf-8")
    proc = subprocess.Popen([vs["EDGE"], "--headless=new", "--disable-gpu", "--hide-scrollbars", f"--remote-debugging-port={vs['PORT']}",
                             f"--user-data-dir={tempfile.mkdtemp(prefix='sonvest-cat-')}", "--no-first-run", "about:blank"],
                            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    report, problems = {}, 0
    try:
        for _ in range(50):
            try:
                page = next(t for t in json.load(urllib.request.urlopen(f"http://127.0.0.1:{vs['PORT']}/json")) if t["type"] == "page")
                break
            except Exception:
                time.sleep(0.3)
        cdp = vs["CDP"](page["webSocketDebuggerUrl"])
        for d in ("Page", "Runtime", "Log"):
            cdp.call(d + ".enable")
        for vp_name, vp in vs["VIEWPORTS"].items():
            cdp.call("Emulation.setDeviceMetricsOverride", **vp)
            cdp.call("Emulation.setTouchEmulationEnabled", enabled=vp["mobile"])
            for name, path in PAGES.items():
                cdp.events.clear()
                cdp.call("Page.navigate", url=vs["BASE"] + path)
                cdp.wait_event("Page.loadEventFired")
                time.sleep(1.0)
                errors = [e for e in cdp.events if e.get("method") == "Runtime.exceptionThrown"
                          or (e.get("method") == "Log.entryAdded" and e["params"]["entry"]["level"] == "error")]
                info = json.loads(cdp.call("Runtime.evaluate", expression=CHECK, awaitPromise=True, returnByValue=True)["result"]["value"])
                info["consoleErrors"] = [json.dumps(e["params"])[:200] for e in errors]
                h = cdp.call("Page.getLayoutMetrics")["cssContentSize"]["height"]
                shot = cdp.call("Page.captureScreenshot", format="png", captureBeyondViewport=True,
                                clip=dict(x=0, y=0, width=vp["width"], height=min(h, 6000), scale=1))
                (OUT / f"{name}-{vp_name}.png").write_bytes(base64.b64decode(shot["data"]))
                bad = info["scrollW"] > info["innerW"] or info["broken"] or info["consoleErrors"] or info["dir"] != "rtl" or not info["ltrOk"]
                problems += bool(bad)
                report[f"{name}-{vp_name}"] = info
                print(f"{'FAIL' if bad else 'OK  '} {name}-{vp_name}: overflow={info['scrollW'] > info['innerW']} {info['overflowing']} broken={info['broken']} "
                      f"errors={len(info['consoleErrors'])} cards={info['cards']} ltr={info['ltrIsolates']}/{info['ltrOk']} fit={info['cardImgFit']}")
        (OUT / "visual-report.json").write_text(json.dumps(report, ensure_ascii=False, indent=1), encoding="utf-8")
    finally:
        proc.terminate()
    print(f"{problems} page(s) with problems")


main()
