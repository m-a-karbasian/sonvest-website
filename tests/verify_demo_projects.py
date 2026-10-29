"""Check the three hypothetical case studies («مطالعه موردی فرضی») end to end.

1. Data (no site needed): exactly three cases with the expected keys, images present with matching SHA-256 and
   16:9 size, arithmetic of every scenario recomputed and every derived number found in the Persian text,
   600-900 words, 11 content sections and 4 FAQs per case.
2. HTTP as a signed-out visitor: homepage section and cards, archive, filters, detail pages (badge, disclosure,
   AI caption, featured image with alt, CTA into the inquiry form with the project reference and scenario
   prefill), retired entries gone (404 and absent from listings), no installation/customer counters.
3. Headless Edge/Chrome, desktop 1280x900 and mobile 390x844: RTL, overflow, console errors, broken or
   distorted images, one h1 without skipped levels, and the editable calculator (change, recompute, reset).
   Screenshots in tests/output/demo-projects/.

Usage: python tests/verify_demo_projects.py   (start the website first; needs websocket-client)
"""
import base64
import hashlib
import json
import re
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

import websocket
from PIL import Image

from site_config import OUTPUT, ROOT, browser, site_url

BASE = site_url()
PORT = 9336
OUT = OUTPUT / "demo-projects"
OUT.mkdir(parents=True, exist_ok=True)
KEYS = ["demo-industrial-self-consumption", "demo-store-essential-backup", "demo-solar-irrigation"]
BADGE = "مطالعه موردی فرضی"
INTRO = "این سناریو برای نمایش فرایند بررسی و پیشنهاد راهکار تهیه شده است. مشخصات و نتایج، فرضی یا محاسباتی‌اند و سابقه اجرای واقعی سانوست محسوب نمی‌شوند."
CAPTION = "تصویر مفهومی تولیدشده با هوش مصنوعی"
CTA = "بررسی سناریوی مشابه برای کسب‌وکار من"
SECTION = "سناریوهای پیشنهادی برای کسب‌وکارها"
LEGACY = ["نمونه آموزشی: تأمین تجهیزات سیستم پشت‌بامی یک کارگاه تولیدی",
          "نمونه آموزشی: باتری و اینورتر هیبرید برای بارهای ضروری یک فروشگاه",
          "سناریوی پیشنهادی بوت‌کمپ: تأمین تجهیزات برای یک مرکز نوآوری"]
# Claims a fictional scenario must never make on the public pages.
FORBIDDEN = ["پروژه‌های انجام‌شده", "مشتری راضی", "ظرفیت نصب‌شده", "تضمین صرفه‌جویی", "دوره بازگشت سرمایه", "نتایج اندازه‌گیری‌شده:"]

problems = []


def check(label, ok, detail=""):
    print(("  OK   " if ok else "  FAIL ") + label + (f": {detail}" if detail and not ok else ""))
    if not ok:
        problems.append(f"{label}: {detail}")


def fa(n, dec=2):
    """Same format as sh_scenario_num(): Persian digits, ٬ thousands, ٫ decimals, no trailing zeros."""
    s = f"{round(n, dec):,.{dec}f}"
    if "." in s:
        s = s.rstrip("0").rstrip(".")
    return s.translate(str.maketrans("0123456789.,", "۰۱۲۳۴۵۶۷۸۹٫٬"))


