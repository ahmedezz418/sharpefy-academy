# Spec 011 fixed backend contract (2 Nov 2026)

C owns backend/tests/docs; A owns resources, public and design. Local only. This contract was written before implementation; C implementation and rule tests are now in place, with separate acceptance gaps below.

## Eleven admin destinations

Normal browser and Inertia GET requests render the component below with `{data, abilities}`. `data` is the identical serialized payload returned by `Accept: application/json` or `X-Requested-With: XMLHttpRequest` (without `X-Inertia`). Inertia visits take precedence over XHR headers. Existing mutation responses and CSV downloads remain unchanged. Authentication, approval, staff permissions, policies and confirmed 2FA apply in both modes.

| URL | Component | Data / abilities |
|---|---|---|
| /admin/categories | Admin/Categories | Existing category tree; create, update, delete, reorder |
| /admin/home-sections | Admin/HomeSections | `{kinds,sections}`; update |
| /admin/reports | Admin/Reports | Existing report aggregates; view, export |
| /admin/settings | Admin/Settings | `{registry,values}`; update |
| /admin/roles | Admin/Roles | `{permissions,roles,screens}`; create, update, assign |
| /admin/notification-templates | Admin/NotificationTemplates | `{events,variables,templates}`; update, preview, reset |
| /admin/pages | Admin/Pages | Existing version paginator; create, update, publish, approvePolicy |
| /admin/audit | Admin/Audit | Existing safe activity paginator; view, export |
| /admin/reviews | Admin/Reviews | Existing filtered review paginator; moderate |
| /admin/instructor-profiles | Admin/InstructorProfiles | Existing 20-row profile paginator; moderate |
| /admin/users/import | Admin/UsersImport | `{columns,roles,locales,max_rows,max_characters}`; import, export |

Reports default to the current UTC calendar month through today only when **both** from/to are absent. Explicit ranges retain existing validation (inclusive UTC dates, maximum one year); malformed or partial ranges fail. JSON and browser defaults match. `format=csv` keeps the existing download.

Mutation details/filters are in BACKEND-010.md and REDESIGN-BACKEND.md. Import uses POST JSON `{csv,dry_run}` on the same URL; export remains GET /admin/users/export. No multipart upload contract is introduced.

## Public home composition

`GET /{locale}` supplies Blade `homeSections`; `GET /{locale}/data/site` supplies `{settings,sections}`. Both use the same SiteEditor composition. Enabled blocks are ordered by position then id; production also requires block approval and PUBLIC_SITE_COPY_APPROVED.

Every block has `{kind,position,text,items}`. `text` is the exact requested locale's `{title?,body?,button_label?,button_path?}`. A categories block retains its existing category `items` and adds `category_sections:[{category,courses}]`. `category` contains `{id,slug,name}` (name is the existing translation object); `courses` contains public `{id,slug,title,summary,state}` translation objects. Read the active language explicitly; do not substitute Arabic as reviewed English/French.

Only active show_on_home categories enter; order is category position then id. Empty selection means all eligible categories; nonempty selection filters that ordered set. Courses are directly assigned to that category, listed only, ordered by code then id, capped at 12 per category. Empty categories have `courses:[]`; disabled/unapproved blocks are absent; no configured blocks means `[]` so A can retain an explicit empty state. No invented category/course fallback or teacher-only fields are supplied.

## Demo data and translations

DemoSeeder is strictly local-only, atomic and repeatable, and creates clearly marked fixtures rather than client facts. Tests switch the environment to local over isolated in-memory SQLite; the application DB was never seeded here. It never runs automatically or in production. Demo review/page/profile consent and approval are fixture-only; no legal policy, price, VAT or provider activation is seeded.

Local operator command: `php artisan db:seed --class=DemoSeeder`. Three DEMO categories/courses/circles, the demo teacher's approved Cairo profile plus a consented pending profile, two approved reviews plus one pending, one saved course, six default blocks and one published nonlegal about page. New account passwords print once; existing passwords/roles/status and department text/profiles/home composition/page revisions remain. Enroll staff 2FA normally; the seeder never bypasses that gate.

Public translation checks cover literal Blade translation calls and dynamically enumerated public page/policy/form keys in ar/en/fr. Frontend JSON generation and its guard remain A-owned.

Navigation adds group/icon/role/permission/search terms plus existing label/labels. `keywords` remains a flat ar/en/fr list; additive `keywords_by_locale` maps each locale. Pending review badge counts pending rows; pending instructor badge counts consented unapproved profiles of approved adult teachers (including hidden profiles awaiting review). Both are permission-scoped. Roles navigation is super-admin only. Page-level abilities describe allowed operations; base-role protections, policy attestation and all record-level mutation rules still apply.

## Local verification

Thirteen new feature tests exercise the eleven transports with populated fixtures, guest/auth/2FA/custom permission/revocation gates, nav labels/badges, default/invalid dates and CSV, category ordering/per-parent limit/query count/publication/private-material isolation, local-only/idempotent/preservation demo behavior, and all server locale parity/public-key presence without fallback. Existing tests were not weakened or removed. Portable `python scripts/check.py quick` prints ALL GOOD; current complete suite totals are recorded in STATE.md.

## Not verified

A page consumption, frontend translation JSON merge/key guard/adapters, browser/accessibility/screenshots at 360/768/1280 ar/en/fr, production policy HTML, builds/current budgets/full driver check/commit, actual MySQL 8 eager-limit query plans/application demo seed, real providers/hosting/staging/UAT and owner approvals remain separate acceptance gates. Git Bash quick startup is denied (Win32 5); portable equivalent passes. No C frontend edit/build/commit/deploy or real-key call.
