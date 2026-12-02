# 014 browser acceptance (not yet run)

Build outside the sandbox, then start only the local server on port 8091:
`C:/xampp/php/php.exe artisan serve --host=127.0.0.1 --port=8091`.
Never use 8000/8090 or stop another PHP server.

With existing Playwright/Chromium (or PLAYWRIGHT_MODULE pointing to its existing module), save an existing approved local demo student's browser storage state privately as `storage/app/private/014-student.json`. Never commit that session or use a real external account. No seed/import is needed. Run:

```
node scripts/check-theme-flash.mjs --student-state=storage/app/private/014-student.json --screenshots
```

The runner blocks external requests, sets saved light with system dark, samples the first requestAnimationFrame and DOMContentLoaded, and checks the mounted result too. It visits home, programs, one actual program, categories, instructors, login, student and offline in ar/en/fr at 360/768/1280 (72 pages). The selected demo student's language preference changes via ?lang=; restore it through the locale control afterwards. Missing catalogue/student/runtime redirects must fail acceptance. Require `storage/app/private/014-theme-audit.json` complete=true, pagesCompleted=72, issues=0; record the result in docs/DESIGN-LOG.md. It contains only theme/geometry evidence, no private Inertia payloads. Screenshots land here.

Also check at **360/768/1280, ar/en/fr, dark AND light**:

1. Follow normal links and hard reload between home/programs/program/categories/instructors/login/student; no dark frame in saved light, including slow CPU/network. Repeat with the old public key only, conflicting canonical/legacy choices, no saved key/system light/system dark, and blocked storage. Toggle public -> login -> dashboard -> public; theme and browser chrome agree. no-transition disappears after load and normal transitions return.
2. Auth: student/teacher/admin login, registration/password reset; headings, form cards, native selects, links, inputs and focus rings remain legible after mount. Plain forms/certificates, invoice (screen and paper print), fake checkout and oversized-upload error share the selected background. No account/private material appears on public pages.
3. Every home category/featured/latest/category-course and categories-preview slider: arrows centered on the card track inside its edges, circular 44px targets, visible desktop, previous on the right in Arabic and left in English/French. No old controls row or play/pause toggle. Empty/one/non-overflow controls disabled; grids remain grids.
4. At rest advance every ~5s and wrap. Hover/focus pauses without moving focus; focus within cards/arrows keeps pause. On leaving resume; after swipe/wheel/scroll/key/click, wait ~8 quiet seconds for automatic resume. Repeated interaction resets the wait. Touch-generated hover must not pause forever; touch reveals arrows for interaction, keyboard focus reveals them too.
5. Hidden tab pauses; return resumes. Reduced motion at load AND live preference change prevents all autoplay; manual arrows scroll instantly; removing reduced motion resumes automatically. At 360 no document horizontal overflow, 16px inputs, 44px controls.
6. Upgrade from offline worker v1 to v2, then disconnect on a public navigation. Generic translated offline page uses saved light without an app module/network dependency; cache contains only the three generic offline documents, never live/private data. Reconnect and retry.

Manual proof alternative when Playwright is unavailable: use browser initialization instrumentation before navigation (not a DevTools snippet run after page load) to save light, register the first requestAnimationFrame and DOMContentLoaded callbacks, and record `getComputedStyle(document.documentElement).backgroundColor`. Each must equal `rgb(245, 243, 238)` on all eight pages/locales/widths above. Capture the recording/screenshot filenames, exact routes, browser/version and timestamps in DESIGN-LOG.md; otherwise leave first-paint acceptance unverified.

## Not verified
No browser was run or screenshot generated in this Codex run. Fresh production build, actual paint, service-worker/device/visual acceptance and Lighthouse remain outside-driver work.