def results(calc):
    v = {k: float(x) for k, x in calc["inputs"].items()}
    t = calc["type"]
    if t == "self_consumption":
        kwp = v["panels"] * v["panel_w"] / 1000
        gen = kwp * v["specific_yield"]
        self_ = gen * v["self_ratio_pct"] / 100
        return dict(kwp=kwp, dc_ac=kwp / v["inverter_kw_ac"], gen=gen, self=self_, surplus=gen - self_,
                    share_pct=self_ / v["annual_demand_kwh"] * 100, grid=v["annual_demand_kwh"] - self_)
    if t == "backup_runtime":
        usable = v["battery_kwh"] * v["dod_pct"] / 100
        delivered = usable * v["efficiency_pct"] / 100
        return dict(kwp=v["panels"] * v["panel_w"] / 1000, usable=usable, delivered=delivered,
                    hours=delivered / v["load_kw"], hours_at_max=delivered / v["inverter_kw"],
                    hours_2kw=delivered / 2, hours_1kw=delivered / 1)
    if t == "pumping":
        joules = v["density"] * v["gravity"] * v["volume_m3"] * v["head_m"]
        kwh = joules / (v["efficiency_pct"] / 100 * 3600000)
        return dict(kwp=v["panels"] * v["panel_w"] / 1000, joules=joules, hyd_kwh=joules / 3600000, kwh=kwh,
                    flow=v["volume_m3"] / v["hours"], avg_kw=kwh / v["hours"])
    raise ValueError(t)


# Expected results from the brief, independent of the code above.
EXPECTED = {
    "demo-industrial-self-consumption": dict(kwp=99, gen=158400, self=134640, surplus=23760, share_pct=44.88, grid=165360),
    "demo-store-essential-backup": dict(kwp=6.6, usable=8, delivered=7.2, hours=4.8),
    "demo-solar-irrigation": dict(kwp=6.6, joules=23544000, kwh=13.08, flow=12, avg_kw=2.616),
}
# Numbers that must appear in the text: (result key, decimals).
IN_TEXT = {
    "demo-industrial-self-consumption": [("gen", 0), ("self", 0), ("surplus", 0), ("share_pct", 1), ("grid", 0), ("dc_ac", 1)],
    "demo-store-essential-backup": [("usable", 2), ("delivered", 2), ("hours", 2), ("hours_at_max", 2), ("hours_2kw", 2), ("hours_1kw", 2)],
    "demo-solar-irrigation": [("joules", 0), ("hyd_kwh", 2), ("kwh", 2), ("flow", 2), ("avg_kw", 2)],
}


def data_checks():
    print("\n== Data, images, arithmetic, content")
    data = json.loads((ROOT / "data/demo-projects/cases.json").read_text(encoding="utf-8"))
    cases = {c["key"]: c for c in data["cases"]}
    check("exactly the three expected case keys", list(cases) == KEYS, list(cases))
    check("disclosure, caption and CTA texts", data["badge_fa"] == BADGE and data["intro_fa"] == INTRO and data["image_caption_fa"] == CAPTION and data["cta_fa"] == CTA)
    subjects = {"demo-industrial-self-consumption": "industrial-solar.png", "demo-store-essential-backup": "store-solar.png", "demo-solar-irrigation": "irrigation-solar.png"}
    for key, c in cases.items():
        img = c["image"]
        webp, orig = ROOT / img["file"], ROOT / img["original"]
        check(f"{key}: image file named after key and mapped to {subjects[key]}", webp.name == key + ".webp" and orig.name == subjects[key], img)
        check(f"{key}: WebP and original exist", webp.is_file() and orig.is_file())
        if webp.is_file():
            check(f"{key}: WebP hash matches", hashlib.sha256(webp.read_bytes()).hexdigest() == img["sha256"])
            w, h = Image.open(webp).size
            check(f"{key}: WebP 16:9 ({w}x{h})", abs(w / h - 16 / 9) < 0.005 and w >= 1200)
        if orig.is_file():
            check(f"{key}: original unchanged", hashlib.sha256(orig.read_bytes()).hexdigest() == img["original_sha256"])
        check(f"{key}: Persian alt text", len(img["alt_fa"]) > 20)

        r = results(c["calc"])
        for k, v in EXPECTED[key].items():
            check(f"{key}: {k} = {v}", abs(r[k] - v) < 0.01, r[k])
        html = (ROOT / c["content"]).read_text(encoding="utf-8")
        for k, dec in IN_TEXT[key]:
            check(f"{key}: text states {k} as {fa(r[k], dec)}", fa(r[k], dec) in html)
        text = re.sub(r"<[^>]+>", " ", html)
        # Words: tokens with letters; numbers, units-only symbols and operators are not counted.
        words = len([w for w in text.split() if re.search(r"[؀-ۿA-Za-z]", w) and not re.fullmatch(r"[۰-۹٫٬\d.,%٪]+", w)])
        check(f"{key}: 600-900 words ({words})", 600 <= words <= 900, words)
        check(f"{key}: 11 content sections", len(re.findall(r"<h2>", html)) == 11, len(re.findall(r"<h2>", html)))
        check(f"{key}: 4 FAQs", html.count("<details>") == 4, html.count("<details>"))
        check(f"{key}: implementation stages marked as proposed", "هیچ‌کدام انجام نشده است" in html)
        check(f"{key}: no forbidden claims in text", not [f for f in FORBIDDEN if f in html])
    return cases


