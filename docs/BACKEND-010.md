# Spec 010 backend contracts (2 Nov 2026)

Local only. C owns PHP/data/tests/docs; A owns all frontend folders. New UI is not delivered by these JSON endpoints.
Session + CSRF apply to writes. Private routes require approved authentication and staff-like accounts require confirmed 2FA.
JSON callers send `Accept: application/json`; validation is 422, denied policy 403, missing/not-public resource 404, stale builder revision 409, missing staff 2FA 423.
There are no new environment keys or real provider calls. Apply the additive 2026_11_10 migration locally before using these contracts.

## Reviews, saved courses, progress and questions

| Method/path | Input / result |
|---|---|
| POST /courses/{program}/reviews | `{rating:1..5,body:string<=2000}` -> 201 `{id,rating,body,status:'pending'}`. Never accept status from the caller. |
| GET /admin/reviews | Optional `status=pending|approved|hidden,page`; 20-row paginator; reviews.manage. |
| POST /admin/reviews/{review}/moderate | `{action:pending|approved|hidden}`; audited; reviews.manage. |
| GET /{locale}/data/courses/{slug}/community | Listed course only. `{count,average:null|number,reviews:[{rating,body,display_name,date}],faqs:[{question,answer}]}`. Latest 20 approved reviews, up to 50 independently published FAQ items. |
| GET /{locale}/data/instructors/{profile}/rating | Current consented/approved public profile ID -> `{count,average}` over distinct courses taught in its circles. |
| GET /saved-courses | Own listed courses only, 20-row paginator of id/slug/title/summary/state; student only. |
| PUT /saved-courses/{program} | `{saved:boolean}`; idempotent; listed course; own student ID always comes from authentication. |
| GET /continue-learning | Student only; `{courses:[{program_id,title,last_lesson:null|{key,title},progress_percent,next_session:null|{id,starts_at}}]}`. Up to 50 current active courses. |
| GET /courses/{program}/questions | 20-row paginator; current active asker sees only their rows; assigned teacher or questions.manage sees the course inbox. |
| POST /courses/{program}/questions | `{question:string<=3000}`; active student; 10/minute. Assigned circle teachers receive the existing private outbox event. |
| PUT /course-questions/{question} | `{answer:string<=5000,publish:boolean,faq?:{ar,en,fr:{question,answer}}}`; assigned teacher/admin. Publication requires all three independent FAQ translations. |

Review eligibility: approved adult student with an active/completed enrollment in that course. A database unique key plus account lock prevent duplicates.
Children cannot review; existing child-linked/suspended/deleted accounts disappear from public reviews and aggregates. Names use first name + last initial;
no student IDs/email/guardian data is public. Staff review submitted prose before approval; this is not a general PII detector for text an adult types.
Instructor ratings count a course review once even when the teacher has multiple circles. Only public approved reviews contribute.
Continue learning uses the last existing published lesson key whose progress row was updated, not a browser-view tracker. Deleted/draft keys never count.
Progress denominator includes published database lessons plus existing handbook lesson keys. Only active unexpired seats in planned/started circles count.
Next session is UTC, scheduled and not ended. Pausing/expiry/reassignment is checked on every request; no stale dashboard cache is used here.
Questions remain private even after publication: public FAQ text is a separate teacher-authored object. No original question, answer, author ID or child name is copied to the public response.
Children may ask; answer notifications route to the guardian through the existing outbox. Guardians have no new question reader or reply permission.
New events are `course_question` and `course_answer`; no question text enters a notification. Private privacy exports include only the subject's saves/reviews/questions.

## Settings and editorial composition

