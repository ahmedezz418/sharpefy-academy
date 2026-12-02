# Tasks 013
- [x] [C] 1 draft banner staff-only: server-side admin/super_admin guard; guest/teacher/student/guardian/child exclusion and both cache-order regressions in ar/en/fr.
- [x] [C] 2 header rebuild: translated compact brand/nav, equal-height controls, language/actions in desktop and native modal mobile menu, sticky blur, RTL, focus return/Escape/scroll lock. Desktop starts at 1280px to leave room for French.
  - [x] Local-only overflow runner: six widths x ar/en/fr x actual dark/light themes (36 pages), geometry/open/closed/Escape/focus checks, optional screenshots. Syntax/help checked.
  - [ ] NOT VERIFIED: execute header audit after outside build; record measured results in DESIGN-LOG.md.
- [x] [C] 3 Camel font: supplied OTF copied to public/fonts, weight 400 only, no synthesis, swap, Arabic-only preload; Cairo body/Jakarta Latin; wrapped Arabic headings 1.5.
  - [ ] BLOCKED: owner - Camel licence and actual supplied face/weight confirmation before release (metadata conflicts). OTF fallback used because Brotli encoder unavailable.
- [x] [C] 4 home rewrite: integrate all original 72 locale drafts plus translated theme label through shared generator/PHP/Vue JSON; production marketing gate retained. Masterplan Arabic definition and scripture/programme text preserved. Remove unverified testimonials/stars/blanket credentials.
  - [ ] BLOCKED: owner - approve marketing ar/en/fr before publication; approval remains off.
- [x] [C] 5 cards/buttons/covers: shared semantic tokens, primary/secondary/ghost, consistent borders/radii/focus/shadows, dark/light bindings, true availability badges, exact-locale text and generated Kufic lattice/gradient/book icon; uploaded cover takes precedence.
- [x] [C] 6 shared autoplay: categories/featured/latest/every home category-course group and category preview groups; geometry-based RTL, arrows, visible pause/play, ~5s loop, hover/focus/hidden pause, permanent manual stop until Play, reduced motion and empty/non-overflow guards. Twelve deterministic controller tests.
- [x] [C] 7 includeIf creative section between discovery and learning method; existing Claude file untouched. Presence/simulated absence tested, unapproved production copy guarded.
- [ ] [C] 8 acceptance: screenshots + full check - deferred to Claude/outside driver as instructed.
  - [x] Full SQLite 259 passed / 9817 assertions; Node 14 passed; portable quick ALL GOOD (1201 locale keys). No existing test weakened.
  - [ ] NOT VERIFIED: outside build -> measure-bundles.py -> full check.sh -> browser/screenshots/Lighthouse -> graph -> commit. No build/commit attempted here.
- [x] [Claude] creative section (existing partial preserved; prior standalone ar/fr check belongs to Claude; integrated browser acceptance remains).

## Requests
The previous frontend Requests 1-8 are implemented by C under the explicit 013 exception; no Antigravity integration is pending. Claude/outside driver now performs acceptance only:
1. Build, run python scripts/measure-bundles.py (now includes both static public JS modules and Camel), then full bash scripts/check.sh; record fresh manifest sizes in PERFORMANCE.md.
2. Serve on 127.0.0.1:8091, run node scripts/check-public-header.mjs --screenshots using existing Playwright/Chromium. Require complete=true/pagesCompleted=36/zero issues in storage/app/private/013-header-audit.json. Record actual header results in DESIGN-LOG.md; screenshots go to design/screenshots/013.
3. Perform every browser step in STATE.md at 360/768/1280 in ar/en/fr, plus 390/1024/1536 for header. Include keyboard focus/trapping/return, reduced-motion changes, RTL looping, touch/manual stop, themes/contrast/font loading and approved/uploaded/empty cards. Real browsers must confirm native-dialog behavior.
4. Owner confirms marketing in all locales and font licence/face. No public credentials/testimonials without reviewed evidence and consent. Existing publication flags remain unchanged. Commit outside the sandbox after acceptance.

## Not verified
Browser/header measurements/screenshots/themes/accessibility/devices/Camel shaping and actual face; owner copy/font approval; production build/current bundles/Lighthouse/full driver check/commit. Prior owner/provider/staging/UAT/launch gates persist. No app business logic/data/deployment/external service change.
