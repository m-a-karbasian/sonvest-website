# SONVEST website

Persian-first B2B solar equipment demonstration website: catalog/search/filters, product details and datasheets, quote basket and request tracking, organization accounts, proposal revisions, tickets, educational articles, a guided needs estimator and three hypothetical case studies with transparent assumptions and editable calculators. Checkout is quotation-only. Synthetic organizations, users and request workflows are created on first setup; activity and example prices do not represent live orders or confirmed availability.

## Architecture

PHP 8 application built on WordPress 7.1.3 and WooCommerce 11.2.1, matching the inspected installation. Custom plugin: `src/plugins/solarhub-core`; theme: `src/themes/solarhub-theme`. WP-CLI setup downloads upstream dependencies into ignored `.site/`, links custom sources and prepared catalog media, creates a new database and imports declarative demo content. No database dump, existing user account, session or private attachment is distributed. The independent social simulator is in a separate repository.

## Prerequisites

Windows: PHP 8.0+ (8.2 tested), MariaDB 10.4+ or MySQL 8; XAMPP at its standard location is autodetected. Linux: PHP CLI, mysqli, openssl, mbstring, curl, fileinfo, zip, GD with WebP support; MariaDB/MySQL and the MySQL CLI utilities on PATH. Symlinks must be supported. Setup requires internet access to WordPress/WooCommerce downloads and language packs. Git and Git LFS are required to clone the included datasheets. Python 3.9+ and `pip install -r requirements.txt` are optional for existing checks; browser checks require Edge/Chrome/Chromium.

## Clone, configure and install

```sh
git lfs install
git clone https://github.com/m-a-karbasian/sonvest-website.git
cd sonvest-website
git lfs pull
```

Copy `.env.example` to `.env` and review database credentials before setup. The default database is `sonvest_demo`; use a new dedicated database and user. Leave `WP_ADMIN_PASSWORD` empty to generate a new password into the ignored `.env`. No credentials are printed or supplied in this repository. Environment variables override file settings.

Windows:
```bat
setup.bat
run-website.bat --no-browser
```
Linux:
```sh
sh setup.sh
sh run-website.sh --no-browser
```

Open http://localhost:8080/ and /wp-admin/. The administrator login is `WP_ADMIN_USER`; retrieve its generated password locally from `.env`. Setup is repeatable: an already installed database is preserved. `--fresh` does not erase an installed database. Never use a production database for demo initialization.

## Reproducible demo content

On a new database setup imports the reference products, supplier catalog, synthetic organizations and workflows, five reviewed articles (published for the demo), article categories and covers, about page, eight illustrative category images, and supplementary manufacturer product-family images. Category slugs and product SKUs are used instead of installation-specific IDs. Missing catalog photographs deliberately retain placeholders. Existing manually edited content is protected by the importers.

To reapply the reviewed content package after setup:
```bat
scripts\hub.cmd wp eval-file scripts/demo-content.php
```
Linux: `sh scripts/hub.sh wp eval-file scripts/demo-content.php`. This does not rerun the synthetic user/request seeder. Catalog refresh: `scripts\hub.cmd wp sh-catalog import` (Linux wrapper equivalent). In wp-admin the demo panel provides temporary locally generated demo account credentials. Do not commit database exports or generated logs.

## Configuration

`SITE_HOST`, `SITE_PORT`, `SITE_URL`, database connection fields and project-relative paths are documented in `.env.example`. `SIMULATOR_URL` is optional: set a complete http(s) URL to an independently hosted simulator. When empty or invalid, `/social-preview/` shows an unavailable state and performs no redirect. No localhost simulator is assumed. Contact details and business settings are managed in the plugin's admin settings.

`setup` initializes the local site; `run` serves it; `doctor` reports prerequisites; `wp` invokes WP-CLI. Use the wrappers under `scripts/`. Built-in PHP serving is intended for local demonstration. Stop with Ctrl+C. Keep `.env`, `.site/`, backups, logs, test output and database dumps private.

## Media and rights

Prepared media is included; no supplier-original archive is needed. All catalog PDFs use Git LFS (approximately 500 MB of catalog media overall). `git lfs pull` must finish before setup; pointer files are not usable PDFs. This avoids duplicate supplier documents and large binary objects in ordinary Git history. There are no external private download URLs. See THIRD_PARTY_NOTICES.md and the retained font notices. Commercial image rights and current prices/availability need independent review.

## Validation

Run `php scripts/hub.php doctor`; lint custom PHP with `php -l`. After starting the isolated site:
```sh
python tests/verify_catalog_http.py
python tests/verify_site.py
python tests/verify_interactions.py
python tests/verify_articles.py
python tests/verify_catalog_visual.py
```
Browser checks create ignored files under tests/output and use temporary browser profiles. Configure `BROWSER_PATH` if needed. Some historical checks assume original demo slugs/IDs; inspect failures against the new declarative installation. No deployment is performed by this project.

## Troubleshooting and hosting

Database connection failure: start MariaDB/MySQL and review DB_HOST/DB_PORT/credentials. Missing PHP: set PHP_BIN or put PHP on PATH. Missing images or datasheets: finish Git LFS download and rerun setup to repair project links. Missing WebP support: enable GD. Port busy: change SITE_PORT and rerun; stored URLs are rewritten through WP-CLI with serialization support. Downloads require network access and trusted CA certificates. Do not disable TLS verification.

Production hosting needs a PHP-capable web server, MySQL/MariaDB, a supported maintained WordPress/WooCommerce version, HTTPS, protected configuration, writable uploads, scheduled cron, backups, email delivery, access control and real business/legal/contact configuration. Replace demo data and credentials, review plugins and file-upload permissions, and resolve third-party media rights before exposing the site. Payments, live stock, logistics integrations and verified engineering design are not implemented. The estimator is illustrative. This repository does not deploy or change hosting settings.

## Hypothetical case studies

The three cases cover industrial self-consumption, essential-load backup for a shop and solar irrigation. Their images are AI-generated concepts; each page explicitly labels its hypothetical status and shows assumptions, calculations and limitations. Homepage/project cards and archive filters link to the cases; the inquiry action carries the scenario reference into the guide/request workflow.

Setup imports these cases automatically. To update an existing demo installation, run `scripts\hub.cmd wp eval-file scripts/import-demo-projects.php dry-run`, review the plan, then run the same command with `apply` (Linux: `sh scripts/hub.sh wp eval-file ...`). The repeatable importer preserves editorial edits and manually selected images, reports conflicts, and retires only unchanged older seeded examples. Force replacement is an explicit optional operation; normal setup does not use it.

Data and reviewed HTML are in `data/demo-projects`; prepared heroes and the three original AI illustrations are in `media/demo-projects`. To regenerate those heroes, run `python scripts/prepare_demo_projects.py` with Pillow installed; bundled originals suffice, and the historical `1/up` provenance paths are not runtime dependencies. Presenter notes are in `docs/demo-projects/presenter-notes-fa.md`. Run `python tests/verify_demo_projects.py` against a running isolated site to check arithmetic/units, content, images, links, filters, calculators and desktop/mobile layouts.