| Method/path | Input / result |
|---|---|
| GET /admin/settings | `{registry,values}`; settings.manage. |
| PUT /admin/settings | `{values:{<registered-key>:value,...}}`; same response. Unknown keys fail. |
| GET /admin/home-sections | `{kinds,sections}` ordered list; home.manage. |
| PUT /admin/home-sections | `{sections:[{kind,enabled,copy_approved,content:{ar,en,fr:{title?,body?,button_label?,button_path?}},selection:[integer IDs]}]}`; whole-list replacement, <=30 blocks/50 selections per block. |
| GET /{locale}/data/site | `{settings,sections}` with exact-locale text and enabled/production-approved sections only. |
| GET /admin/pages | Optional `slug,page`; version history, newest first, 20 rows; pages.manage. |
| POST /admin/pages/{slug}/drafts | `{titles:{ar,en,fr},bodies:{ar,en,fr}}`; creates a new immutable revision; never updates an old revision. All language keys must be present, drafts may contain null. |
| POST /admin/pages/{page}/publish | `{owner_approved:boolean}`; page ID; all three titles/bodies required. Previous published version becomes archived. |
| GET /{locale}/data/pages/{slug} | Current published exact-language `{slug,version,title,body}` only; drafts/history/author IDs are private. |

Registry: name/contact_address/footer/seo_title/seo_description = localized plain text; contact_email = email; contact_phone = short plain text;
logo/favicon = existing local `/brand|icons/<safe-name>.png|jpg|jpeg|webp|ico` references; social_links = bounded HTTPS Facebook/Instagram/YouTube/Telegram/LinkedIn URLs;
languages = distinct nonempty subset of ar/en/fr, always including ar. Currency remains EUR. There is no remote asset fetch or public-folder upload in this run.
Settings cache lasts 300s and is forgotten before/after committed writes; public HTML revision also rotates. No internal editor mutex key is exposed.
Enabled languages govern public routes, sitemap/robots, private locale changes and private fallback; A must use siteSettings.languages for the selector.
Shared `siteSettings` is available to Inertia and public Blade views. Public manifest reads the configured name. SEO/footer/logo rendering still needs A consumption.

Home kinds: hero, categories, featured_courses, featured_instructors, testimonials, call_to_action. Title translations required on enabled blocks.
Text is plain text, never raw HTML; button paths are local path-only URLs. Categories must be active/show_on_home; selected courses must be listed;
selected instructors must retain consent and approval. Hidden blocks never enter the public sections contract. Production additionally requires per-block copy_approved
and existing PUBLIC_SITE_COPY_APPROVED. PUT is serialized whole-list replacement (last accepted editor wins); it is not builder autosave.

Content slugs: about, methodology, faq plus PublicSite::POLICIES. Bodies are plain text; render escaped with preserved newlines.
Legal publication requires super_admin explicitly attesting owner_approved=true for that exact version. This does not enable registration's separate configured legal/guardian consent gate.
Production promotional pages still require PUBLIC_SITE_COPY_APPROVED. Nothing is seeded or approved by this run.
PublicSiteController supplies `contentPage`, `homeSections`, `reviews`, `courseFaqs`, `curriculum`, and shared `siteSettings` to the existing Blade responses.
**A must replace hard-coded composition with these props. Legacy policy checklist HTML stays 404 in production until A deliberately renders the reviewed page body.**
Only the reviewed policy JSON contract can currently serve approved content in production; do not remove that HTML guard before replacing the checklist.

## Reports, activity and CSV users

| Method/path | Input / result |
|---|---|
| GET /admin/reports | Required `from,to=Y-m-d` (inclusive UTC dates, <=1 year), optional `category_id,format=json|csv`; reports.view. |
| GET /admin/audit | Optional `event,log,actor_id,from,to,page,format=json|csv`; audit.view; 25-row JSON paginator, newest first. |
| POST /admin/users/import | `{csv:string<=512000 chars,dry_run:boolean}`; users.transfer; <=200 rows, 5 requests/minute. |
| GET /admin/users/export | Optional `after_id>=0,role=student|guardian|teacher`; users.transfer; <=5000 adults ordered by ID. Next batch uses the last exported ID. |

