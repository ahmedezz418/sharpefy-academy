# 008 backend contracts (Codex -> Antigravity)

Local only, 2 Nov 2026. No UI, build, browser or live-provider result is asserted here.
Use `Accept: application/json` plus Laravel CSRF/session headers for JSON and multipart requests.
All endpoints require an approved signed-in account; staff 2FA applies. Never render assistant output as HTML.

## Navigation and statistics
- Inertia `navigation`: groups `{key,label,labels:{ar,en,fr},items}`. Items have `key,href,icon,label,labels,keywords,permission,badge_source,badge,action`.
  Icon keys are offline Iconify names. `permission` describes the existing role/adult guard; it is not a client-side authorization substitute.
  `action=assistant.open` opens the panel. Other items navigate. Store group collapse state locally; the active group opens.
  Only implemented routes are included. People/teachers/approvals share users; invoices/payments share payments; prices live inside programs.
  Activity/reports/general settings/backup screens have no route yet and are omitted. No dead or unauthorized placeholders.
  Children get no billing/requests/privacy/assistant link; staff without 2FA get security only.
- `GET /dashboard/stats`: role-specific cached JSON with `role,generated_at,cache_seconds:30,currency:EUR,reporting_timezone:UTC`.
  UTC calendar windows are explicit; format session timestamps in the viewer's zone.
  Admin: users, pending_approvals, revenue[7|30|90] `{gross_confirmed_cents,previous_cents,delta_cents}`, 30 zero-filled revenue_series `{date,cents}`,
  seats_filled (pending/active/paused), seat_capacity, sessions_today (up to 12), awaiting_transfers, open_requests (new/reviewing), submissions_waiting, attendance_rate.
  Revenue is gross confirmed capture by confirmed_at, including subsequently refunded captures; it is not net income or an accounting report.
  Attendance is present+late / present+late+absent records over the last 30 days; no recorded denominator returns null.
  Teacher: sessions_today, attendance_to_mark (missing active-student records in ended noncancelled sessions in last 30 days), submissions_waiting,
  attendance_rate, class_progress `{cohort_id,name,students,percent}`. Only currently assigned active circles.
  Student: next_session (minimal IDs/number/start/end), tasks_due (up to 12, unsubmitted/needs_redo, including overdue), progress `{completed,total,percent}`,
  encouragement_key. Accepted/submitted work is excluded. No streak or financial data.
  Guardian: children `{id,name,stats:<student shape>}`, invoices_due and amount_due_cents for their own open invoices.
  No join-provider URLs, task instructions, answers, teacher notes, rosters or other-family information.
  Cache keys include role/locale/current family/status/enrolment/teacher-assignment scope before reading cached values; counts may lag 30 seconds.
  Progress, assignments, attendance and daily revenue are batched, without a query per student or session.

## Course builder
Use the existing admin program page or teaching content page as the UI entry. They expose `builder_managed`; no new Vue page is assumed.
All routes below use `/admin/course-builder` (teachers are allowed only for assigned programs despite the prefix).
Staff create/duplicate/schedule/price/transition; assigned teachers may view/preview/edit draft content. Students/guardians cannot access any builder endpoint.

| Method / suffix | Input / response |
|---|---|
| GET `/templates` | staff-only blank/guided template keys, departments, approved teacher IDs/names, timezones |
| POST `/` | `department_id`, optional `template:blank|guided`; returns full data, HTTP 201 |
| GET `/{id}` | full data below; legacy data readable but mutation returns 409 |
| PATCH `/{id}` | `revision`, optional `titles,summaries,descriptions:{ar,en,fr}`, department_id, level, age_range, sessions_count, minutes_per_session, weeks |
| POST `/{id}/structure` | `revision,units:[{id?:integer,titles:{ar,en,fr},lesson_ids:[integer]}]`; exact existing unit/lesson set, plus new units; order is authoritative |
| POST `/{id}/lessons[/{lesson}]` | `revision,course_unit_id,titles:{ar,en,fr},kind:text|file|audio|video,status:draft|published,body?,video_url?,upload?` |
| POST `/{id}/cover` | multipart `revision,upload`; JPEG/PNG/WebP, real image dimensions <=4096, <=2 MiB |
| GET `/{id}/cover` | authorized private cover image; never a public storage URL |
| POST `/{id}/pricing` | `revision,names:{ar,en,fr},price_cents?:integer,sessions_per_month:1..31,group_size:1..30`; creates a plan, empty price remains unsellable |
| POST `/{id}/schedule` | `revision,name,teacher_id,plan_id?,capacity:1..30,timezone,weekdays:[1..7],start_time:HH:mm,start_date:YYYY-MM-DD`; creates circle and UTC/DST sessions |
| POST `/{id}/transition` | `revision,action:submit|approve|revise|publish|unpublish` |
| POST `/{id}/duplicate` | no revision needed; deep-copies source translations/units/content/media into an independent draft, HTTP 201 |
| GET `/{id}/preview` | student field allowlist with draft lesson content; private staff preview, no real student impersonation |

