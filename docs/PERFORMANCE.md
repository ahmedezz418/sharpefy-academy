# Performance: budgets and measurements

Measured, not guessed. Re-measure after any front-end change (numbers are gzip of what a screen downloads:
entry + shared chunks + page chunk, from `public/build/manifest.json`).

| Screen | JS | CSS | Total | Budget | Status |
|---|---|---|---|---|---|
| Sign-in (existing pre-007 manifest; active ar included) | 199.6 KiB | 44.8 KiB | **244.3 KiB** | 150 KB | baseline over; new build pending |
| Student dashboard (existing pre-007) | 205.3 KiB | 45.4 KiB | 250.7 KiB | 170 KB | baseline over; new build pending |
| Admin users (existing pre-007) | 245.0 KiB | 54.9 KiB | 299.9 KiB | 200 KB | baseline over; new build pending |
| Public pages (existing pre-007 Blade) | 0.3 KiB, no Vue | 5.4 KiB | 5.7 KiB + fonts | 60 KB, Lighthouse mobile 90+ | existing manifest only; new build/Lighthouse pending |

## Already in place
Hashed build files are cached for a year and compressed (`public/.htaccess`) Â· one lazy chunk per page Â·
fonts self-hosted Â· Vuetify components auto-imported (tree-shaken) Â· public site is Blade with no Vue Â·
database queue/cache/session (no Redis) Â· eager loading + `preventLazyLoading` in dev.

## Spec 007 implementation and remaining measurement
1. Implemented: sign-in and register without `VMenu`/`VForm` (plain elements): the biggest cut for the first screen.
2. Implemented: production-only selective Vuetify utilities; keep reset/base/components/transitions and runtime grid/shape/color families. CSS tests preserve RTL/responsive selectors. Dev keeps full utilities.
3. Implemented: active Vue JSON and Vuetify packs per language; built-in framework English may remain shared. No inactive locale pack intentionally requested.
4. Staging preparation script includes artisan optimize (config/route/view/event cache); hosting execution/OPcache remain unverified.
5. Index review with `EXPLAIN` on the hot lists (programs, payments, enrolments) once there is real data.
6. Lighthouse mobile run on the staging subdomain; record the numbers here.

## Backend rules
No query in a loop Â· paginate every list Â· compound indexes for filters Â· heavy work on the queue Â· cache settings and translations.

## Spec 004 measurement attempt (2 Nov 2026)
`npm run build` fails with spawn EPERM in esbuild; `--configLoader native` also fails while Vite starts a subprocess.
No new production build exists. `python scripts/measure-bundles.py` reads the manifest, counts entry + static imports + page once,
and detects all eight 004 pages missing. It exits nonzero on this stale manifest instead of reporting current page sizes.

| Existing manifest baseline only | JS gzip | CSS gzip | Total gzip |
|---|---|---|---|
| Sign-in | 185.4 KiB | 44.2 KiB | 229.6 KiB |
| Student dashboard | 192.0 KiB | 45.3 KiB | 237.3 KiB |
| Admin users | 230.4 KiB | 54.3 KiB | 284.7 KiB |
| Learning / work / teaching pages | 185-213 KiB | 42-50 KiB | 226-263 KiB (measured by Claude after the 004 build) |

## Spec 005 measurement (2 Nov 2026)
No build attempted, per run override. measure-bundles.py measured the existing post-004 manifest, then correctly exited nonzero
because Certificates, Messages, Requests, FormBuilder, FormInbox, Forms and Translations are missing. These are pre-005 baselines:

| Existing manifest only | JS gzip | CSS gzip | Total gzip |
|---|---|---|---|
| Sign-in | 186.4 KiB | 44.4 KiB | 230.7 KiB |
| Student dashboard | 192.7 KiB | 45.4 KiB | 238.1 KiB |
| Admin users | 231.7 KiB | 54.4 KiB | 286.2 KiB |
| New 005 pages | unmeasured | unmeasured | absent from existing manifest |

Public forms and certificate pages are Blade with no Vue bundle; form conditions use a small inline script. This is architecture,
not a measured network budget. Dashboards retain lazy page chunks and the existing shared theme; 46 Vue SFCs compile directly.
The outside driver must build then run python scripts/measure-bundles.py, recording the seven new pages and modified coupons/shell.

## Spec 006 measurement (2 Nov 2026)
No build attempted, per run override. python scripts/measure-bundles.py reads the current post-005 manifest and correctly fails stale:
resources/css/public.css is absent. The script now measures the separate public CSS entry plus the standalone install script without
adding the dashboard app, and reports local font gzip separately. After the outside build, run it again and replace this pending result.

| Current manifest baseline, before 006 | JS gzip | CSS gzip | Total gzip |
|---|---|---|---|
| Sign-in | 187.7 KiB | 44.8 KiB | 232.4 KiB |
| Student dashboard | 193.4 KiB | 45.4 KiB | 238.8 KiB |
| Admin users | 233.2 KiB | 54.9 KiB | 288.0 KiB |
| Certificates | 221.6 KiB | 51.8 KiB | 273.4 KiB |
| Public Blade | no Vue by architecture | missing new entry | unmeasured |

