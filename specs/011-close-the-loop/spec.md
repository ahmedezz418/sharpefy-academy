# 011 Close the loop: every backend feature gets its screen, both sides finish together

**Status**: C backend implemented locally (2 Nov 2026); A integration and Claude acceptance pending. Born from Claude's verification (`specs/010-platform-completeness/tasks.md` "Claude -> A" findings). Codex = `[C]` backend, Antigravity = `[A]` front end, **in parallel, against one fixed contract**, finishing at the same checkpoint.
Ownership folders as in specs 008/009 (A: `resources/**`, `public/`, `design/`; C: `app/ database/ routes/ config/ lang/ tests/`).

## The contract (fixed now, so nobody waits for anybody)
For each admin area below the **same URL** serves both ways:
- request that wants JSON (`Accept: application/json` or `X-Requested-With: XMLHttpRequest`) -> the JSON it returns today (documented in `docs/BACKEND-010.md` and `docs/REDESIGN-BACKEND.md`);
- a normal browser/Inertia visit -> `Inertia::render('<Component>', ['data' => <that same JSON payload>, 'abilities' => [...]])`, with `abilities` listing what the current user may do (create, update, delete, publish...).
All mutations stay on the existing JSON endpoints (POST/PUT/PATCH/DELETE) and keep returning JSON or a redirect with `status` flash as they do now.

| URL | Inertia component (A builds) | Sidebar group |
|---|---|---|
| `/admin/categories` | `Admin/Categories` | Learning |
| `/admin/home-sections` | `Admin/HomeSections` | Communication |
| `/admin/reports` | `Admin/Reports` | Insights |
| `/admin/settings` | `Admin/Settings` | System |
| `/admin/roles` | `Admin/Roles` | System |
| `/admin/notification-templates` | `Admin/NotificationTemplates` | Communication |
| `/admin/pages` | `Admin/Pages` | Communication |
| `/admin/audit` | `Admin/Audit` | System |
| `/admin/reviews` | `Admin/Reviews` | Learning |
| `/admin/instructor-profiles` | `Admin/InstructorProfiles` | People |
| `/admin/users/import` (new GET page; export stays `/admin/users/export`) | `Admin/UsersImport` | People |
Student/teacher areas keep their current pages.

## Codex tasks (`[C]`)
1. Make every URL above follow the contract (Inertia for browsers, JSON for XHR); fix **`/admin/reports` redirecting to `/ar`**; keep policies and 2FA gating; tests that both modes return the same payload and that unauthorised users get 403.
2. Add all eleven to `config/navigation.php` (group, icon key, roles/permissions, search keywords ar/en/fr, badge source where it makes sense: pending reviews, pending instructor profiles). Keep the rule "only implemented destinations".
3. Fix the missing public key `public.teachers_lead` and scan **all** `lang/**` and Blade `__()`/`@lang` keys used by public views for missing translations in ar/en/fr (write a test that fails on a missing key in the public site).
4. Seed realistic **local demo data** in `DemoSeeder` (local only): categories with `show_on_home` on for at least three, a default home sections set, one **approved** instructor profile with a city and coordinates for the demo teacher plus one pending, a few approved/pending reviews, a saved course, a published page. Idempotent. Never in production.
5. Public home data: ensure the home endpoint returns category sections in order (category, its listed courses) and falls back gracefully; document the exact keys for Antigravity in `docs/BACKEND-011.md` (written **first**, within your first steps).
6. Anything Antigravity lists under **Requests** in `tasks.md`.

## Antigravity tasks (`[A]`)
1. **Raw translation keys**: fix every one (admin dashboard `dashboard.*`, anything matching `^[a-z_]+\.[a-z_.]+$` on any page in ar/en/fr); add a front-end test or script check that fails the build when a used key is missing.
2. Build the **eleven Inertia pages** above in the Afiidah identity (tables with filters, forms, drag-to-reorder where relevant, empty states, skeletons, confirmations), calling the existing mutation endpoints; all labels through locale tables; abilities drive which buttons show.
   Specific needs: Categories (tree, drag reorder, icon/colour/image, show on home); Home sections (ordered blocks, toggle, per-language text, live preview); Reports (range + category filters, KPI cards, charts, CSV button); Roles (role list + permission matrix grouped by area);
   Pages (list, editor, version history, publish; policy pages show an "owner approval required" lock); Audit (filters, detail drawer, CSV); Reviews and InstructorProfiles (moderation queues with approve/hide); UsersImport (upload, dry-run report, confirm).
