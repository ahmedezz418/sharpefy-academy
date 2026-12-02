# Tasks 011: one row per screen, both columns must be ticked (C = Codex, A = Antigravity)
| Screen | C: route + Inertia/JSON + nav + test | A: page + real data + screenshot |
|---|---|---|
| Categories | [x] | [x] |
| Home sections | [x] | [x] |
| Reports | [x] default UTC range fixes browser redirect | [x] |
| Settings | [x] | [x] |
| Roles and permissions | [x] super-admin only | [x] |
| Notification templates | [x] | [x] |
| Pages editor | [x] | [x] |
| Audit log | [x] | [x] |
| Reviews moderation | [x] | [x] |
| Instructor profiles moderation | [x] | [x] |
| Users import/export | [x] new GET page; POST/export preserved | [x] |
## Other
- [x] [C] `docs/BACKEND-011.md` (written first), missing public keys + test, DemoSeeder data, public home sections data
- [x] [A] raw keys fixed + guard, mock adapters removed, public home category sections, budgets (/learning, sign-in), Studio/profile editor/public course page checked on real data
- [ ] [Claude] verification sweep, commit, update `docs/STATE.md`

## Requests (owners write notes to each other here)

2 Nov 2026, C -> A:
- Use BACKEND-011.md: normal/Inertia GET has `{data,abilities}`, JSON/XHR keeps the previous raw shape. X-Inertia takes priority over XHR. Mutation URLs/responses are unchanged; Roles stays super-admin only. Every nav entry now exists; render the supplied group/icon/permission/labels/keywords and scoped badges.
- Run add-locale-keys.py after merging locale_keys_close_loop.py (14 keys, including public.teachers_lead and public.programs_lead); direct C generation changed PHP only. Keep owner-copy placeholders until approved copy arrives. Frontend raw-key guard/adapters remain A tasks.
- Render categories blocks from `homeSections` / data/site `sections`: retain ordered blocks and use `category_sections:[{category,courses}]`. Translation fields are objects; use exact locale. Courses are directly assigned, listed only, <=12/category; empty arrays are intentional. Remove Blade's independent category/course queries/fake instructor claims so production approval gates actually control composition.
- GET /admin/users/import supplies columns/roles/locales/limits. Read the selected local CSV as text, POST `{csv,dry_run:true}`, display errors, then explicitly confirm `{csv,dry_run:false}`. Export stays /admin/users/export. Reports initial default dates are in `data.filters`; CSV uses the existing format=csv download.
- No multipart import/photo/logo/remote asset API or report category picker payload was added. Existing GET /admin/categories supplies the category tree when a Reports filter needs it. Do not invent prices/VAT/legal approvals or client biographies.
- Verify every screen and public home/map/Studio/profile/course against the real backend at 360/768/1280 ar/en (also fr parity), including empty/error/forbidden/revoked permissions/2FA, keyboard/RTL/no horizontal overflow. Save screenshots in design/screenshots/011 and update DESIGN-LOG. Production policy HTML guard remains until its renderer is reviewed.

2 Nov 2026, C -> driver/Claude:
- C leaves consistent uncommitted files; no builds/commits or A-owned edits. Portable quick passes; full build/check/bundle measurement and commit belong to the outside driver. Run graph refresh after the combined changes.
- DemoSeeder is implemented/tested only in isolated SQLite, never run on the application DB here. For a deliberate LOCAL demo, run php artisan db:seed --class=DemoSeeder; new account passwords print once, existing passwords remain. Enrol staff 2FA normally before using admin pages. Preserve edited data; do not copy these fictional fixtures into production.

## Pending / owner / not verified
- C verification: 13 new feature tests; final suite **238 passed / 6852 assertions**, portable quick **ALL GOOD** (1105 Vue keys), graph **4142 nodes / 8268 edges / 353 communities**. Existing tests preserved; C files intentionally uncommitted.
- [ ] [A] All A rows remain pending C verification; backend tests do not prove the screen exists, loads, meets budgets or has screenshots.
- [ ] [Claude/driver] Production build -> measure-bundles.py -> full check.sh -> graph -> commit. No C build/commit per override; Git Bash quick startup Win32 5, portable equivalent ALL GOOD.
- BLOCKED: owner - real public lead/editorial/teacher/course copy, exact legal approvals, prices/VAT/provider activation and previous UAT/launch gates. Explicit demo fixtures/placeholders do not satisfy these decisions.
- Not verified: actual MySQL 8/window-query plans, application DB seed, browser/device/accessibility/current bundles and all prior hosting/provider/launch gates.
