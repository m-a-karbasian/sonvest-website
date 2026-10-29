# Export validation

Validated in the clean export directory on Windows with PHP 8.2.12 and MariaDB 10.4.32, using an independent demo database and port 18080. The original project configuration, database snapshot and uploads were not copied into the export or committed.

- PHP syntax: all 67 custom PHP files passed.
- Setup: independent WordPress installation, synthetic reference demo data, 255 supplier products, five reviewed articles/covers, about page, eight category illustrations and 13 supplementary product-image assignments completed. Repeat content initialization created no duplicate articles, illustrations or supplementary attachments.
- Catalog HTTP checks: zero failures; covers pages, products, filters/search, datasheets/media, quote/account pages and other core routes.
- Site browser checks: desktop/mobile pages loaded with local fonts and logos, no reported JavaScript errors or horizontal overflow.
- Catalog visual checks: zero pages with problems.
- Mobile interaction check: quote basket increased from zero to one and navigation drawer opened.
- Focus/contrast check completed; recorded keyboard focus and palette measurements.
- Article browser checks: zero problems, including listing/search/categories, article rendering, images, headings, focus, authenticated access and block editor validity. Both the three synthetic starter articles and the five reviewed articles were covered.
- Independent authentication smoke check: generated administrator login and authenticated draft REST access passed; credentials and session tokens were not printed.
- Optional simulator URL: empty/configured HTTPS/invalid scheme cases passed; no automatic redirect or localhost dependency.
- Required media paths and hashes checked. Duplicate document contents consolidated; every supplier source association remains in the manifest. Original supplier copies are excluded.
- Staged file selection and diff checked; credentials/private keys, known token formats, source-machine absolute paths and sensitive/unwanted file paths scanned. Only synthetic contact placeholders remain in application data.

Limits: dependency distributions for the isolated runtime were copied from the installed WordPress/WooCommerce software, excluding configuration and uploads. Official pinned download URLs were checked with successful HEAD requests; an entire fresh network download was not exercised. Linux startup was reviewed but not run. External WordPress dashboard requests were blocked in the ignored test configuration for deterministic final browser checks. An initial plugin activation emitted an upstream WooCommerce early-translation notice; subsequent final checks passed. Commercial image rights and historical source data still require review before production. No deployment or remote upload is implied by these local results.

## Website update: 2026-10-29

Added three hypothetical case studies, AI hero images and original illustration sources, scenario calculations/interactive calculators, project cards and archive filters, inquiry prefill/reference metadata, the repeatable importer and presenter notes. Existing export-specific configuration, optional simulator linking and exclusion of raw database snapshots remain intact.

Validation completed on an isolated sonvest_update_20261029 database at localhost:18080, using the export's cached WordPress/WooCommerce dependencies. All 70 custom PHP files passed syntax checks. The new verify_demo_projects.py completed with zero problems, covering image hashes/dimensions, arithmetic/units, content structure, home/archive/filter/detail/inquiry links, removal of retired examples, desktop/mobile layouts and calculator change/reset behavior. Existing verify_catalog_http.py completed with zero failures. Reapplying the case importer reported three unchanged cases, three reused images, no duplicates and no conflicts. Source project data/configuration were not overwritten. Validation used a task-local offline PHP prepend to block unrelated external WordPress requests. Linux runtime was not retested. Generated logs, reports, screenshots and validation configuration are excluded from Git.