3. **Public home**: render the category sections from the backend (carousel per category) and the header "Instructors" link; **public instructors** page already has the map: fix its copy keys.
4. **Remove every mock adapter** in `resources/js/adapters/*`; wire to real endpoints; delete the mock data.
5. **Budgets**: `/learning` <= 230 KiB gzip (lazy-load the lesson reader and heavy pieces), sign-in <= 170 KiB.
6. **Course Studio, instructor profile editor, public course page**: open each against the real backend and fix what breaks.
7. Screenshots 360/768/1280 ar+en per new page in `design/screenshots/011/`; `docs/DESIGN-LOG.md`.

## Done means (same checklist for both sides, tracked per row in `tasks.md`)
For each of the eleven rows: route follows the contract + test (C) · page exists and uses real data (A) · sidebar item shows (C config, A rendering) · opened in a browser against the real backend at 360 and 1280 in ar and en with no raw keys, no console errors, no horizontal scroll (A, with a screenshot).
Plus: no raw keys anywhere, adapters gone, budgets met, `bash scripts/check.sh` ALL GOOD.

## Decisions
2 Nov 2026 (C): BACKEND-011.md was written before code and is the fixed transport/home contract. Inertia headers take precedence over XHR; other JSON/XHR GETs retain the existing raw payload. One serializer supplies both modes; mutations/CSV retain their previous behavior and every authorization/2FA gate remains in place.

2 Nov 2026 (C): Reports without either date use the current UTC month through today in both modes; partial, malformed, reversed or overlong explicit dates still fail validation. Browser entry no longer redirects because required dates were omitted.

2 Nov 2026 (C): Categories blocks retain `items` and add `category_sections:[{category,courses}]`, ordered by category position/id and course code/id, with at most 12 directly assigned listed courses per category. Laravel per-parent eager limiting avoids queries per category. Empty configuration/categories/courses remain explicit empty arrays; no invented fallback. Existing block/copy approval gates apply in production.

2 Nov 2026 (C): Navigation keeps flat keywords for existing search consumers and adds keywords_by_locale; all eleven entries have group/icon/role/permission metadata. Roles are super-admin only. Profile badge means consented, unapproved profiles of approved adult teachers (including hidden profiles awaiting another review); no new profile workflow state is invented.

2 Nov 2026 (C): DemoSeeder stays strictly local-only and atomic; tests simulate local using an isolated SQLite database. Three separate DEMO categories avoid the unique legacy department bridge. Courses advance through the existing state machine; enrolment/review/moderation/saving/editorial actions use existing services. Re-seeding preserves existing passwords, account decisions, profiles, department text, home composition and page revisions. Demo fixture consent/approval is explicitly fictional; no legal approval, price, VAT or provider is seeded. The application DB was not seeded here.

2 Nov 2026 (C): Both missing public lead keys use explicit owner-copy placeholders in ar/en/fr. A 14-key shared table generates PHP only directly and is auto-discovered by A's locale merger. The regression checks every server locale table for parity/nonempty values plus literal public/shared Blade and enumerated dynamic page/policy/FAQ/status/certificate keys without fallback. No client Arabic was rewritten.

Local evidence: final SQLite suite 238 passed / 6852 assertions; 13 new feature tests, portable quick ALL GOOD (1105 Vue locale keys), AST graph 4142 nodes / 8268 edges / 353 communities. No existing test was weakened or removed.

## Not verified

A's eleven screens, frontend key guard/JSON merge/adapters/real data consumption, screenshots, Studio/profile/public course fixes, browser/accessibility/360/768/1280 ar/en/fr and production policy HTML remain outside C ownership and unverified here. Exact steps are in STATE.md and Requests.

Production build, current bundle/font/network sizes and full driver check/commit remain pending per run override. Git Bash quick cannot initialize (Win32 5); portable quick prints ALL GOOD. No C build or commit was attempted. No new migration/environment key is needed; actual MySQL 8 eager limits/query plans, application demo seed, real provider/mail/hosting/staging/UAT and owner copy/legal/financial/launch gates remain unverified. Nothing deployed or sent to a real provider.
