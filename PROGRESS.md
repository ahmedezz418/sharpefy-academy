# Afiidah platform: progress (history; read `docs/STATE.md` first)

Authority: `BRIEF.md` (the build brief) and `../../AFIIDAH_Masterplan_AR.md`.
Last updated 2 Nov 2026 (Codex continuation). Everything here is local; nothing is deployed.

## Run it locally

```
php artisan migrate
php artisan db:seed --class=DemoSeeder      # local only; prints one random password for every demo account
php artisan afiidah:import-handbook          # the 52 handbook programs, as drafts (idempotent)
php artisan serve --host=127.0.0.1 --port=8091
npm run build                                # also checks that ar/en/fr have identical keys
php artisan test                             # current evidence in docs/STATE.md
python scripts/add-locale-keys.py            # adds UI keys to ar/en/fr from one table (keeps them in step)
```

Demo accounts (`@afiidah.test`): `super`, `admin`, `teacher`, `student`, `guardian`, `pending`, plus the child `child.demo`.
Sign-in pages: `/login`, `/teacher/login`, `/admin/login`.
Production super admin: `php artisan afiidah:make-super-admin <email> "<name>"` (asks for the password).

## Phase 1 (foundation): done

Sign-in per role, approval flow, guardian and child accounts, impersonation with audit, admin users screen, app shell
(icon rail, mobile drawer), ar/en/fr. See git history.

## Phase 2 (academic core): done, except the items under "Not done"

