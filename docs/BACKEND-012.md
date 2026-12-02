# Backend 012: catalogue and public discovery contracts

3 Nov 2026. C owns backend/data/tests only. A owns all resources, public and design files. This contract was published before implementation so A could work in parallel. Local implementation/import results are recorded below; build/browser/commit remain separate gates.

## Shared public shapes

`CourseCard`: `{id, slug, code, title:{ar?,en?,fr?}, summary:{ar?,en?,fr?}, state, waitlist_only, availability, category_id, category:CategoryCard|null, level, age_range, sessions_count, minutes_per_session, weeks, cover_url:null|string, url}`.
`availability` is `coming_soon` for approved + waitlist, otherwise the listed state (`registration_open`, `full`, `started`). Uploaded covers use the existing locale cover endpoint; null means render A's generated cover from category colour/icon + code. No ratings, prices, teachers, private storage paths or invented images in cards.

`CategoryCard`: `{id, parent_id, slug, name:{ar?,en?,fr?}, icon_key, colour, position, url}`. Translation maps are exact-locale: A uses the existing copy-pending pattern for missing prose; never Arabic fallback in en/fr. Colours/icon keys are presentation metadata, not client prose.

## Home

`SiteEditor::publicHome()` / HTML `homeSections`: enabled blocks in position/id order, production copy approval unchanged. Each block retains `{kind, position, text:<exact locale object>, items:[]}`.

- `categories`: `items:CategoryCard[]`, plus compatibility `category_sections:[{category:CategoryCard,courses:CourseCard[]}]` (12 courses maximum per category).
- `category_sections`: same category_sections shape and category items; categories ordered by position/id. Parent category includes active descendants. Empty category is retained with `courses:[]`.
- `featured_courses`: `items:CourseCard[]`, selected IDs in editor selection order, listed only, maximum 12.
- `latest_courses`: `items:CourseCard[]`, latest created_at then id descending, maximum 12; selection does not filter latest.
- `featured_instructors`: existing consented/approved public instructor shape, no private user/contact fields.
- hero / testimonials / call_to_action retain existing contracts. No invented default editorial copy.

## Public routes (HTML + Accept: application/json)

- `GET /{locale}/categories`: HTML `public.categories`; data `{categories:[CategoryCard + {programs_count,courses:CourseCard[],children:<same shape>[]}]}`. Counts include active descendants, courses capped at 4 per node. Tree omits inactive nodes and their descendants.
- `GET /{locale}/categories/{slug}`: HTML `public.category`; `{category:CategoryCard,subcategories:CategoryCard[],programs:<Laravel paginator of CourseCard>,filters, categories:<tree>}`. Active descendants included; URL category takes precedence over query category_id.
- `GET /{locale}/programs`: HTML `public.programs`; `{programs:<Laravel paginator of CourseCard>,filters,categories:<tree>}`. 12/page. Existing q, state, category_id, level, age_range, language, price retained; `availability=coming_soon|registration_open|full|started`, `sort=newest|title|code` (default code). Parent category filter includes active descendants. Language means title availability as in 010; no fabricated teaching language metadata. Exact-locale title sorting, stable id tiebreak.
- `GET /{locale}/programs/{slug}`: HTML `public.program`; existing program/cohorts/plans/schema/reviews/courseFaqs/curriculum retained. Add `course` = CourseCard + `{audience,reference_time,teaching_method,units:[{title,summary}],instructors:<public profiles>[],notify_url,proposed,next_programs:[{code,title,url}],prerequisites:[{code,title,url}]}`. JSON returns `{course}` only. Catalogue prose values are strings for current locale (empty when absent). Units expose only title/summary, never lessons, assessments, staff_notes or importer provenance. Approved non-waitlist/private states and inactive category branches return 404. `notify_url` is POST `/programs/{id}/waitlist` with CSRF + student_id: approved adult student for self, or guardian for own approved child; guests log in first. ProgramPolicy + EnrollmentService reject child self-service, unrelated students and private states; repeat interest creates one record, no seat/invoice. Only consented approved teacher profiles can appear; only listed prerequisite/next-course titles are returned.

HTML keeps Eloquent program objects where legacy templates expect them; on `/programs`, `categories` is the legacy flat Eloquent collection and `categoryTree` is the new nested array. JSON `categories` is always the tree. Category page HTML retains its category model and adds array subcategories/categories/filters. New categories index supplies the tree as categories; A must create `public.categories` (absent at C handoff).

JSON uses explicit allowlisted cards. Home/tree/course/filtered JSON catalogue data is cached with locale/path/validated-filter/site-revision keys; canonical APP_URL pagination omits unvalidated query data. JSON bypasses HTML body caching; HTML query/auth/error/Inertia safeguards remain. Model changes including HomeSection save/delete rotate the shared revision, also after commit. No CSRF/session/personal data is cached in these payloads. Empty home composition/selection semantics and production block/copy approval gates remain unchanged.

## Import and safety

