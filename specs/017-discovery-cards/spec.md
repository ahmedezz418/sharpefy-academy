# 017 — Discovery cards and drag interaction

Improve public course cards, category cards and discovery section headings. Support horizontal mouse/pen dragging and native touch swiping while preserving course links, keyboard access, arrows, RTL, automatic-slider pause rules and reduced motion.

## Decisions
Use existing shared petrol/gold and light-theme tokens, cover artwork, translated labels, publication gates and availability state. Extract a shared category card. Keep filtered catalogue results as a grid; horizontal home/category preview rows remain sliders. Desktop free drag holds its released position; native touch retains scroll snap and momentum. Start dragging after six pixels, capture only the active pointer and cancel the resulting pointer click. Keyboard clicks and subsequent ordinary clicks remain usable. No prices, catalogue data, content approvals or seed data changed.

## Verification
PHP suite: 263 passed, 10481 assertions, one optional legacy-fixture skip. Existing frontend behaviors plus four drag regressions cover RTL/LTR, click suppression, threshold, native-touch delegation, unrelated pointers and cancellation. Production build and responsive Chromium verification recorded in docs/STATE.md.

## Not verified
No physical iOS/Safari/device testing or public deployment. Browser previews use temporary arrays rendered through the actual shared Blade partials and scripts, served by an external local helper; the application database was not seeded. Graphify is unavailable.