- Tables: departments (the handbook's 8), programs, plans (no prices: a client decision), cohorts, class_sessions, enrollments, waitlist_requests.
- **Program state machine** (masterplan Ãƒâ€šÃ‚Â§13.5): draft ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ in review ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ approved ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ registration open ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ full / started ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ closed ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ archived. `state` cannot be mass-assigned; only `transitionTo()` changes it, and only along the allowed moves.
- **Handbook import** (`afiidah:import-handbook`): 52 programs, en/fr titles included, Arabic descriptions only (nothing invented). Re-running updates the handbook text but never `state` or `waitlist_only`. Teacher-only material (`staff_notes`) is kept in a separate column and is never selected into any student response (tested).
- **Cohorts and sessions**: an admin adds a circle (teacher, seats, weekdays, time, zone, start date) and the full session schedule is generated. The rule is wall-clock in the cohort's zone, so a daylight-saving change moves the UTC time and never the time students see (tested across Paris DST).
- **Enrolment**: capacity decided under a row lock; the (cohort, student) unique key makes a reload harmless; waitlist when full; a freed seat goes to the first in line; `waitlist_only` programs never give a seat. Students enrol themselves; a guardian only their own children; an admin enrols straight to active but never into a draft.
- **Screens**: admin programs (search, filters, state moves, edit titles/description, add circle), circle page (sessions, enrolled students, change status, enrol), student/guardian catalogue (open programs only, seats left, "notify me"), student/guardian/teacher dashboards (next session with its time zone; join button disabled with the masterplan's message until a meeting provider exists).
- Tests: 43 passing (incl. DST, capacity, waitlist promotion, ownership, no leakage of teacher material, importer idempotency).

## Phase 3 (money): done, with the gaps listed below

- **Gateway interface** (`app/Payments`): `PaymentGateway` with Stripe, Mollie, bank transfer and a fake (dev/tests only, refuses to run in production). A new gateway is one class plus one entry in `config/payments.php`. A gateway is offered only when enabled **and** fully configured; Stripe and Mollie are off until keys exist.
- **Payment statuses** (masterplan Ãƒâ€šÃ‚Â§13.6): processing, confirmed, failed, cancelled, partially refunded, refunded, as a state machine. A late "failed" cannot undo a confirmed payment; a failed one cannot be revived.
- **Success is only ever decided by** a verified webhook or an admin confirming a bank transfer. The page the customer returns to confirms nothing (tested).
- **Webhooks**: one endpoint per gateway, CSRF-exempt, throttled. Stripe signature verified; Mollie is verified by asking Mollie's API for the real state; the delivery record shares a transaction with the work, so a failure is retried and a replay is a no-op. Amount mismatch is never accepted. Unknown or other-gateway payment ids are ignored.
- **Invoices**: one per enrolment per calendar month, sequential gap-free numbers (`AFI-2026-000001`, under a row lock), the month's session count shown, a snapshot of what was sold. A child's invoice is billed to the guardian; a child cannot open billing. A printable page replaces PDF (see gaps).
- **Subscriptions**: created when the first invoice is paid; manual monthly payment; `auto_renew` exists and is off. `afiidah:bill-subscriptions` (scheduled on the 20th) invoices next month for active subscriptions and skips months with no session; re-running adds nothing.
- **Coupons and supported seats**: percent or fixed, expiry, max uses, one coupon per invoice, none while a payment is in progress; a supported seat is tied to one person. A 100% code settles the month without a gateway.
- **Refunds**: full or partial, asked of the gateway first, books change only if it agrees; a full refund voids the invoice and leaves the seat to the admin.
- **Screens**: student/guardian billing (invoice cards, pay dialog, bank instructions, code field, printable invoice), admin payments (filters, summary, confirm/reject transfer, refund, duplicate-payment flag), admin coupons, plans and prices on the program page, plan choice on the circle page.
- **Prices**: none seeded. A plan without a price creates no invoice (client decision).

### Checked end to end in a real browser (fake gateway, measured not screenshots)

Guardian sees the child's ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬39.00 invoice with 8 sessions in November, applies `WELCOME25` (ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬29.25), picks "Test payment" (Stripe and Mollie correctly hidden), pays on the hosted page, returns to a "Payment confirmed" notice; the database shows invoice paid, payment confirmed, enrolment active, one subscription, one webhook record. Admin payments/coupons/program/circle pages: no horizontal scroll at 390px in ar, en and fr.

## Checked in a real browser (measured, not screenshots; the pane was hidden)

- 390px, Arabic and English (French on the catalogue): no horizontal scroll on admin programs, a program, a circle, users, student dashboard, catalogue.
- Student sees "Tuesday 3 November 2026, 08:30 PM GMT+2" for a 19:30 Paris circle (correct: CET, Cairo is UTC+2).
- Admin program page offers exactly the legal state moves, in ar and en.

## Not done (be honest)

- **Real Stripe and Mollie calls were never made.** Webhook signature checking (Stripe) and the Mollie flow (against a stub) are tested offline; creating a checkout and refunding need a test-mode run with real keys and a public HTTPS URL for webhooks. Do this before going live.
- **VAT / EU consumer tax** is not handled. Prices are treated as final. The client and an accountant must decide this before any real charge.
- **Invoices are a printable page, not a PDF file.** dompdf cannot shape Arabic correctly; the browser's "save as PDF" gives a correct file. A server-side PDF needs a different renderer.
- **Email + in-app events now exist (005)**, queued with log-mail tests; real SMTP/receipts delivery requires owner setup/test. **No chargeback/dispute handling.** **Auto-renewal is not built** (flag only).
- **Supported-seat requests now exist (005)**: confidential draft form/inbox, audited family-bound approval and person picker. Publishing needs owner privacy/retention/response-time approval.
- A coupon use is counted when applied, not when paid; an abandoned invoice keeps its use.
- **Concurrency** now has a separate independent-process suite (007), locally verified on MariaDB 10.4.32; actual MySQL 8 remains unverified. Default tests still use SQLite memory.
- Levels/ages remain owner-dependent in en/fr; staff 2FA is implemented in 007; real SMTP and iOS/real phone remain untested.
  004 was closed/committed by Claude with its build verified outside the sandbox; browser/device checks remain pending.

## Next

007 local safeguards/runbooks are implemented. The outside driver builds, measures active-language bundles, runs the full check, refreshes graphify and commits. Claude follows 360/768/1280 ar/en/fr browser steps in STATE.md; the owner resolves LAUNCH/UAT/provider/staging/VAT/retention gates. Stop after 007; no deployment or live enablement is authorized by these local results.

## Decisions to confirm with the owner

- Children are auto-approved with their guardian (the brief says every role needs approval).
- The Arabic UI copy is a first draft. Level/age translations to en/fr need the client.
- Prices stay empty until the client decides (masterplan Ãƒâ€šÃ‚Â§10 are test proposals).
- EU VAT treatment of the fees.
- Which gateways to switch on first, and the bank/Wise account details for transfers.

## History
- 2026-11-02: Spec 004 implemented locally in content ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ sessions/tracking ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ assignments order; 99 tests/660 assertions, ar/en/fr parity and 36 Vue SFCs checked; private signed/ranged files, fake/config-off Zoom, family isolation, PCM audio and review hooks documented. Uncommitted: Git staging denied (.git/index.lock). Not verified: production build/full ALL GOOD (Git Bash Win32 5; Vite spawn EPERM), current bundles, browser/mobile, real Zoom and hosting limits/queue. 005-007 not started; resume at the 004 build gate.
- 2026-11-02: Spec 005 implemented locally: queued email/in-app registry/hooks/reminders and versioned consent, config-off Meta/Telegram/DeepL fakes, 11-type conditional form builder/inbox/CSV with private files, draft placement/contact/support forms and family-bound support approval/person picker, four private printable certificate kinds/minimal public verify, human-reviewed translation drafts; 120 tests/815 assertions, quick ALL GOOD (514 ar/en/fr keys), 46 Vue SFCs. Existing pre-005 gzip totals: login 230.7, student dashboard 238.1, admin users 286.2 KiB; seven new pages absent from manifest. No build/commit attempted per override; outside driver handles them and graph refresh (module unavailable here). Browser/real cron/MySQL/providers unverified; SMTP authorization, privacy/retention/response times and final certificate/ijazah wording remain BLOCKED: owner. No deployment, real service call or 006-007 work.

- 2026-11-02: Spec 006 implemented locally: separate Blade/Tailwind site, /ar|en|fr routing/SEO/sitemap/Course JSON-LD, public catalog/schedules/aggregate seats and active owner-priced EUR plans, shared 005 contact/placement renderer and minimal certificate lookup, session-safe guest HTML cache with model/transaction/source/deploy invalidation, eight non-production legal checklists, local fonts/icons and private-safe offline PWA. Full PHPUnit: 134 tests/1391 assertions (006: 14/576); bash + Python quick ALL GOOD, 635 locale keys; no Vue on public architecture. Pre-006 manifest gzip totals: login 232.4, student 238.8, admin users 288.0 KiB; public entry absent, current public sizes unmeasured. Build/commit deferred per override; graph module absent. Browser/device/CLS/Lighthouse/real providers unverified; public/en/fr/legal/operator/consented-profile copy and domain remain BLOCKED: owner. No deploy, real external call or 007 implementation.

- 2026-11-02: Spec 007 local implementation: enforced Fortify staff QR/OTP/recovery/password-confirm; security/CSP/rate-limit/rotation guards; versioned registration/guardian consent and family-scoped queued ZIP exports/deletion review; one active gateway per locked invoice and free-payment replay safety; native auth, selective Vuetify utilities/runtime safelist and lazy locale packs; config-off private dump/storage backups with verified fresh-directory restore, heartbeat/health and staging prepare/deploy/rollback/UAT/launch runbooks. Full SQLite PHPUnit 151 tests/1635 assertions; real MariaDB suite 6 tests/38 assertions, CSS 2 tests, 668 locale keys, 50 Vue SFCs, both quick checks ALL GOOD. Corrected existing pre-007 gzip: login 244.3/student 250.7/admin users 299.9 KiB; public 5.7 KiB + fonts; new 007 bundles absent. Anonymous audits: no security advisories; 3 abandoned dev-only locale dependencies documented unsuppressed. No build/commit/browser/deploy/real-key calls; driver/browser/owner/MySQL 8/staging gates remain.

- 2026-11-02: Spec 008 C backend implemented locally: role/adult/2FA navigation registry/Inertia metadata; scope-aware cached batched dashboard stats; revision-locked draft course builder/readiness/tree/media/deep-copy/templates/private preview/schedule/pricing/original state rules; bounded atomic CSV/XLSX/JSON + folder/ZIP import/dry-run mapping; config-off Claude/OpenAI/Gemini HTTP adapters tested with fakes plus local fake assistant with consent/redaction/encrypted owned history/private export/read-only tools/SSE/rate/global cap/audit. Full SQLite suite 178 tests/2232 assertions (008 adds 27 tests); portable quick ALL GOOD, 50 backend ar/en/fr keys (A must merge final Vue key); graph updated (3107 nodes/6056 edges/295 communities, AST-only). A-owned folders untouched by C; A visuals/Claude browser/build/budgets/commit remain pending. Owner catalogue/type/provider/cap/privacy/prices and prior launch gates remain open. No build/commit/deploy/server/application-DB migration or real-key calls.

- 2026-11-02: Spec 010 C backend: moderated adult course reviews/instructor aggregates; idempotent saves/current-seat resume/private Q&A with independent FAQ; typed cached settings/home composition/versioned pages with legal gate; five-query UTC cash-net-refunds reports/CSV; custom Spatie staff matrix with old-route/model guards/2FA/audits; safe live template overrides/preview/reset; secret-free audit reader/CSV and bounded atomic pending-only users CSV; teacher-owned drafts and missing public discovery/filter/preview/media audit readers. 35 new feature tests; final SQLite suite 225 passed/2737 assertions, portable quick ALL GOOD (927 current Vue keys), 12 new PHP ar/en/fr keys; graph refreshed (3850 nodes/7689 edges/334 communities, AST-only). Git Bash quick could not start (Win32 5); portable equivalent passed. Backend 12 ar/en/fr keys generated PHP-only; A must merge Vue JSON and implement/wire UI/public composition. Existing tests unchanged; no C frontend edit/build/commit/bundle measurement/application-DB change/seed/server/deploy/real-key call. Owner copy/legal/settings/financial/provider/launch gates and browser/MySQL 8/hosting acceptance remain open.

- 2026-11-02: Spec 011 C backend: fixed BACKEND-011 contract written first; eleven policy/2FA-gated admin HTML/Inertia+JSON/XHR readers with matching data/abilities, UTC month-to-date report entry and new UsersImport GET; authorized grouped navigation/search/scoped moderation badges; 14 shared PHP ar/en/fr keys and server/public translation guard; atomic local-only repeatable labelled demo fixtures preserving existing passwords/editorial data with no prices/legal approval; ordered public category carousels with <=12 listed courses/category, three-query eager limits and private-source regression. 13 new feature tests; final SQLite suite 238 passed/6852 assertions; portable quick ALL GOOD (1105 Vue keys); AST graph 4142 nodes/8268 edges/353 communities. Existing tests preserved. Concurrent A edits untouched; no C build/commit/browser/bundle measurement/application-DB seed/deploy/real-key call. A screens/JSON merge/key guard/adapters/public composition/screenshots, outside build/full driver check/commit, MySQL 8/owner/provider/launch acceptance remain pending.

- 2026-11-03: Spec 012 C backend/import: deterministic 58-card/232-unit verbatim catalogue parser/artifacts; atomic dry-run/idempotent field-provenance importer preserving legacy lessons/admin edits/state; 8 root/4 child categories with stable old department bridges; cached safe home latest/category groups, categories tree/subtree counts, filtered/sorted/paginated catalogue and exact-locale public course summaries/links/consented instructors; policy/service adult-family notify interest without seats/invoices. Local MariaDB: 6 created/52 updated, 4 categories added/8 updated, repeat 0 changes; 55/58 approved+waitlist, AR00/AR01/QR08 existing states preserved (BLOCKED: owner). Twelve new feature tests; full SQLite 250 passed/8480 assertions, portable quick ALL GOOD (1145 current Vue keys including concurrent A work); 12 new shared PHP ar/en/fr keys, A merges JSON. Existing 011 exact card-key test extended to exact safe 012 allowlist; leakage assertions retained. No C frontend edit/build/commit/browser/bundle measurement/deploy/real-key call; only targeted local provenance migration/import, private pre-import snapshot retained. A live-home/templates/sliders/covers/filter/course/locale/screenshots and driver build/budgets/full check/commit, MySQL 8/owner/readiness/launch gates remain open. Contracts/steps: BACKEND-012.md, 012/tasks.md, STATE.md.

- 2026-11-03: Spec 013 partial C handoff under frontend path OVERRIDES: 72 filled ar/en/fr marketing/control drafts and PHP-only merge, preserving masterplan Arabic definition/programme/religious text; 3 new feature tests; standalone local-only header overflow audit tool prepared (six widths/three locales/two scheme emulations, no browser run); read-only Camel metadata, licence to confirm. Full SQLite 253 passed/9475 assertions, portable quick ALL GOOD (1146 existing Vue keys); graph refreshed separately. Frontend Requests remain open: banner/header/font/cards/covers/autoplay/hard-coded prose/creative include/browser/screenshots. Claude creative work/tick preserved. No C forbidden-path edit/build/commit/current bundle measurement/deploy/real-key/application-DB change; owner marketing/font approval and driver integrated build/full check/commit remain.

- 2026-11-03: Spec 013 resumed under explicit frontend exception: implemented staff-only notice/cache isolation, translated sticky header/native modal menu/theme, Camel OTF/Cairo/Jakarta, all 72 drafts plus theme label in PHP/Vue, shared cards/actual availability/generated covers/RTL autoplay, and guarded includeIf for unchanged Claude creative partial. Added HTTP privacy/locale/role/cache/consent/cover/present-absent regressions and 12 native controller behavior tests; full SQLite 259 passed/9817 assertions (100.42s), Node 14 passed, portable quick ALL GOOD (1201 keys). Arabic definition/scripture/programme text preserved; unsupported testimonials/credentials removed. No app business logic/application data/build/commit/deploy/real-key change. Owner copy/font approval and outside build/measurement/browser/header/screenshots/Lighthouse/full check/commit remain.

## Not verified (current, 013)
Header overflow report/screenshots/native-dialog/keyboard/touch/themes/contrast/devices/Camel shaping/actual face and licence; owner marketing approval; current production build/manifest bundle/font/network totals/Lighthouse/full outside check/commit. Exact commands and widths/locales are in STATE.md and 013/tasks.md. All public implementation is done; visual acceptance is not claimed. Prior owner/provider/MySQL 8/hosting/staging/UAT/launch gates persist. Files deliberately uncommitted per run override.

## Not verified (historical 012 handoff)
012 A live-home/templates/generated covers/sliders/filter/course/locale JSON/browser/screenshots/accessibility, current build/bundles/fonts/Lighthouse/full driver check/commit; protected AR00/AR01/QR08 states, reviewed proposed en/fr titles/catalogue prose/academic readiness; MySQL 8/hosting scale. Local dry-run/import/repeat on MariaDB is recorded above; no claim of integrated UI/launch acceptance.

011 A screen/public integration/frontend key guard/adapters/locale JSON/browser/screenshots/accessibility/Studio/profile/course, current build/bundles/full driver check/commit, application demo seed and MySQL 8 eager-limit query plans. Contract/requests and exact widths/locales: BACKEND-011.md, 011/tasks.md, STATE.md.
010 A UI/public HTML/policy renderer/locale merge, current production bundles/full driver check/commit; prior and current browser/device/French/keyboard/contrast/PWA/CLS/Lighthouse/print/mail;
actual MySQL 8/representative-data EXPLAIN/hosting size limits; owner prices/VAT/legal/retention/deletion/content/domain; real providers/secret-session rotation,
SMTP/DNS, Hostinger cron/OPcache/off-site alerts/restore/rollback/staging/UAT/live cut-over. See STATE, LAUNCH and DEPLOY. Local tests do not establish readiness.

- 2026-11-03: Spec 014 implemented: synchronous shared theme/critical palette/canonical legacy migration across all browser shells, exact CSP hash and public/offline cache refresh; removed slider play/pause and two locale keys, added 5s looping/8s quiet resume/RTL side arrows/touch and reduced-motion guards. Full SQLite 262 passed/10243 assertions (154.70s), Node 23 passed, portable quick ALL GOOD/1199 keys, Vue/CSS/JS checks, graph 4598 nodes/9088 edges/376 communities. Browser runner/72-page proof recipe prepared; no browser/build/commit/deploy/real-key/application-data change; Claude creative partial unchanged.

## Not verified (current, 014)
Actual first-paint/screenshots/theme/contrast/keyboard/touch/device/offline-v2/print, fresh production manifest/bundle/font/network/CLS/Lighthouse/full outside bash check/commit; previous owner marketing/Camel licence/face, catalogue/financial/legal/provider/MySQL 8/staging/UAT/launch gates. Exact steps in STATE.md and design/screenshots/014/README.md. Files intentionally uncommitted under run override.


## 018 — Membership bundles
018 complete locally: bundle subscriptions and pricing, verified-paid course unlocking, expiry/refund handling and generated local role accounts. 272 PHP tests, 36 Node tests and production build pass. Signup, role/2FA logins and 18 pricing browser combinations verified. No live payment or deployment.


## 019 — Workspace management
019: redesigned management workspaces and permission-filtered role shortcuts; readable light shell. Real overview counts, composed course filters, cards/table and course section navigation; users role tabs/profile drawer/suspension confirmation. 275 PHP / 10853 assertions, 36 Node and build pass. Browser management interactions, 36 responsive/theme combinations and English/French layouts pass. No deployment.


## 020 — Workspace workflows and light-mode repair
020 completed locally: seven workspace workflows, full permission/atomicity regression coverage and follow-up light-mode home/dashboard repair. Full check: 286 PHP / 11296 assertions, one optional skip; 39 Node and production build pass. Real isolated UI flows and 36 responsive/theme cases pass. Graphify unavailable. No deployment or real payment.


## 021 — Subdomain deployment preparation (4 Nov 2026)
Owner authorized SSH deployment to new.afiidah.com. Production-only release, private data snapshot/export and eight local HTTP checks prepared successfully. No remote change: network TCP grants are empty, TCP proxy unavailable and HTTPS proxy denies destination. Required HTTP draft saved; user environment activation/TCP grant pending. Remote database/hosting/deployment checks remain unverified.

021 follow-up: delivered phpMyAdmin SQL handoff after actual MySQL 8.0.46 migration/dump/restore; 61 tables/all rows matched, 86 foreign keys and three demo account passwords/roles/2FA verified. Runtime .env and login details are separate private owner artifacts. Remote deployment/import remains unverified.

GitHub handoff requested 4 Nov 2026: latest public UI, memberships, workspace workflows and light-mode fixes prepared for main. Full checks rerun (286 PHP, 39 Node, build pass); private deployment/data/key/credential artifacts excluded. Live hosting remains unverified.