Source-only measurements: public-site.js 338 bytes gzip; public-sw.js 621 bytes gzip; Cairo Arabic 30.2 KiB gzip,
Jakarta Latin 26.7 KiB gzip. These are local source/static assets, not a production CSS/font network budget or Lighthouse result.
Arabic uses Cairo for Arabic glyphs and Jakarta for Latin fallback, avoiding a second Cairo Latin download. WOFF2 is already compressed.
CSS reserves icon dimensions, uses readable 1.5 headings, flexible grids and font-display swap; no CLS or responsive behavior is claimed measured.

Lighthouse mobile staging scores: performance **not run**, accessibility **not run**, best practices **not run**, SEO **not run**.
Target: >=90 each. No staging was deployed or accessed. After authorized staging setup, test each locale's home, programs/detail, pricing,
contact and verify; save the report and record real scores/CLS. Browser steps: docs/STATE.md.

## Spec 007 measurement (2 Nov 2026)
No build attempted per run override. Existing manifest is post-006/pre-007; new account/privacy/password-confirm pages and lazy
Vuetify ar/fr packs are absent, so measure-bundles.py exits nonzero as STALE. It now counts the selected dynamic UI JSON plus
Vuetify pack (when present), in addition to entry/static/page chunks, and reports the largest of ar/en/fr. Older 004-006 tables
omitted dynamic UI JSON; they are historical numbers, not directly comparable regressions. The corrected baseline is in the top table.
Public form conditions add **406 B gzip source** on form pages. Fonts add 30.2 KiB Arabic / 26.7 KiB Latin gzip to public CSS/JS;
font/network/CLS costs still need a browser. The main public site loads no Vue by architecture.

Selective utilities source proof with installed Vuetify 4.3.1: **301200 -> 120867 raw bytes**, **35179 -> 12179 gzip bytes**.
These are standalone CSS-transform inputs/outputs, NOT final CSS chunk/network savings. Auth now uses native controls and its
native language select, avoiding VMenu/VForm. Existing role pages remain lazy; no production reduction is claimed without a build.

Outside driver: npm run build -> python scripts/measure-bundles.py -> full scripts/check.sh. Save each locale's sign-in/student/admin
and new account/privacy page totals, public CSS/JS and fonts, then update this table/status. Investigate any budget still exceeded;
do not relax budgets. Verify utility safelist coverage on ALL dashboards/dialogs/tables/rail/mobile/RTL/dark mode before accepting it.
afiidah:explain-hot-queries provides read-only plans; existing indexes reviewed in schema. No extra index is chosen from tiny fixtures.
Run representative-data EXPLAIN and a timed staging optimize/OPcache check before asserting backend performance.
Lighthouse mobile: still **not run**; record performance/accessibility/best-practices/SEO and CLS from approved staging, target >=90.

## Not verified
Post-007 production bundle/font/network budgets or reduction, all responsive/RTL/runtime utility rendering, active pack requests,
font swap/CLS, staging Lighthouse, representative-data EXPLAIN, actual optimize/OPcache on hosting. Existing dashboard baselines
remain over budget. No build, staging deployment or browser performance test occurred in 007.

## Spec 008 backend handoff (2 Nov 2026)
Codex changed no frontend assets and ran no build or bundle measurement. Antigravity is concurrently changing the identity/UI; prior tables do not measure 008.
The accepted 008 brief sets sign-in <=170 KiB gzip and dashboard <=230 KiB, plus public Lighthouse mobile >=90. A/driver must build and measure current
per-locale JS/CSS/fonts with measure-bundles.py, save the actual values and verify runtime icon/font/chart costs; no claimed saving here.
Dashboard backend uses 30-second scope-aware cache and batched payment/progress/assignment/session queries; production data/EXPLAIN/timing remain unmeasured.

## Not verified (008)
Current build/bundle/font/network sizes, mobile Lighthouse/CLS/contrast, real-data backend query timings, hosting import/upload/SSE limits.


## Spec 010 backend handoff (2 Nov 2026)
No C frontend edits/build or bundle measurement. Current A assets are concurrent and unmeasured by this run; do not carry older sizes forward as current.
Reports use five aggregate SQL queries regardless of session count (SQLite regression); teacher-duration aggregation stays in SQL, CSVs are bounded.
No representative MySQL EXPLAIN/hosting timing/memory claims. Driver must rebuild and measure the actual per-locale JS/CSS/fonts after A integrates 010.

## Not verified (010)
Current bundles/fonts/network/Lighthouse/browser performance, large user/audit exports and MySQL 8 query plans/locking/hosting scale.