def fetch(path):
    try:
        with urllib.request.urlopen(BASE + path, timeout=120) as r:
            return r.status, r.read().decode("utf-8")
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace")


def http_checks(cases):
    print("\n== HTTP as a signed-out visitor")
    ids = {}
    status, home = fetch("/")
    check("homepage 200", status == 200, status)
    check(f"homepage section «{SECTION}»", SECTION in home)
    sec = home.split('id="proj-title"', 1)[-1].split("</section>", 1)[0]
    for key in KEYS:
        check(f"homepage card links {key}", f"/projects/{key}/" in sec)
    check("homepage: 3 cards with badge", sec.count('class="case-badge"') == 3, sec.count('class="case-badge"'))
    for path in ["/", "/projects/", "/solutions/factories/", "/solutions/retail-office/", "/sh_project-sitemap.xml", "/wp-sitemap-posts-sh_project-1.xml"]:
        s, body = fetch(path)
        if s == 200:
            check(f"{path}: no retired entries", not [t for t in LEGACY if t in body])
            check(f"{path}: no counters or forbidden claims", not [f for f in FORBIDDEN if f in body], [f for f in FORBIDDEN if f in body])
    status, arc = fetch("/projects/")
    check("archive: exactly 3 cards", arc.count("project-card") == 3, arc.count("project-card"))
    check(f"archive titled «{SECTION}»", f"<h1>{SECTION}</h1>" in arc)
    for q, n in [("industry=factory", 1), ("industry=retail-office", 1), ("industry=agriculture", 1), ("capacity=0-49.99", 2), ("capacity=50-199.99", 1), ("capacity=200-999999", 0),
                 ("city=" + urllib.parse.quote("منطقه اصفهان (فرضی)"), 2)]:
        s, body = fetch("/projects/?" + q)
        check(f"filter {q} -> {n}", s == 200 and body.count("project-card") == n, body.count("project-card"))
    for key, c in cases.items():
        status, page = fetch(f"/projects/{key}/")
        check(f"{key}: 200 for visitors", status == 200, status)
        check(f"{key}: badge and disclosure", BADGE in page and INTRO in page)
        check(f"{key}: hero image with caption and alt", CAPTION in page and c["image"]["alt_fa"] in page and f"{key}" in page and ".webp" in page)
        check(f"{key}: estimates labeled, no measured results", "محاسباتی، اندازه‌گیری نشده" in page and "ندارد؛ این سناریو اجرا نشده است" in page)
        check(f"{key}: title", c["title"] in page)
        m = re.search(r'href="([^"]*project=(\d+)[^"]*)"[^>]*>' + re.escape(CTA), page)
        check(f"{key}: CTA links to the inquiry form with the project reference", bool(m))
        if m:
            ids[key] = m.group(2)
            url = m.group(1).replace("&#038;", "&").replace("&amp;", "&")
            check(f"{key}: CTA carries objective and business prefill", f"objective={c['guide']['objective']}" in url and f"business={c['guide']['business']}" in url, url)
            s, form = fetch(url.replace(BASE, ""))
            check(f"{key}: inquiry form opens (200) with scenario key", s == 200 and key in form and 'data-sh-request="assessment"' in form, s)
            check(f"{key}: form posts the project reference", f'name="project_ref" value="{ids[key]}"' in form)
            check(f"{key}: business type prefilled", re.search(r'value="' + c["guide"]["business"] + r'"[^>]*checked', form) is not None)
    for slug in ["%d9%86%d9%85%d9%88%d9%86%d9%87-%d8%a2%d9%85%d9%88%d8%b2%d8%b4%db%8c-%d8%aa%d8%a3%d9%85%db%8c%d9%86-%d8%aa%d8%ac%d9%87%db%8c%d8%b2%d8%a7%d8%aa-%d8%b3%db%8c%d8%b3%d8%aa%d9%85-%d9%be%d8%b4%d8%aa"]:
        s, _ = fetch(f"/projects/{slug}/")
        check("retired entry URL no longer served", s == 404, s)
    return ids


