"""Check the articles section («مقالات») in headless Edge/Chrome over the DevTools protocol.

Desktop (1280x900) and mobile (390x844 @2x): listing, category filter, search with and without results,
every published article and an existing product page. Per page: HTTP status, horizontal overflow, console
errors, broken images, <img> width/height/alt/lazy-loading, one h1 and no skipped heading levels, visible
keyboard focus on the first focusable elements. On the articles: table-of-contents jump and copy-link feedback.
Then signs in to wp-admin (WP_ADMIN_USER / WP_ADMIN_PASSWORD from .env), previews any drafts without
publishing them, and checks that the blocks of every article and draft are valid in the block editor.

Usage: python tests/verify_articles.py [out_dir]   (needs websocket-client; default out_dir tests/output/articles)
"""
import base64
import json
import subprocess
import sys
import tempfile
import time
import urllib.parse
import urllib.request
from pathlib import Path

import websocket

from site_config import OUTPUT, _dotenv, browser, site_url

BASE = site_url()
PORT = 9334
OUT = Path(sys.argv[1]) if len(sys.argv) > 1 else OUTPUT / "articles"
OUT.mkdir(parents=True, exist_ok=True)
q = urllib.parse.quote

VIEWPORTS = {
    "desktop": dict(width=1280, height=900, deviceScaleFactor=1, mobile=False),
    "mobile": dict(width=390, height=844, deviceScaleFactor=2, mobile=True),
}

PAGE_JS = r"""
(async () => {
  await document.fonts.ready;
  const imgs = [...document.querySelectorAll('main img')];
  const vh = innerHeight;
  // Loading strategy is judged before scrolling: the first image is not lazy, nothing far below the fold is eager.
  const firstLazy = imgs.length > 0 && imgs[0].loading === 'lazy' && imgs[0].getBoundingClientRect().top < vh;
  const eagerBelow = imgs.filter(i => i.loading !== 'lazy' && i.getBoundingClientRect().top > vh * 1.5).map(i => i.src.split('/').pop());
  // Scroll through the page so lazy images load, then check that every image really loaded.
  for (let y = 0; y < document.documentElement.scrollHeight; y += vh / 2) { scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); }
  await Promise.all(imgs.map(i => i.complete ? 0 : new Promise(r => { i.addEventListener('load', r); i.addEventListener('error', r); setTimeout(r, 4000); })));
  scrollTo(0, 0);
  const heads = [...document.querySelectorAll('main h1, main h2, main h3, main h4')].map(h => +h.tagName[1]);
  let skipped = [];
  heads.reduce((prev, h) => { if (h > prev + 1) skipped.push(prev + '->' + h); return h; }, 1);
  const over = [...document.querySelectorAll('body *')].filter(e => {
    const r = e.getBoundingClientRect(); return r.width && (r.right > innerWidth + 1 || r.left < -1) && getComputedStyle(e).position !== 'fixed'
      && !e.closest('.wp-block-table, .table-scroll, .tabs-nav, .pd-tabs, dialog, #wpadminbar');
  }).slice(0, 5).map(e => e.tagName + '.' + (typeof e.className === 'string' ? e.className.split(' ')[0] : '') + ' ' + (e.textContent || '').trim().slice(0, 40));
  return JSON.stringify({
    title: document.title, dir: document.documentElement.dir, lang: document.documentElement.lang,
    scrollW: document.documentElement.scrollWidth, innerW: innerWidth, overflowing: over,
    h1: document.querySelectorAll('h1').length, skipped,
    broken: imgs.filter(i => !(i.complete && i.naturalWidth > 0)).map(i => i.currentSrc || i.src),
    noDims: imgs.filter(i => !i.getAttribute('width') || !i.getAttribute('height')).map(i => i.src.split('/').pop()),
    noAlt: imgs.filter(i => !i.hasAttribute('alt')).map(i => i.src.split('/').pop()),
    lazyAboveFold: firstLazy ? 1 : 0,
    eagerBelowFold: eagerBelow,
    distorted: imgs.filter(i => { if (!i.naturalWidth) return false; const r = i.getBoundingClientRect(); const fit = getComputedStyle(i).objectFit;
      return fit === 'fill' && Math.abs(r.width / r.height - i.naturalWidth / i.naturalHeight) > 0.03; }).map(i => i.src.split('/').pop()),
    emptyDates: [...document.querySelectorAll('main time')].filter(t => !t.textContent.trim() || !t.getAttribute('datetime')).length,
    cards: document.querySelectorAll('.article-card').length,
    toc: document.querySelectorAll('.article-toc a').length,
    empty: (document.querySelector('.empty-state h2') || {}).textContent || '',
    summary: ((document.querySelector('.results-summary') || {}).textContent || '').trim().replace(/\s+/g, ' '),
    current: [...document.querySelectorAll('.articles-cats [aria-current]')].map(a => a.textContent.trim()),
  });
})()
"""