`python scripts/catalogue/parse_catalogue.py` reads catalogue.txt + toc.json and writes programs.json + parse-report.md. Optional `--handbook` defaults to the permitted ../affidah/handbook/programs.json, used only for 52 existing en/fr titles and legacy field hashes; runtime import needs no old project access. Reproducing that enriched artifact requires the same handbook source. Body Arabic source slices are preserved verbatim, including line breaks; TOC comparison ignores diacritics only for heading matching (QR08 differs). Assessments/decision/next-step/reference source stays in staff_notes.catalogue.

`php artisan afiidah:import-catalogue [--dry-run]` validates the artifact/source hash/verbatim strings and reports created/updated/unchanged/preserved/state-conflict counts. Dry-run performs the exact import inside a rolled-back transaction with model observers disabled, leaving no persistent database/cache changes. Real import is atomic, serialized with SettingLock, matched by code; repeat reports zero changes. Existing department_id and lesson arrays/keys remain intact. Catalogue units are in content.units[i].{title,summary}; audience/reference_time/teaching_method are locale maps in content. proposed is content.proposed, next_programs is a code list. No invented lessons are created for six proposed cards.

New nullable JSON `programs.catalogue_baseline` and `categories.catalogue_baseline` store source-value SHA-256 per field path, are not fillable, and are hidden from model serialization. First import fills missing/matching handbook fields; subsequent import replaces only unchanged source-owned values. Admin translations, structural unit edits, lessons, prerequisites and state win. Unmatched hand-edited/reordered units receive no potentially mismatched summaries and remain unchanged on repeat. Only new records/provably untouched handbook drafts initialize through draft -> in_review -> approved + waitlist. Existing state conflicts are reported, never forced. No pricing/cohort/teacher/seat/provider data is seeded.

Eight root categories include source page 3's السنة النبوية plus four Qur’an children (12 catalogue categories). Existing eight bridges keep IDs/department_id; three new departments cover proposed Sunna/biographies/knowledge. Config supplies presentation icon keys/colours/order; existing edits win. Existing 52 required prerequisite lists are retained. New AQ02 -> AQ01; SR02 -> SR01; MQ01 -> FQ01 + QS02. Alternatives/recommended next-step references are advisory links, never additional mandatory AND gates or reverse prerequisite cycles. Latest uses created_at then id descending (no approved_at exists).

## Local verification and import (3 Nov 2026)

Private pre-import snapshot of departments/categories/programs saved in ignored storage/app/private. Only migration `2026_11_12_000100_add_catalogue_provenance` was applied to the local application database; no general migrate/seed ran. Runtime database is XAMPP **MariaDB 10.4.32**.

| Run | Programs created | Updated | Unchanged | Categories created / updated | Approved + waitlist |
|---|---:|---:|---:|---:|---:|
| Local dry-run (rolled back) | 6 | 52 | 0 | 4 / 8 | 55 / 58 |
| Local import | 6 | 52 | 0 | 4 / 8 | 55 / 58 |
| Local repeat | 0 | 0 | 58 | 0 / 0 | 55 / 58 |

All 58 codes are present and assigned; existing 3 DEMO programs/categories remain (61 total programs, 15 categories). Imported Qur’an subtree has 19 listed programs; AQ02 exposes four public unit summaries and its AQ01 prerequisite link. Legacy lesson arrays and department IDs are preserved. DemoSeeder uses DEMO-011 codes and separate categories; no change or application demo re-seed was needed.

**BLOCKED: owner**: pre-existing AR00 in_review / waitlist=false, AR01 registration_open / waitlist=false, QR08 registration_open / waitlist=true were preserved. AR00 stays non-public; 57 catalogue programs are publicly listed, of which 55 have availability=coming_soon. Decide changes through normal admin workflow. Source card existence is not academic/editorial or registration readiness approval. Missing en/fr proposed titles/catalogue prose require reviewed owner copy.

Twelve new feature tests cover 58-card/232-unit verbatim data; dry-run/cache neutrality; idempotence/preservation/legacy bridge/atomic rollback; all public readers/descendants/counts/filters/sort/pagination; coming-soon/listing/approval/absence of private content; exact-locale units/copy; generated cover metadata; instructor consent revocation; new editor kinds/policies; family/child/idempotent interest without seats/invoices; cache invalidation/HTML-JSON isolation/validated queries. Existing 011 exact card-key assertion was expanded to the explicit 012 allowlist; no leakage assertion or existing test was weakened/removed. Final suite/graph/quick totals: STATE.md.

## Not verified

A integration/new categories HTML/generated covers/live-home composition/locale JSON/screenshots/accessibility; build/current bundles/fonts/Lighthouse/full driver check/commit; browser at 360/768/1280 ar/en (also fr parity); MySQL 8/hosting query plans/limits; owner protected-state/copy/academic/pricing/legal/provider/launch approval. A's exact work is listed in 012/tasks.md Requests and STATE.md. No deploy or real provider call occurred.