Full data: `program:{id,code,managed,revision,state,department_id,titles,summaries,descriptions,level,age_range,sessions_count,minutes_per_session,weeks,cover_url}`,
`units:[{id,titles,position}]`, lessons (existing ContentService shape + course_unit_id), circles, plans, readiness, upload_limits, last 20 course activity events.
Lesson files retain signed authorized private URLs. Changing kind/attachment cleans old media after commit; copied files have independent paths.
Use published lesson status only when its content is ready; draft status is valid for autosave. Text HTML uses the existing small server allowlist.

Stale revision: **409**, reload/reconcile; never silently retry with a new revision. Validation: **422** with field errors. PHP body limit: **413** using the existing localized upload page.
Direct uploads use existing learning config/MIME/extension limits, and are also subject to PHP upload_max_filesize/post_max_size. Video embeds use the existing approved-host whitelist.
No chunked uploader or server-side media conversion. Existing large-file/range/audio tests remain in the full suite; real Hostinger upload limits need browser/hosting verification.

Readiness: `ready,missing:[{key,step,message_key}]`; step is basics/structure/content/schedule/pricing. Require ar/en/fr title/description, duration,
at least one complete published lesson assigned to a unit, translated unit/lesson titles, planned circle with approved teacher/generated sessions/future start,
and an active same-program EUR plan with an explicit price (zero is allowed only when deliberately entered by staff).
No price, schedule or educational prose is generated by templates or imports.
State machine: draft -> in_review -> approved -> registration_open; unpublish is registration_open -> approved, revise is in_review/approved -> draft.
Full/started courses do not gain new illegal reverse transitions. A builder course with held seats cannot return to draft: duplicate it to preserve current students' content.
Builder-managed courses reject legacy program/content writes, preserving revision and publication rules. Legacy courses keep their old editor and stable handbook progress keys.
Duplication excludes prices/schedules/enrolments/progress/staff notes; copied lessons are drafts. Draft-only editing is intentional; versioned live-course editing is outside 008.

## Bulk import
`php artisan courses:import storage/app/catalogue.json --as=<approved-staff-id> --assets=storage/app/images.zip --dry-run`
Remove `--dry-run` only after reviewing the mapping report. The command validates the whole batch before writing it atomically.
`--mapping='{"code":"reference"}'` maps canonical names to source columns. Output has dry_run/valid/mapping/rows(row/code/valid/errors)/created IDs.
CLI paths must resolve inside this platform; no symlink escape or archive extraction. CSV is UTF-8 comma-separated with a header; JSON is an array of course objects;
XLSX reads the first workbook sheet (shared/inline strings and numeric values), rejects formulas/error cells/DTD/external sheet relationships, and imports raw values, not Excel formatting.
Catalogue <=10 MiB, 1..200 courses; archive <=2000 entries, <=10 MiB per entry, <=50 MiB expanded total; covers <=2 MiB/4096px.
Canonical fields: code, department (department slug), title_ar/en/fr, summary_ar/en/fr, description_ar/en/fr, sessions_count, minutes_per_session, weeks, cover (relative asset path).
JSON may additionally contain units `[{titles:{ar,en,fr},lessons:[{titles:{ar,en,fr},body:"..."}]}]` (text lessons only, sanitized and draft).
Images may be in a folder or ZIP; no SVG/executable images, absolute names or traversal. Unknown columns, including price/state/staff_notes, are rejected for mapping review.
Existing/duplicate codes are rejected; no updates or silent overwrites. Missing translations/content/schedule/prices remain visible readiness gaps.
The owner's real file/images are **BLOCKED: owner**; synthetic CSV/JSON/XLSX/ZIP/folder fixtures do not validate that catalogue.