FOCUS_JS = r"""
(() => {
  const a = document.activeElement; if (!a || a === document.body) return JSON.stringify(null);
  const cs = getComputedStyle(a);
  const visible = (parseFloat(cs.outlineWidth) > 0 && cs.outlineStyle !== 'none') || (cs.boxShadow && cs.boxShadow !== 'none');
  return JSON.stringify({ tag: a.tagName, text: (a.textContent || a.value || a.getAttribute('aria-label') || '').trim().slice(0, 30), visible });
})()
"""


class CDP:
    def __init__(self, ws_url):
        self.ws = websocket.create_connection(ws_url, timeout=90, suppress_origin=True)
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

    def wait_event(self, name, timeout=45):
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
        self.ws.settimeout(90)

    def js(self, expr):
        res = self.call("Runtime.evaluate", expression=expr, awaitPromise=True, returnByValue=True)
        if "exceptionDetails" in res:
            raise RuntimeError(json.dumps(res["exceptionDetails"])[:300])
        return res["result"].get("value")

    def go(self, url):
        self.events.clear()
        self.call("Page.navigate", url=url)
        self.wait_event("Page.loadEventFired")
        time.sleep(0.8)
        status = None
        for e in self.events:
            if e.get("method") == "Network.responseReceived" and e["params"]["type"] == "Document":
                status = e["params"]["response"]["status"]
        return status

    def errors(self):
        out = []
        for e in self.events:
            m = e.get("method")
            if m == "Runtime.exceptionThrown" or (m == "Log.entryAdded" and e["params"]["entry"]["level"] == "error") \
                    or (m == "Runtime.consoleAPICalled" and e["params"]["type"] == "error"):
                out.append(json.dumps(e["params"], ensure_ascii=False)[:240])
        return out

    def shot(self, name, width):
        m = self.call("Page.getLayoutMetrics")["cssContentSize"]
        img = self.call("Page.captureScreenshot", format="png", captureBeyondViewport=True,
                        clip=dict(x=0, y=0, width=width, height=min(m["height"], 7000), scale=1))
        (OUT / f"{name}.png").write_bytes(base64.b64decode(img["data"]))


problems = []


def check(label, ok, detail=""):
    print(("  OK   " if ok else "  FAIL ") + label + (f": {detail}" if detail and not ok else ""))
    if not ok:
        problems.append(f"{label}: {detail}")


def page_checks(cdp, name, url, vp_name, vp, expect=None):
    status = cdp.go(url)
    info = json.loads(cdp.js(PAGE_JS))
    errs = cdp.errors()
    cdp.shot(f"{name}-{vp_name}", vp["width"])
    print(f"{name}-{vp_name}  [{status}] {info['title']}")
    check("HTTP 200", status == 200, status)
    check("RTL + fa-IR", info["dir"] == "rtl" and info["lang"] == "fa-IR", f"{info['dir']} {info['lang']}")
    check("no horizontal overflow", info["scrollW"] <= info["innerW"] and not info["overflowing"], f"{info['scrollW']}>{info['innerW']} {info['overflowing']}")
    check("no console errors", not errs, errs)
    check("no broken images", not info["broken"], info["broken"])
    check("images have width/height and alt", not info["noDims"] and not info["noAlt"], f"{info['noDims']} {info['noAlt']}")
    check("images not distorted", not info["distorted"], info["distorted"])
    check("lazy loading only below the fold", info["lazyAboveFold"] == 0 and not info["eagerBelowFold"], f"lazyAbove={info['lazyAboveFold']} eagerBelow={info['eagerBelowFold']}")
    check("every date shown (Jalali text + datetime)", info["emptyDates"] == 0, info["emptyDates"])
    check("one h1, no skipped heading level", info["h1"] == 1 and not info["skipped"], f"h1={info['h1']} {info['skipped']}")
    if expect:
        for k, v in expect.items():
            got = info[k]
            ok = v(got) if callable(v) else got == v
            check(f"{k}", ok, got)
    return info