PAGE_JS = r"""
(async () => {
  await document.fonts.ready;
  const imgs = [...document.querySelectorAll('main img')];
  for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight / 2) { scrollTo(0, y); await new Promise(r => setTimeout(r, 100)); }
  await Promise.all(imgs.map(i => i.complete ? 0 : new Promise(r => { i.addEventListener('load', r); i.addEventListener('error', r); setTimeout(r, 4000); })));
  scrollTo(0, 0);
  const heads = [...document.querySelectorAll('main h1, main h2, main h3, main h4')].map(h => +h.tagName[1]);
  const skipped = []; heads.reduce((p, h) => { if (h > p + 1) skipped.push(p + '->' + h); return h; }, 1);
  const over = [...document.querySelectorAll('body *')].filter(e => { const r = e.getBoundingClientRect();
    return r.width && (r.right > innerWidth + 1 || r.left < -1) && getComputedStyle(e).position !== 'fixed' && !e.closest('.wp-block-table, .table-scroll, dialog, .hp-field'); })
    .slice(0, 5).map(e => e.tagName + '.' + (typeof e.className === 'string' ? e.className.split(' ')[0] : ''));
  return JSON.stringify({ dir: document.documentElement.dir, lang: document.documentElement.lang, scrollW: document.documentElement.scrollWidth, innerW: innerWidth, over,
    h1: document.querySelectorAll('h1').length, skipped,
    broken: imgs.filter(i => !(i.complete && i.naturalWidth > 0)).map(i => i.currentSrc || i.src),
    noAlt: imgs.filter(i => !i.hasAttribute('alt')).length,
    distorted: imgs.filter(i => { if (!i.naturalWidth) return false; const r = i.getBoundingClientRect(); return getComputedStyle(i).objectFit === 'fill' && r.height && Math.abs(r.width / r.height - i.naturalWidth / i.naturalHeight) > 0.03; }).map(i => i.src.split('/').pop()) });
})()
"""


class CDP:
    def __init__(self, ws_url):
        self.ws = websocket.create_connection(ws_url, timeout=120, suppress_origin=True)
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

    def wait_event(self, name, timeout=90):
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
        self.ws.settimeout(120)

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

    def errors(self):
        return [json.dumps(e["params"], ensure_ascii=False)[:240] for e in self.events
                if e.get("method") == "Runtime.exceptionThrown" or (e.get("method") == "Log.entryAdded" and e["params"]["entry"]["level"] == "error")]

    def shot(self, name, width):
        m = self.call("Page.getLayoutMetrics")["cssContentSize"]
        img = self.call("Page.captureScreenshot", format="png", captureBeyondViewport=True, clip=dict(x=0, y=0, width=width, height=min(m["height"], 9000), scale=1))
        (OUT / f"{name}.png").write_bytes(base64.b64decode(img["data"]))