## Spec 011 backend handoff (2 Nov 2026)
No C frontend edit/build or bundle measurement. Current bundle sizes are unmeasured; prior tables are historical snapshots.
Category carousels use per-parent eager limits (<=12 listed courses/category); SQLite regression measures three SQL queries for one or three categories.
After A integrates the eleven screens, the driver must build and measure active-locale JS/CSS/fonts: /learning <=230 KiB gzip, sign-in <=170 KiB.

## Not verified (011)
Current production bundles/fonts/network and public Lighthouse >=90, real-browser behavior, actual MySQL 8 window query plans and hosting performance.

## Spec 012 backend handoff (3 Nov 2026)
No C frontend edits/build or bundle measurement; current sizes are unmeasured. Driver must measure A's final per-locale JS/CSS/fonts after build; prior snapshots are historical.
Home groups remain <=12 courses each and <=3 SQL queries for one or three selected categories (SQLite regression). Parent groups include active descendants; category tree uses <=4 samples/node with exact counts. Latest/featured are <=12; catalogue is 12/page. Home/tree/course/validated-filter JSON have revision/locale/filter caches; cached catalogue regression performs zero SQL on the second direct service read. No representative hosting timing/EXPLAIN claim.

## Not verified (012)
Current build/bundle/font/network measurements and public mobile Lighthouse >=90; /learning <=230 KiB and sign-in <=170 KiB gzip; browser slider/generated-cover/CLS behavior; MySQL 8 window query plans/locking and Hostinger scale. Local application reads used MariaDB 10.4.32, not MySQL 8.

## Spec 013 measurement status (3 Nov 2026, resumed run)
C implemented the public frontend under the explicit 013 exception. No production build is attempted here, so fresh manifest JS/CSS/page/font totals are unmeasured. The outside driver must build, then run python scripts/measure-bundles.py; it now counts both static public JS modules and the Camel OTF separately. Do not treat earlier snapshots as current 013 proof.

| Static/source measurement only | Gzip bytes | Scope |
|---|---:|---|
| public-site.js | 1307 | shipped native module, no Vue |
| public-sliders.js | 1494 | shared autoplay/RTL/a11y controller |
| Both public JS modules | 2801 | excludes emitted CSS, form scripts and fonts |
| TheYearofTheCamel-Regular.otf | 212390 | 363628 raw bytes, Arabic display preload; no Brotli encoder available |

Camel is a material 207.4 KiB gzip font cost. The spec explicitly permits the supplied OTF fallback; obtain owner licence/face confirmation and check its transfer/CLS cost before release. Cairo/Jakarta remain self-hosted; no new image or font CDN request is added. These gzip figures describe files on disk, not measured network compression or a fresh build. New locale JSON also affects dashboard packs; sign-in <=170 KiB and /learning <=230 KiB must be re-measured after build. Public mobile Lighthouse >=90 remains a browser gate.

### Not verified (013)
Fresh manifest build/page totals/emitted CSS/fonts/network compression/CLS/Lighthouse; actual font shaping/face/licensing and dark/light/device/accessibility performance. Exact checks in STATE.md. No bundle size saving or performance pass is claimed.

## Spec 014 measurement (3 Nov 2026)

No build attempted per explicit sandbox override. Existing public/build/manifest.json predates 014; reading it is a stale snapshot, not proof of the current frontend. With that manifest and current static JS, before adding the critical inline allowance, sign-in was 171.8 KiB (already above the 170 KiB budget), /learning 209.3 KiB and public Blade 17.7 KiB gzip. The driver must build and rerun python scripts/measure-bundles.py before accepting current page budgets. Do not label the old manifest fresh because all entries exist.

| Current source/static file only | Raw bytes | Gzip bytes |
|---|---:|---:|
| public-site.js | 3719 | 1266 |
| public-sliders.js | 4514 | 1533 |
| Both native public modules | 8233 | 2799 |
| Inline theme bootstrap | 1521 | 619 |
| Inline critical palette CSS | 532 | 289 |

The size tool now includes a conservative 619 B JS + 289 B CSS allowance on every measured shell, independently gzipping those inline sources; actual compressed HTML can differ. Re-running it against the existing stale manifest with this allowance gives sign-in 172.7 KiB (154.7 JS / 18.0 CSS), /learning 210.2 KiB (187.8 JS / 22.4 CSS), public 18.6 KiB (3.3 JS / 15.3 CSS). These remain mixed stale-asset/current-source estimates, not new production bundle measurements. It still counts both static public modules and fonts separately. No Vue runtime is added to public pages, no new font/image/network dependency. Vite CSS/dashboard chunks and locale packs change only after the outside build. Camel is unchanged at 212390 B gzip (207.4 KiB); owner licence/actual face and network/CLS review remain mandatory before release.

### Not verified (014)
Fresh production build/manifest bundles and page budgets including inline allowance, actual network compression/fonts/HTML/CLS/Lighthouse, first-paint timing and physical-device cost. Re-measure sign-in <=170 KiB and /learning <=230 KiB; public mobile Lighthouse >=90. Existing stale sign-in measurement is not a pass. Full outside check and commit remain driver work.
