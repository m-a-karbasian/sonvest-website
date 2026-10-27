"""Render and check the local site in headless Edge over the DevTools protocol.

For each page and viewport (desktop 1280x900, mobile 390x844 @2x with touch emulation) it saves a
full-page screenshot and reports: horizontal overflow, fonts actually used, logo load state,
console errors, and any computed colour still matching the legacy palette.

Usage: python tests/verify_site.py [out_dir]   (needs websocket-client; default out_dir tests/output/site)
"""
import base64
import json
import subprocess
import sys
import tempfile
import time
import urllib.request
from pathlib import Path

import websocket

from site_config import OUTPUT, browser, site_url

EDGE = browser()
BASE = site_url()
PORT = 9333
OUT = Path(sys.argv[1]) if len(sys.argv) > 1 else OUTPUT / "site"
OUT.mkdir(parents=True, exist_ok=True)

PAGES = {
    "home": "/",
    "shop": "/shop/",
    "product": "/product/%d8%a7%db%8c%d9%86%d9%88%d8%b1%d8%aa%d8%b1-%d9%87%db%8c%d8%a8%d8%b1%db%8c%d8%af-%d8%aa%da%a9%d9%81%d8%a7%d8%b2-%d8%a7%d9%86%d8%b1%d9%88%db%8c%d8%a7-ep-plus-%db%b1%db%b2-%da%a9%db%8c%d9%84/",
    "quote": "/quote/",
    "guide": "/guide/",
    "contact": "/contact/",
    "account": "/my-account/",
    "compare": "/compare/",
    "track": "/track/",
    "estimator": "/estimator/",
    "solutions": "/solutions/",
}
VIEWPORTS = {
    "desktop": dict(width=1280, height=900, deviceScaleFactor=1, mobile=False),
    "mobile": dict(width=390, height=844, deviceScaleFactor=2, mobile=True),
}
# Legacy SolarHub palette (navy/yellow/blue family) as computed rgb() strings.
LEGACY = ["16, 36, 58", "9, 24, 39", "245, 197, 66", "229, 182, 46", "29, 78, 216", "30, 63, 168",
          "246, 248, 251", "21, 38, 60", "82, 97, 118", "220, 227, 236", "123, 138, 156",
          "30, 64, 175", "239, 246, 255", "238, 242, 247", "254, 246, 219", "191, 219, 254"]

CHECK_JS = r"""
(async () => {
  await document.fonts.ready;
  const legacy = %s;
  const hits = new Set();
  for (const el of document.querySelectorAll('body *')) {
    const cs = getComputedStyle(el);
    for (const prop of ['color', 'backgroundColor', 'borderTopColor', 'outlineColor', 'fill', 'stroke']) {
      const v = cs[prop] || '';
      for (const l of legacy) if (v.includes(l)) hits.add(prop + ' ' + v + ' @ ' + (el.className && el.className.baseVal === undefined ? el.className : el.tagName));
    }
  }
  const used = [...document.fonts].filter(f => f.status === 'loaded').map(f => f.family.replace(/"/g, ''));
  const logo = document.querySelector('.brand img');
  const flogo = document.querySelector('.footer-logo img');
  const over = [...document.querySelectorAll('body *')].filter(e => {
    const r = e.getBoundingClientRect(); return r.width && (r.right > innerWidth + 1 || r.left < -1) && getComputedStyle(e).position !== 'fixed';
  }).slice(0, 5).map(e => e.tagName + '.' + (typeof e.className === 'string' ? e.className.split(' ')[0] : ''));
  return JSON.stringify({
    title: document.title,
    scrollW: document.documentElement.scrollWidth, innerW: innerWidth,
    overflowing: over,
    fontsLoaded: [...new Set(used)],
    headerLogo: logo ? { ok: logo.complete && logo.naturalWidth > 0, h: Math.round(logo.getBoundingClientRect().height), src: logo.src.split('/').pop() } : null,
    footerLogo: flogo ? { ok: flogo.complete && flogo.naturalWidth > 0, h: Math.round(flogo.getBoundingClientRect().height) } : null,
    favicon: [...document.querySelectorAll('link[rel~=icon]')].map(l => l.getAttribute('href').split('/').pop()),
    bodyBg: getComputedStyle(document.body).backgroundColor,
    bodyFont: getComputedStyle(document.body).fontFamily,
    legacy: [...hits].slice(0, 15),
  });
})()
"""


