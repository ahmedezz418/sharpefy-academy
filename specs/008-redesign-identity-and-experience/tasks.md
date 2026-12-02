# Tasks 008 (owner tag in brackets: [A] Antigravity, [C] Codex)

## Phase 1: foundations (run in parallel; A's WP1 gates A's later work)
- [x] [A] WP1 Design system: tokens, gradients, glass, type pair (side-by-side test), motion, Vuetify dark+light theme, logo SVG, base components
- [x] [A] WP2 Icon library: unplugin-icons + Iconify offline sets, AppIcon, dev gallery, replace mdi icons
- [x] [C] WP4 Navigation registry: config + service + Inertia share + route/role/adult/2FA access tests; only implemented destinations
- [x] [C] WP6a DashboardStats services and endpoint (admin, teacher, student, guardian), 30s scope-aware cache, batched queries and tests
- [x] [C] WP7a Course builder backend: revision-locked drafts/autosave, readiness/tree/media/deep duplicate/templates, schedule/pricing, state rules, private preview/audit/tests
- [x] [C] WP7b Bulk import service/command: bounded CSV/XLSX/JSON, folder/ZIP covers, mapping/dry-run/atomic draft writes/tests; real catalogue remains BLOCKED: owner
- [x] [C] WP8a Assistant backend: interface/config registry, three config-off real vendor HTTP adapters tested with fakes, local/test fake, encrypted conversations/read-only tools, consent/redaction/cap/rate/SSE/audit/tests
## Phase 2: experience (A, after WP1; consumes C's backend as it lands)
- [x] [A] WP3 Shell: grouped sidebar, rail, command palette, top bar, mobile drawer + quick bar, breadcrumbs, transitions
- [x] [A] WP5 Sign-in pages for learner, teacher, admin + register/forgot/reset/2FA/security
- [x] [A] WP6b Rich dashboards for all four roles
- [x] [A] WP7c Course wizard UI with inline help, autosave, preview, checklist, guided tour
- [x] [A] WP8b Assistant panel UI
- [x] [A] WP9 Public site restyle (same tokens/motion, Lighthouse 90+)
## Phase 3: quality (A then Claude)
- [x] [A] WP10 Screenshots 360/768/1280 ar+en in `design/screenshots/`, contrast and keyboard pass, budgets measured, `docs/DESIGN-LOG.md`
- [ ] [Claude] verify with `bash scripts/check.sh`, browser sweep, commit, update `docs/STATE.md`, amend constitution if needed
## Owner inputs still needed
- [ ] BLOCKED: owner - Catalogue file with course images (real-file mapping/UAT; importer implementation tested with synthetic fixtures)
- [ ] BLOCKED: owner - Choice of AI provider, monthly cost cap and privacy/retention approval (real model/cost/account review and keys later; built adapters remain off)
- [ ] Approve the chosen Arabic type pair after seeing the side-by-side

## C verification still open (does not mark A or Claude tasks complete)
C final snapshot: 178 tests / 2232 assertions; portable quick ALL GOOD; 27 new 008 tests; graph updated (3107 nodes/6056 edges). No build/commit/browser/API-key use.
- [ ] A/Claude: connect navigation/stats/wizard/panel and merge the backend locale table; exact browser checks at 360/768/1280 ar/en in STATE.md.
- [ ] Outside driver: production build, current JS/CSS/font budgets, full check.sh and commit; not attempted by C under the sandbox override.
- [ ] Claude/owner: actual MySQL 8 concurrent cap/autosave tests, Hostinger import/upload/SSE limits, real catalogue and provider/privacy approvals; SQLite fixtures do not prove these.

## Requests (owners write notes to each other here)
- C -> A (2 Nov 2026): backend contracts are in `docs/REDESIGN-BACKEND.md`. Consume Inertia `navigation` and JSON `/dashboard/stats`; no frontend files were edited by C.
- C -> A: run `python scripts/add-locale-keys.py` to merge `scripts/locale_keys_backend_redesign.py` into your Vue locale files. C runs that table directly for PHP only, because the shared generator writes your owned `resources/js` folder.
- C -> A final locale follow-up: source table now has 50 keys; the read-only snapshot found 49/50 already merged in ar/en/fr. Re-run your generator for the final `redesign.course_in_use` message before building.
- C -> A: use `builder_managed` on program/library props to mount the wizard; builder JSON uses `/admin/course-builder/*` and requires `revision` on mutations. Existing programs stay on the legacy editor; duplicate to a new draft to adopt the builder. Legacy write routes reject builder-managed courses with 409.
- C -> A: `/assistant` is panel metadata JSON, not an Inertia page. Navigation item `action=assistant.open` opens your panel; POST SSE via fetch with CSRF/Accept headers. Show explicit fake/off/consent/needs-review states. No automatic insertion/publication.