CALC_JS = r"""
(async () => {
  const f = document.querySelector('form[data-case-calc]'); if (!f) return JSON.stringify(null);
  const out = n => f.querySelector('output[name="out-' + n + '"]').textContent.trim();
  const set = (n, v) => { const i = f.querySelector('input[name="' + n + '"]'); i.value = v; i.dispatchEvent(new Event('input', { bubbles: true })); };
  const res = { type: f.dataset.caseCalc };
  if (res.type === 'backup_runtime') { res.before = out('hours'); set('load_kw', '2'); res.after = out('hours'); }
  if (res.type === 'self_consumption') { res.before = out('share_pct'); set('self_ratio_pct', '100'); res.after = out('share_pct'); }
  if (res.type === 'pumping') { res.before = out('kwh'); set('head_m', '80'); res.after = out('kwh'); }
  f.reset(); await new Promise(r => setTimeout(r, 50));
  res.reset = res.type === 'backup_runtime' ? out('hours') : res.type === 'self_consumption' ? out('share_pct') : out('kwh');
  return JSON.stringify(res);
})()
"""
CALC_EXPECT = {"backup_runtime": ("۴٫۸", "۳٫۶"), "self_consumption": ("۴۴٫۹", "۵۲٫۸"), "pumping": ("۱۳٫۰۸", "۲۶٫۱۶")}


def browser_checks():
    print("\n== Headless browser, desktop and mobile")
    profile = tempfile.mkdtemp(prefix="sonvest-demo-projects-")
    proc = subprocess.Popen([browser(), "--headless=new", "--disable-gpu", "--hide-scrollbars", f"--remote-debugging-port={PORT}",
                             f"--user-data-dir={profile}", "--no-first-run", "about:blank"], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        for _ in range(60):
            try:
                page = next(t for t in json.load(urllib.request.urlopen(f"http://127.0.0.1:{PORT}/json")) if t["type"] == "page")
                break
            except Exception:
                time.sleep(0.3)
        cdp = CDP(page["webSocketDebuggerUrl"])
        for d in ("Page", "Runtime", "Log", "Network"):
            cdp.call(f"{d}.enable")
        pages = {"home": "/", "archive": "/projects/", **{k: f"/projects/{k}/" for k in KEYS}}
        for vp_name, vp in {"desktop": dict(width=1280, height=900, deviceScaleFactor=1, mobile=False),
                            "mobile": dict(width=390, height=844, deviceScaleFactor=2, mobile=True)}.items():
            cdp.call("Emulation.setDeviceMetricsOverride", **vp)
            for name, path in pages.items():
                cdp.go(BASE + path)
                info = json.loads(cdp.js(PAGE_JS))
                errs = cdp.errors()
                cdp.shot(f"{name}-{vp_name}", vp["width"])
                print(f"{name}-{vp_name}")
                check("RTL + fa-IR", info["dir"] == "rtl" and info["lang"] == "fa-IR")
                check("no horizontal overflow", info["scrollW"] <= info["innerW"] and not info["over"], f"{info['scrollW']}>{info['innerW']} {info['over']}")
                check("no console errors", not errs, errs)
                check("no broken, distorted or alt-less images", not info["broken"] and not info["distorted"] and not info["noAlt"], info)
                check("one h1, no skipped heading level", info["h1"] == 1 and not info["skipped"], f"{info['h1']} {info['skipped']}")
                if name in KEYS:
                    calc = json.loads(cdp.js(CALC_JS))
                    exp = CALC_EXPECT[calc["type"]]
                    check(f"calculator recomputes ({calc['before']} -> {calc['after']}) and resets ({calc['reset']})",
                          calc["before"] == exp[0] and calc["after"] == exp[1] and calc["reset"] == exp[0], calc)
    finally:
        proc.terminate()


def main():
    cases = data_checks()
    http_checks(cases)
    browser_checks()
    print("\nproblems:", len(problems))
    for p in problems:
        print(" -", p)
    raise SystemExit(1 if problems else 0)


if __name__ == "__main__":
    main()
