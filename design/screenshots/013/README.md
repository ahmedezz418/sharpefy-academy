# Spec 013 browser evidence

No screenshots or measured header results have been produced in this run.

After the outside build, serve the application on 127.0.0.1:8091 and run:

```sh
node scripts/check-public-header.mjs --screenshots
```

Use existing Playwright/Chromium; the tool does not install dependencies. It saves
full-page PNGs at 360/768/1280 in ar/en/fr in both themes, and a private JSON audit
for all six header widths. Require complete=true, pagesCompleted=36 and zero
issues. Record actual results in docs/DESIGN-LOG.md. Follow every manual check in
docs/STATE.md; screenshots alone do not prove keyboard, slider or privacy rules.

## Not verified

All browser screenshots, geometry, font rendering, themes, keyboard/touch and
Lighthouse. The Claude-owned creative partial has not been edited.
