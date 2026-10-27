"""HTTP checks for the imported supplier catalog on the local site (read-only; submits nothing).

Usage: python tests/verify_catalog_http.py [base_url]   (default: SITE_URL from .env)
"""
import json
import re
import sys
import urllib.parse
import urllib.request

from site_config import site_url

BASE = sys.argv[1] if len(sys.argv) > 1 else site_url()
sys.stdout.reconfigure(encoding="utf-8")
fails = []


def get(path):
    try:
        with urllib.request.urlopen(BASE + path, timeout=60) as r:
            return r.status, r.read().decode("utf-8", "replace"), r.headers.get("Content-Type", "")
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace"), ""


def check(name, cond, detail=""):
    print(("OK   " if cond else "FAIL ") + name + (f"  ({detail})" if detail else ""))
    if not cond:
        fails.append(name)


def page(path, *must, absent=()):
    code, html, _ = get(path)
    php = re.findall(r"(Warning|Notice|Deprecated|Fatal error)</b>:|(Warning|Notice|Deprecated|Fatal error): ", html)
    check(f"{path} 200, no PHP errors", code == 200 and not php, f"{code} {php[:2]}")
    for m in must:
        check(f"  contains {m[:60]!r}", m in html)
    for a in absent:
        check(f"  does not contain {a!r}", a not in html)
    return html


def count(html):
    m = re.search(r'class="result-count"[^>]*>([^<]+)<', html)
    fa = str.maketrans("۰۱۲۳۴۵۶۷۸۹", "0123456789")
    return int(re.sub(r"\D", "", m.group(1).translate(fa))) if m else -1


def search(q, expect_sku_slug):
    html = page("/?" + urllib.parse.urlencode({"s": q, "post_type": "product"}))
    n = count(html)
    check(f"  search {q!r} finds {expect_sku_slug}", expect_sku_slug in html, f"{n} results")


# Representative products
p = page("/product/growatt-max-350k-x/", "تصویر خانواده محصول", "حداکثر توان خروجی", "۲٬۳۸۳٬۴۳۰٬۰۰۰ تومان",
         "گردآوری ۲۲ مهر ۱۴۰۵", "application/ld+json", "download=\"growatt-max-350k-x-datasheet.pdf\"", 'srcset=',
         absent=("NOURSUN-", "نورسان", "orderable", '"offers"', "noursun.com"))
ld = json.loads(re.search(r'<script type="application/ld\+json">(.*?)</script>', p).group(1))
check("  JSON-LD has no offers/rating", "offers" not in ld and "aggregateRating" not in ld, ", ".join(ld))
page("/product/sungrow-sg20-p2-cn/", "تصویر تأییدشده‌ای برای", "missing.svg", absent=("NOURSUN-",))
page("/product/noursun-clean-solar-panel/", "میله و موتور", "در منبع ذکر نشده")
page("/product/longi-hi-mo-7-lr8-66hgd-longi-solar-panel/", "استعلام قیمت", absent=("۰ تومان",))
p = page("/product/kaco-ongrid-inverters-25/", "اطلاعات این مدل در حال بازبینی است", "ناسازگار در منبع؛ تأیید نشده", "is-disputed")
ld = json.loads(re.search(r'<script type="application/ld\+json">(.*?)</script>', p).group(1))
check("  conflict product JSON-LD has no model", "model" not in ld)
page("/product/suntree-accessories-65/", "ناسازگار در منبع")
page("/product/dyness-lithium-battery-2/", "در محل نصب")
page("/product/dyness-stack100-high-voltage-battery/", "جدول مشخصات فنی برای این مدل در منبع منتشر نشده است")
page("/product/suntree-solar-cable-6mm/", "واحد فروش (متر یا حلقه) در منبع مشخص نیست")

# Search: name, model, compact model, brand (Latin and Persian), SKU
search("MAX 350K-X", "growatt-max-350k-x")
search("max350kx", "growatt-max-350k-x")
search("NOURSUN-261", "growatt-max-350k-x")
search("اینورتر خورشیدی 350 کیلووات", "growatt-max-350k-x")
search("سولیس", "/product/solis")
search("Deye", "/product/deye")
html = page("/?s=zzqqxx-no-such-model&post_type=product", "محصولی با این مشخصات پیدا نشد")

# Listing, category, brand and filters
html = page("/shop/", "product-card")
check("  shop shows all products", count(html) >= 255 + 29, str(count(html)))
html = page("/product-category/inverters/hybrid-inverters/", "product-card")
check("  hybrid inverters count", count(html) >= 37, str(count(html)))
html = page("/product-category/inverters/hybrid-inverters/?brand[]=solis", "product-card")
check("  brand filter narrows", 0 < count(html) < 37, str(count(html)))
html = page("/product-category/inverters/?f_max_out_kw[]=50-9999", "product-card")
check("  power range filter works", count(html) > 0, str(count(html)))
html = page("/product-category/solar-panels/?f_facial[]=bi", "product-card")
check("  bifacial filter works", count(html) > 0, str(count(html)))
for slug in ("all-in-one-systems", "solar-water-pumps", "solar-cleaning", "mounting", "measurement-tools", "accessories", "batteries"):
    html = page(f"/product-category/{slug}/", "product-card")
page("/brand/growatt/", "product-card")
page("/shop/?sort=price", "product-card")
page("/downloads/", "max-320-350k-x-datasheet.pdf")

# Media
code, _, ct = get("/wp-content/uploads/sonvest-catalog/images/ja-715-480x469.webp")
check("image rendition served", code == 200 and ct == "image/webp", ct)
code, _, ct = get("/wp-content/uploads/sonvest-catalog/docs/max-320-350k-x-datasheet.pdf")
check("datasheet served", code == 200 and "pdf" in ct, ct)

# Existing pages still work
for path in ("/", "/quote/", "/compare/", "/guide/", "/contact/", "/estimator/", "/solutions/", "/track/", "/my-account/"):
    page(path)

print(f"\n{len(fails)} failure(s)")
sys.exit(1 if fails else 0)