## Assistant panel
`GET /assistant`: available, consented, consent_version, permitted tool keys, last 20 conversation IDs/dates.
`PUT /assistant/consent`: `{accepted:boolean,version:<exact consent_version>}`. Latest per-user consent governs; revocation deletes that user's conversation store.
`GET /assistant/conversations/{id}`: own same-role redacted turns only; other users and impersonators denied.
`POST /assistant/stream`: `{tool,text?,screen?,conversation_id?,source_locale?,target_locale?}`. Fetch POST SSE with CSRF, using event `delta` `{text}` and `done` `{conversation_id,needs_review:true}`.
The fake response is bounded/validated/redacted and stored before SSE framing; this is not proof of live provider streaming/hosting flush behavior.
Use textContent/Vue interpolation for output. Insertion requires a user's explicit click and then the normal field validation/review; no tool writes course/form/account records.

Tools: explain_screen (navigation item key), find_setting (permitted localized navigation keywords), draft_description (staff/teacher supplied text only),
translate_draft (staff/teacher, existing TranslationDrafter binding, requires translation config enabled; tests bind a fake).
No business-record lookup, teacher material, user directory, family access, attachments, browser history or arbitrary client context enters the provider.
No personal data should be pasted: redaction covers account/own-child identifiers, email/phone/URLs/obvious keys; it is a heuristic, not a general PII detector.
Input is <=2000 chars, output <=8000, history <=40 turns (only current request is sent to the fake). Redacted turns are encrypted at rest and included in the adult's private export.
Children and impersonators cannot consent/use/read conversations. Role changes revoke old conversation access. Every successful turn needs human review and is audited without prompt text.
10 requests/minute/user. Shared monthly UTC budget row is locked before any provider call; a positive per-request reservation is charged conservatively even on provider failure.
No concurrency overspend is permitted by the service; real MySQL contention/hosting timing still needs independent verification.
Default ASSISTANT_ENABLED=false and monthly cap=0. Fake can run only in local/testing; Claude/OpenAI/Gemini HTTP adapters are built and tested with fake responses, all config-disabled with blank model/key and no approved request cost bound.
Real activation needs driver enablement, ASSISTANT_REAL_PROVIDERS_APPROVED, model/key and an owner-reviewed worst-request EUR cost bound <= request_reservation_cents. Bound covers <=16000 prompt bytes including protocol overhead and <=512 output tokens; the service reserves before HTTP. No model/rate/FX assumption or credential is seeded. Owner provider/cap/model-cost/privacy-retention approval and live validation remain separate gates.

HTTP contracts: OpenAI Responses (store:false, no tools), Claude Messages and Gemini generateContent; fixed official hosts, no redirects/retries,
5s connect/20s request timeout, <=64KiB response envelope, text-only completed responses, <=8k output chars. Unknown tool-call output is never executed.
Provider bodies/keys are suppressed from exception chains. Upstream responses are buffered before bounded SSE framing, not token-level live streams.
Reviewed from [OpenAI Responses reference](https://developers.openai.com/api/reference/python/resources/responses/methods/create),
[Claude Messages reference](https://platform.claude.com/docs/en/api/messages/create) and
[Gemini generateContent reference](https://ai.google.dev/api/generate-content). Fake HTTP tests validate shapes; no live contract/billing claim.

## Not verified
Spec 010 extends these contracts with reviews/saves/resume/Q&A, editorial settings/home/pages/templates, permissioned reports/activity/users transfer/custom roles,
owned teacher drafts and public discovery/preview/media audit fixes. Exact endpoint and adapter map: [BACKEND-010.md](BACKEND-010.md).
Antigravity UI wiring/locale JSON merge, production build/current bundles, browser/device/accessibility/SSE flush, actual MySQL 8 contention,
Hostinger upload/import scale, owner's catalogue/AI/privacy decisions, real provider/translation delivery, launch/UAT. See STATE for exact browser steps.