Reports: enrolments are seats created within the interval, split by current status; completion is completed seats / that cohort of new seats (not lesson mastery).
Revenue is cash capture in the interval minus refunds created in the interval, including refunds of earlier captures; may be negative. EUR integer cents only; no VAT/net-profit claim.
Attendance rate is present-or-late / recorded attendance rows of noncancelled sessions starting in the interval, not expected roster attendance.
Teacher load counts those sessions and scheduled minutes; no claim of actual delivered teaching time. Five aggregate SQL queries, invariant with row count;
SQLite exercises julianday duration, MySQL uses TIMESTAMPDIFF. Representative MySQL 8 EXPLAIN/hosting timings remain unmeasured.
JSON includes explicit counts/denominators, null rates for empty populations, filters, UTC/currency labels. CSV has metric/value rows, including status counts and teacher load.
Activity exposes only ID/log/event/subject type+ID/actor type+ID/date. Description and arbitrary properties are always excluded, including in CSV; old entries can contain secrets.
Audit CSV is capped at 5000 current filtered rows; use date filters for larger sets. No unlimited export endpoint.
Every CSV neutralizes leading whitespace/control/formula markers; UTF-8 BOM + quoted CSV, no credential columns. Staff exports are private/no-store and audited.

Import header must be exactly `name,email,role,locale`; roles limited to student/guardian/teacher, locales ar/en/fr. No child linking, password/status/permission/approval input.
Dry run returns `{dry_run,rows,valid,errors:[{row,fields}],created:0}`, with no writes. Actual import rechecks duplicate emails under a shared import mutex and commits all rows or none.
Case-insensitive duplicates include soft-deleted identities. Accounts start pending with random unusable-by-operator passwords; no password email, automatic approval or consent is fabricated.
Existing approval/reset/onboarding must be completed explicitly. Export has ID/name/email/role/locale and excludes children; it is intentionally not a lossless re-import format.

## Custom staff roles and existing screens

| Method/path | Contract |
|---|---|
| GET /admin/roles | Super admin only; `{permissions,roles,screens}`; exact screen-prefix matrix is returned. |
| POST /admin/roles | `{name:staff_<identifier>,permissions:[registered names]}`; 201. |
| PUT /admin/roles/{role} | `{permissions:[...]}`; custom roles only, immutable identifier, base roles protected. |
| PUT /admin/staff/{user}/role | `{role_id}`; custom role only; adult non-super target, never self/child; one role/account, direct permissions cleared, DB sessions revoked. |

Only super_admin defines/assigns roles, so user administration cannot escalate its own permissions. Every change is audited.
Custom staff login uses the admin portal, requires 2FA and cannot disable it. /dashboard redirects them to account security; authorized destinations are in navigation.
`dashboard.view` explicitly grants the complete admin statistics/dashboard; omitted unless intended. New JSON editors are not added as fake UI navigation pages.
Base admin/super_admin keep existing permissions. Custom staff use Spatie permissions; old admin role middleware admits them only with the additional fail-closed screen guard.
Model Gate prechecks enforce the same permission before existing policies; own privacy create/view retains the family policy. Existing policies still enforce staff-target protection and ownership.
New unregistered admin/teaching routes deny custom staff by default. New staff badges/shared counts require their own screen permission.

| Permission | Screen family |
|---|---|
| dashboard.view | /admin, /dashboard/stats (full admin aggregates) |
| courses.manage | /admin/programs, /admin/course-builder, /admin/cohorts, /admin/enrollments, /teaching/content; includes course scheduling/pricing through Studio |
| teaching.manage | /teaching sessions/assignments and corresponding model policies |
| users.manage / users.transfer | /admin/users + /admin/people / explicit import+export (more specific prefixes win) |
| payments.manage | /admin/payments, /admin/plans, /admin/coupons |
| forms.manage / certificates.manage / privacy.manage | form inbox+support / certificate policies / staff privacy reviews |
| translations.manage / categories.manage / instructors.manage | existing translations / categories / instructor moderation |
| reviews.manage / questions.manage | review moderation / course question inbox+answer |
| settings.manage / home.manage / pages.manage / templates.manage | corresponding new editors |
| reports.view / audit.view | corresponding new read/export screens |