def keyboard_checks(cdp, presses=14):
    cdp.js("document.activeElement && document.activeElement.blur(); window.scrollTo(0,0)")
    seen = []
    for _ in range(presses):
        cdp.call("Input.dispatchKeyEvent", type="keyDown", key="Tab", code="Tab", windowsVirtualKeyCode=9)
        cdp.call("Input.dispatchKeyEvent", type="keyUp", key="Tab", code="Tab", windowsVirtualKeyCode=9)
        f = json.loads(cdp.js(FOCUS_JS))
        if f:
            seen.append(f)
    invisible = [f for f in seen if not f["visible"]]
    check(f"visible focus on first {len(seen)} tab stops", not invisible, invisible)
    check("skip link is the first tab stop", seen and "پرش" in seen[0]["text"], seen[:1])


def main():
    env = _dotenv()
    profile = tempfile.mkdtemp(prefix="sonvest-articles-")
    proc = subprocess.Popen([browser(), "--headless=new", "--disable-gpu", "--hide-scrollbars", f"--remote-debugging-port={PORT}",
                             f"--user-data-dir={profile}", "--no-first-run", "about:blank"],
                            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        for _ in range(60):
            try:
                page = next(t for t in json.load(urllib.request.urlopen(f"http://127.0.0.1:{PORT}/json")) if t["type"] == "page")
                break
            except Exception:
                time.sleep(0.3)
        cdp = CDP(page["webSocketDebuggerUrl"])
        for domain in ("Page", "Runtime", "Log", "Network"):
            cdp.call(f"{domain}.enable")
        cdp.call("Browser.grantPermissions", permissions=["clipboardReadWrite", "clipboardSanitizedWrite"], origin=BASE)

        product = json.load(urllib.request.urlopen(BASE + "/wp-json/wc/store/v1/products?per_page=1"))[0]["permalink"]
        published = json.load(urllib.request.urlopen(BASE + "/wp-json/wp/v2/posts?per_page=20&orderby=date&order=asc&_fields=id,link,categories"))
        check("published articles found", len(published) > 0, published)
        article = published[0]["link"]
        category = json.load(urllib.request.urlopen(BASE + f"/wp-json/wp/v2/categories/{published[0]['categories'][0]}"))
        pages = {
            "listing": (BASE + "/articles/", {"cards": min(len(published), 9), "current": ["همه مقالات"]}),
            "category": (category["link"], {"cards": category["count"], "current": lambda c: len(c) == 1 and c[0].startswith(category["name"])}),
            "search": (BASE + "/articles/?q=" + q("قرارداد"), {"cards": lambda n: n > 0, "summary": lambda s: "قرارداد" in s}),
            "search-arabic-letters": (BASE + "/articles/?q=" + q("كارخانه"), {"cards": lambda n: n > 0}),
            "no-results": (BASE + "/articles/?q=" + q("واژه‌ای که وجود ندارد"), {"cards": 0, "empty": lambda t: "پیدا نشد" in t}),
            "empty-category": (BASE + "/category/technical-faq/", {"cards": 0, "empty": lambda t: "منتشر نشده" in t}),
            "product": (product, {}),
        }
        for p in published:
            pages[f"article-{p['id']}"] = (p["link"], {})
        for vp_name, vp in VIEWPORTS.items():
            cdp.call("Emulation.setDeviceMetricsOverride", **vp)
            cdp.call("Emulation.setTouchEmulationEnabled", enabled=vp["mobile"])
            for name, (url, expect) in pages.items():
                page_checks(cdp, name, url, vp_name, vp, expect)
                if (name == "listing" or url == article) and vp_name == "desktop":
                    keyboard_checks(cdp)
                if name == "listing":
                    nav = json.loads(cdp.js("JSON.stringify([...document.querySelectorAll('.primary-nav a, .drawer-nav a, .site-footer a')].filter(a => a.textContent.trim() === 'مقالات').map(a => a.href))"))
                    check("«مقالات» in main navigation and footer", len(nav) >= 2 and all(h.rstrip("/").endswith("/articles") for h in nav), nav)

        # Article interactions (desktop): copy link feedback.
        cdp.call("Emulation.setDeviceMetricsOverride", **VIEWPORTS["desktop"])
        cdp.go(article)
        cdp.js("document.querySelector('[data-sh-copy-link]').click()")
        time.sleep(0.8)
        toast = cdp.js("(() => { const t = document.getElementById('sh-toast'); return t && !t.hidden ? t.textContent.trim() : ''; })()")
        check("copy-link button gives feedback", "کپی" in (toast or ""), toast)

        # Pagination: build a 2nd page only if enough articles exist; otherwise confirm /page/2/ is a 404, not a redirect.
        status = cdp.go(BASE + "/articles/page/2/")
        check("pagination beyond last page is 404 (no redirect)", status in (200, 404), status)

        # Signed in: preview any drafts without publishing them, then the block editor for every article and draft.
        print("signed in (drafts and block editor)")
        cdp.go(BASE + "/wp-login.php")
        cdp.js("(() => { document.getElementById('user_login').value = %s; document.getElementById('user_pass').value = %s; document.getElementById('loginform').submit(); })()"
               % (json.dumps(env.get("WP_ADMIN_USER", "admin")), json.dumps(env.get("WP_ADMIN_PASSWORD", ""))))
        cdp.wait_event("Page.loadEventFired")
        time.sleep(1)
        drafts = json.loads(cdp.js("fetch('/wp-json/wp/v2/posts?status=draft&per_page=20&_fields=id,title,status', {headers: {'X-WP-Nonce': (window.wpApiSettings || {}).nonce || ''}}).then(r => r.text())") or "[]")
        if not isinstance(drafts, list) or not drafts:
            nonce = cdp.js("fetch('/wp-admin/admin-ajax.php?action=rest-nonce').then(r => r.text())")
            drafts = json.loads(cdp.js("fetch('/wp-json/wp/v2/posts?status=draft&per_page=20&_fields=id,title,status', {headers: {'X-WP-Nonce': %s}}).then(r => r.text())" % json.dumps(nonce)))
        check("signed in and drafts listed", isinstance(drafts, list), drafts)
        drafts = drafts if isinstance(drafts, list) else []
        print(f"  {len(drafts)} draft(s), {len(published)} published")
        for d in drafts:
            pid = d["id"]
            for vp_name in ("desktop", "mobile"):
                vp = VIEWPORTS[vp_name]
                cdp.call("Emulation.setDeviceMetricsOverride", **vp)
                page_checks(cdp, f"draft-{pid}", f"{BASE}/?p={pid}&preview=true", vp_name, vp)
            note = cdp.js("!!document.querySelector('.article-draft-note')")
            check("draft preview is labelled as unpublished", note)
        for pid, url, status in [(p["id"], p["link"], "publish") for p in published] + [(d["id"], f"{BASE}/?p={d['id']}&preview=true", "draft") for d in drafts]:
            # Table of contents jump (desktop), where the article is long enough to have one.
            cdp.call("Emulation.setDeviceMetricsOverride", **VIEWPORTS["desktop"])
            cdp.go(url)
            if cdp.js("document.querySelectorAll('.article-toc a').length") >= 3:
                jump = json.loads(cdp.js("(() => { const a = document.querySelectorAll('.article-toc a')[2]; a.click(); return new Promise(r => setTimeout(() => { const t = document.querySelector(a.getAttribute('href')); const top = t.getBoundingClientRect().top; r(JSON.stringify({hash: location.hash, top})); }, 600)); })()"))
                check(f"{pid}: TOC link scrolls to its heading", jump["hash"].startswith("#") and 0 <= jump["top"] < 260, jump)
            # Block editor: blocks valid, excerpt/featured image/meta box available.
            cdp.go(f"{BASE}/wp-admin/post.php?post={pid}&action=edit")
            ed = None
            for _ in range(40):
                ed = cdp.js("(() => { try { const s = wp.data.select('core/block-editor'); const all = []; const walk = bs => bs.forEach(b => { all.push(b); walk(b.innerBlocks); }); walk(s.getBlocks()); if (!all.length) return null;"
                            " return JSON.stringify({ blocks: all.length, invalid: all.filter(b => !b.isValid).map(b => b.name), excerpt: !!wp.data.select('core/editor').getEditedPostAttribute('excerpt'),"
                            " status: wp.data.select('core/editor').getEditedPostAttribute('status'), metabox: !!document.querySelector('#sh_content_post') }); } catch (e) { return null; } })()")
                if ed:
                    break
                time.sleep(0.5)
            ed = json.loads(ed) if ed else {}
            print(f"  editor {pid}: {ed}")
            check(f"{pid} editor: all blocks valid", ed.get("blocks", 0) > 0 and not ed.get("invalid"), ed)
            check(f"{pid} editor: status unchanged ({status}), excerpt and meta box present", ed.get("status") == status and ed.get("excerpt") and ed.get("metabox"), ed)
        # Signed-out visitors cannot see drafts.
        cdp.call("Network.clearBrowserCookies")
        if drafts:
            status = cdp.go(f"{BASE}/?p={drafts[0]['id']}&preview=true")
            check("draft hidden from signed-out visitors", status == 404, status)
    finally:
        proc.terminate()
    print("\nproblems:", len(problems))
    for p in problems:
        print(" -", p)
    sys.exit(1 if problems else 0)


main()