class CDP:
    def __init__(self, ws_url):
        self.ws = websocket.create_connection(ws_url, timeout=60, suppress_origin=True)
        self.i = 0
        self.events = []

    def call(self, method, **params):
        self.i += 1
        self.ws.send(json.dumps({"id": self.i, "method": method, "params": params}))
        while True:
            msg = json.loads(self.ws.recv())
            if msg.get("id") == self.i:
                if "error" in msg:
                    raise RuntimeError(f"{method}: {msg['error']}")
                return msg.get("result", {})
            self.events.append(msg)

    def wait_event(self, name, timeout=30):
        end = time.time() + timeout
        while time.time() < end:
            for e in self.events:
                if e.get("method") == name:
                    self.events.remove(e)
                    return e
            self.ws.settimeout(max(0.1, end - time.time()))
            try:
                self.events.append(json.loads(self.ws.recv()))
            except websocket.WebSocketTimeoutException:
                break
        self.ws.settimeout(60)


def main():
    profile = tempfile.mkdtemp(prefix="sonvest-cdp-")
    proc = subprocess.Popen([EDGE, "--headless=new", "--disable-gpu", "--hide-scrollbars", f"--remote-debugging-port={PORT}",
                             f"--user-data-dir={profile}", "--no-first-run", "about:blank"],
                            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        for _ in range(50):
            try:
                targets = json.load(urllib.request.urlopen(f"http://127.0.0.1:{PORT}/json"))
                page = next(t for t in targets if t["type"] == "page")
                break
            except Exception:
                time.sleep(0.3)
        cdp = CDP(page["webSocketDebuggerUrl"])
        cdp.call("Page.enable")
        cdp.call("Runtime.enable")
        cdp.call("Log.enable")
        report = {}
        for vp_name, vp in VIEWPORTS.items():
            cdp.call("Emulation.setDeviceMetricsOverride", **vp)
            cdp.call("Emulation.setTouchEmulationEnabled", enabled=vp["mobile"])
            for name, path in PAGES.items():
                cdp.events.clear()
                cdp.call("Page.navigate", url=BASE + path)
                cdp.wait_event("Page.loadEventFired")
                time.sleep(0.8)
                errors = [e["params"] for e in cdp.events if e.get("method") in ("Runtime.exceptionThrown",)
                          or (e.get("method") == "Log.entryAdded" and e["params"]["entry"]["level"] == "error")
                          or (e.get("method") == "Runtime.consoleAPICalled" and e["params"]["type"] == "error")]
                res = cdp.call("Runtime.evaluate", expression=CHECK_JS % json.dumps(LEGACY), awaitPromise=True, returnByValue=True)
                info = json.loads(res["result"]["value"])
                info["consoleErrors"] = [json.dumps(e)[:200] for e in errors]
                m = cdp.call("Page.getLayoutMetrics")["cssContentSize"]
                shot = cdp.call("Page.captureScreenshot", format="png", captureBeyondViewport=True,
                                clip=dict(x=0, y=0, width=vp["width"], height=min(m["height"], 6000), scale=1))
                (OUT / f"{name}-{vp_name}.png").write_bytes(base64.b64decode(shot["data"]))
                report[f"{name}-{vp_name}"] = info
                print(f"{name}-{vp_name}: overflow={info['scrollW'] > info['innerW']} legacy={len(info['legacy'])} "
                      f"errors={len(info['consoleErrors'])} fonts={info['fontsLoaded']} logo={info['headerLogo']}")
        (OUT / "verify-report.json").write_text(json.dumps(report, ensure_ascii=False, indent=1), encoding="utf-8")
    finally:
        proc.terminate()


main()