## Audit fixes and adapter endpoint map

Teachers can now create a builder draft; `program.created_by` records the owner. They edit only their own builder drafts, submit for review,
then become read-only until staff revises it to draft. They cannot approve/publish/unpublish/revise, price, schedule or duplicate through the staff door.
Legacy assigned-program content behavior remains; opening a legacy course in Studio is read-only until staff duplicates it. No backfill guesses historical authorship.
Builder and legacy admin payloads already expose descriptions.ar/en/fr; A must bind all three and never silently fill en/fr from Arabic.

Current adapter files were read only. All five presently call real fetch endpoints; component integration is not established by that observation.

| Adapter | Real backend methods; wiring notes |
|---|---|
| dashboardAdapter | GET /dashboard/stats; role-specific shapes in REDESIGN-BACKEND.md. Use GET /continue-learning for the new card. |
| assistantAdapter | GET /assistant; PUT /assistant/consent; GET /assistant/conversations/{id}; POST /assistant/stream (POST SSE). Config-off/owner gates unchanged. |
| courseBuilderAdapter | GET /admin/course-builder/templates; POST base; GET/PATCH /{program}; POST /structure,/lessons[/{lesson}],/cover,/schedule,/pricing,/transition,/duplicate; GET /preview,/cover. PATCH /extras; POST /attachments/{lesson}; DELETE /attachments/{lesson}/{file}; POST /images. New missing image readers implemented: GET /images/share_image and /images/gallery/{index}. |
| categoriesAdapter | GET/POST /admin/categories; PUT/DELETE /{category}; POST /reorder `{ids}`. Actual response tree uses names/descriptions/children. |
| instructorAdapter | GET/PUT /account/teacher-profile; POST /photo; GET /cities?q=&country=; GET /admin/instructor-profiles; POST /{profile}/moderate `{action:approve|hide}`. |

Audit P2/P4/P5/P6 backend gaps discovered in this tree are now covered by real read contracts:
- GET /{locale}/categories/{slug}: HTML or JSON with category + 12-row listed-course paginator; inactive category 404.
- GET /{locale}/instructors: HTML or JSON, 12 rows; category_id/language/city/country filters; current consent+approval only.
- GET /{locale}/instructors/map: <=500 minimal city pins + truncated boolean; optional south/north/west/east bounding box, all four bounds required.
- GET /{locale}/instructors/{slug}: HTML or JSON profile/rating/listed courses. No account/email/user ID/original-photo path is serialized.
- GET /{locale}/programs/{slug}/preview/{lesson}: one published free-preview lesson only; GET /files/{file} rechecks the same gates on every download.
- GET /{locale}/programs/{slug}/cover; GET /{locale}/category-images/{id}: current listed/active object, opaque private files, no-store.
- Existing /{locale}/programs accepts category_id, level, age_range, language, price=free|paid plus q/state/page. Null price never means free.
- Public course query now includes category/tags/extras; curriculum prop contains published metadata and authorized preview URLs only, never locked bodies or staff_notes.

Remaining UI work: new 010 adapters/screens; use review/FAQ/settings/page props, remove local fake instructor biographies/claims in the finder,
replace A's direct DB/fallback composition with the bounded real endpoints and exact-language data. No A-owned file was changed here.
Age/level labels need reviewed client translations rather than Arabic fallback. Request those under owner decisions; no wording is invented.
No quiz engine, paid private meetings, paths/bundles/installments, remote logo loader, ranking/recommendation engine or front-end screen route is supplied.

## Not verified

A integration/locale merge and public HTML consumption, all browser widths/locales/keyboard/contrast, production policy renderer, current bundles/full driver check/commit;
application DB migration, MySQL 8 locking/EXPLAIN, large-account export memory/hosting limits, real mail/queue delivery and owner publication/legal/content decisions.
No deployment, external-key request, seed, server start or application database mutation occurred.
