# Brief: build the Afiidah learning platform from scratch

Written 1 Nov 2026. This is the authoritative brief for Codex. Work **only inside
`afiidah-platform/`** (next to this file). The old project in `affidah/` is
read-only reference: never edit it, never run its artisan, never use its DB.

## What we are building

A learning platform for **Afiidah Academy**, an Islamic education academy
(Qur'an, Tajweed, Hadith, Fiqh, Arabic). The product is **live small-group
halaqat sold as a monthly subscription**, not a catalogue of recorded courses.
Recorded material (text, PDF, video) exists only as a supporting library.

Authority for product decisions: `../../AFIIDAH_Masterplan_AR.md`. Read
§1 (decisions), §6 (assessment), §7 (catalog), §10 (plans), §11 (supported
seats), §13 (registration, account experience, program states, payment states,
system messages), §14 (forms), §16 (policies), §18 (QA). Where it disagrees with
this brief about a product decision, **the masterplan wins**.

Principle: only the essentials, built well. No feature that the masterplan does
not need. Fast, clean, and easy to extend.

## Owner decisions (already made, do not re-ask)

- Roles: `super_admin`, `admin`, `teacher`, `student`, `guardian`.
- **Child account under a guardian** from the first release (masterplan §13.2,
  §13.4).
- **Every role registers with admin approval.** Status `pending` → `approved` /
  `rejected` / `suspended`. Teachers are created or invited by an admin only.
- A **super admin can sign in as any user** ("impersonate"), see exactly what
  they see, and return. Every start and stop is written to the audit log.
- Each role has its own sign-in page and its own dashboard.
- **Currency: EUR only.** Store money as integer cents.
- **Payments, first release:** Stripe, Mollie, and manual bank transfer
  (the bank details are shown; an admin confirms receipt, and this is how Wise and
  Payoneer are used). Everything goes behind a gateway interface so more gateways
  can be added later without touching business code.
- **Live sessions:** Zoom through the API first; Google Meet through Google
  Calendar later. The owner has **no Zoom account yet**, so build the Zoom driver
  against a fake driver and tests, keep it switched off by config, and document
  the exact steps to switch it on.
- **Notifications, first release:** email and in-app. WhatsApp (Meta Cloud API)
  and Telegram (Bot API) are built as channel classes behind config flags,
  disabled.
- Languages: **Arabic (default, RTL), English, French.**
- Hosting: **Hostinger Business** (shared, PHP 8.2, MySQL, cron, SSH). New
  subdomain. The owner does not work with Node and will not run it.
- Design: **light, Google-style dashboards** using the home page's identity
  (palette and type) as the constitution. Dark mode is optional and secondary.

## Hosting constraints (these shape the code)

- **No Node on the server.** Build the front end locally (`npm run build`) and
  upload `public/build`. Never require Node at runtime, so no Inertia SSR.
- **No Redis, no Supervisor.** Use the `database` queue driver, the `database`
  cache and session drivers, and the Laravel scheduler driven by one cron line:
  `* * * * * php artisan schedule:run`. Run queued work with
  `queue:work --stop-when-empty --max-time=50` from the scheduler.
- On the server use `/opt/alt/php82/usr/bin/php` (the default `php` there is a
  different version). Write the deploy guide with that path.
- Keep the app root outside `public_html` if the plan allows; otherwise protect
  everything except `public/` with `.htaccess`. Document the exact layout.
- Hostinger limits memory and CPU: no heavy packages, no in-request image or PDF
  processing, no long synchronous calls. Anything slow goes to the queue.

## Stack

| Layer | Choice |
|---|---|
| Backend | Laravel (latest installed in `afiidah-platform/`), PHP 8.2, MySQL 8 / utf8mb4 |
| Auth | Laravel Fortify (login, 2FA, password reset, email verification) |
| Roles / permissions | spatie/laravel-permission, with **policies on every model** |
| Content translation | spatie/laravel-translatable (ar / en / fr) |
| Audit | spatie/laravel-activitylog |
| Dashboards | Inertia + Vue 3 + Vuetify (Material 3 look), vue-i18n, `@mdi/js` icons |
| Public site | Blade + Tailwind, server-rendered, cacheable. **No Vue on public pages** |
| PDFs | barryvdh/laravel-dompdf (certificates, invoices), generated in a queued job |
| Payments | stripe/stripe-php, mollie/mollie-api-php, behind `PaymentGateway` |

Already installed by the scaffold script: all the packages above. Do not swap
them out for others without writing the reason in `PROGRESS.md`.

## Design constitution

Take **colours, typography and the feeling** from the current home page, and
nothing else (no layout, no markup, no copy). Read these files in
`../affidah/`:

- `resources/css/tokens.css`: the palette (petrol 950→500, amber 300→700, sand,
  sage, ink, slate, gold) and the type scale.
- `resources/css/hero.css` and `resources/views/partials/hero.blade.php`: only to
  see the mood. The hero is dark and cinematic; **dashboards are not**.

Rules:

- Dashboards: **light surface**, generous whitespace, 8-pt spacing, rounded 12–16,
  soft elevation, clear hierarchy. Petrol is the primary colour; amber is the
  accent for primary actions and highlights; the rest are neutrals. Build a
  Vuetify theme from the tokens (light default, dark optional). **Define every
  colour once as a token. No raw hex in components.**
- Type: Cairo/Tajawal for Arabic; Plus Jakarta Sans for English and French.
  Self-host the fonts (no Google CDN), `font-display: swap`.
- **Arabic headings that wrap use `line-height` 1.45–1.5**, never 1.1–1.2.
- RTL is the default. Use logical properties (`margin-inline-start`, etc.).
  Icons that imply direction (arrows, chevrons) flip in RTL.
- Components people will reuse, built once: app shell (top bar + collapsible
  side nav), data table with search/filter/sort/pagination/bulk actions, form
  fields, drawer/dialog, empty states, status chips, stat cards, toasts. Adding a
  new admin screen should mean describing columns and fields, not writing layout.
- **Mobile is first-class** (the old project's mobile experience was a failure).
  Test every screen at 360, 390, 768, 1024 and 1280, in Arabic and English:
  - no horizontal page scroll;
  - tap targets 44px or larger;
  - inputs 16px or larger so iOS does not zoom;
  - tables scroll inside their own container or become cards;
  - the side nav is a drawer on phones, with a backdrop, focus trap, Esc to close
    and focus returned to the opener;
  - the **collapsed side nav is clean in both RTL and LTR**: icons centred and
    aligned, tooltips not clipped, content reflows to the new width.
- Accessibility per masterplan §13.8: a label for every field, clear errors,
  keyboard use, enough contrast, status never shown by colour alone.

## Roles and accounts

- One user table, one permission system, **one sign-in backend**, with three
  branded entry points (`/login`, `/teacher/login`, `/admin/login`) that only
  accept the matching roles. The admin entry requires 2FA.
- **Guardian** can create **child profiles**. A child may have no email: they
  sign in with a username and password the guardian sets. A guardian sees every
  child's schedule, learning log, reports and invoices. A child never sees
  payments. A child's name never appears in any public list.
- **Impersonation** (super admin only): start/stop routes, a persistent banner
  while active, no impersonating another super admin, and everything audited.
- Registration: students and guardians sign up and stay `pending` until approved;
  an admin approves from a queue with the entered details visible. Send the
  masterplan §13.7-style messages for each state.

## Core model (adapt names; keep the meaning)

- `programs`: translatable title and description, slug, department, level, age
  range, **state** per masterplan §13.5 (`draft`, `in_review`, `approved`,
  `registration_open`, `full`, `started`, `closed`, `archived`; payment is blocked
  in `draft`), prerequisites, `waitlist_only` flag.
- `plans`: price in cents, sessions per month, group size, billing period (a
  **calendar month**, with dates and session counts visible before paying).
- `cohorts` (a halaqah): program, plan, teacher, capacity, timezone, recurring
  schedule rule, start and end dates.
- `sessions`: one dated occurrence: starts/ends (UTC plus the cohort timezone),
  meeting provider and id, join URL, status, recording URL.
- `enrollments`: student, cohort, status (`pending`, `active`, `waitlisted`,
  `paused`, `completed`, `cancelled`), a unique constraint against double
  enrolment, and capacity checks done inside a transaction with a row lock.
- `subscriptions`, `invoices`, `invoice_lines`, `payments`, `refunds`: see Money.
- `attendances`, `learning_log_entries` (date, attendance, topic, task, specific
  note, review date: masterplan §13.4), `assignments`, `submissions` (**text,
  file, or recorded audio**), `resources` (text, PDF/file, video link; visible by
  program or cohort).
- `forms`, `form_fields`, `form_submissions`: see Forms.
- `certificates`: four separate kinds (attendance, completion, level report,
  ijazah), a unique verification code, a public verify page that discloses
  nothing more than needed.
- `coupons` and `support_seats` (masterplan §11: supported seats by a real budget
  and a confidential request).
- `waitlist_requests` («أبلغني عند فتح التسجيل»; says clearly that it does not
  reserve a seat).
- `notifications` (database channel), `consents` (marketing and policy versions
  accepted), `data_requests` (export and deletion).
- Seed data: import the 52 handbook programs from
  `../affidah/handbook/programs.json` (read it; **never expose its `staff_only`
  keys to students**: keep them in teacher-only fields). The first batch of
  products from masterplan §1.4 is the only set that may be `registration_open`;
  the rest stay `draft` or `waitlist_only`.

Every table gets sensible indexes and foreign keys. Turn on
`Model::preventLazyLoading()` in non-production so N+1 queries fail loudly.

## Money

- `PaymentGateway` interface and a registry in `config/payments.php`. Drivers:
  `StripeGateway`, `MollieGateway`, `BankTransferGateway`. A new gateway is one
  class plus one config entry.
- **Payment status** (masterplan §13.6): `processing`, `confirmed`, `failed`,
  `cancelled`, `partially_refunded`, `refunded`. **Never mark a payment confirmed
  from a browser redirect.** Only a verified webhook (or an admin confirming a
  bank transfer) does that.
- Webhooks: verify signatures, are idempotent (store the event id), and tolerate
  retries and out-of-order delivery.
- Double-submit protection: a page reload must not enrol or charge twice
  (idempotency keys).
- Subscriptions start as **manual monthly payment**; optional auto-renewal is
  built behind a flag and off by default (masterplan §1.2).
- Invoices are numbered sequentially and produced as PDF in a queued job.
- Money is always integer cents plus the ISO currency; format only in the view.
- Admin finance screens: payments list with filters, bank-transfer confirmation
  queue, refunds, a simple revenue summary.

## Live sessions

- `MeetingProvider` interface: `createMeeting`, `updateMeeting`, `deleteMeeting`,
  `handleWebhook`. Drivers: `FakeProvider` (default in dev/tests), `ZoomProvider`
  (Server-to-Server OAuth: create the meeting when a session is scheduled; webhooks
  for participant joined/left give automatic attendance; the recording webhook
  attaches the recording), `GoogleMeetProvider` (stub for later).
- Time zones: store UTC, show every time with its zone. Test a Europe/Paris
  student with a Cairo teacher, and a DST change.
- The student dashboard's first block is the **next session** with weekday, date,
  time, zone, a clear join button (disabled with a reason before it opens), the
  program, the current task and the teacher's message (masterplan §13.3).

## Forms

A form builder an admin uses without code: field types (text, long text, number,
email, phone, select, radio, checkbox, date, file, consent), required, help text,
simple show/hide conditions, translatable labels, drag-to-reorder, and a preview.
Submissions go to an inbox for admins with search, filters, status, notes and CSV
export, plus an email notification. Ship the **placement form** of masterplan
§13.2 as the first form, and a contact form. Spam control: honeypot and rate
limit. Never collect more than the masterplan asks.

## Notifications

`Notification` classes with a channel abstraction. Active: `mail` and `database`.
Built but disabled by config: `WhatsAppChannel` (Meta Cloud API, approved
templates only) and `TelegramChannel` (Bot API). Each user can choose channels
and opt out of marketing separately. All messages use the masterplan's wording
(§13.7, §14) in ar/en/fr.

## Languages

- Interface strings: `vue-i18n` with one JSON file per locale, lazy-loaded, and
  Laravel lang files for server messages. **Every new string needs `ar`, `en`,
  `fr`**; no empty or English-in-French slots. A script fails the build if keys
  differ between locales.
- Content (programs, plans, forms, pages): spatie translatable.
- **Auto-translate is a drafting aid only.** Build a `TranslationDrafter`
  interface with a DeepL (or LLM) driver, off by default. It fills the empty
  locale as a draft marked `needs_review`; nothing machine-translated is shown
  publicly until an admin approves it. **Arabic religious text is the source of
  truth and is never rewritten, paraphrased or machine-published.**
- Locale: stored per user, a URL prefix on the public site, correct `lang`/`dir`,
  Western digits by default with a per-user option for Eastern-Arabic digits.

## Performance targets

- Public pages: server-rendered Blade, full-page cache for guests, Lighthouse
  performance 90 or above on mobile, no layout shift, fonts self-hosted.
- Dashboards: Vite code-splitting per role (a student never downloads admin
  code), lazy page imports, Vuetify tree-shaken through `vite-plugin-vuetify`,
  no unused icon sets.
- Backend: `config:cache`, `route:cache`, `view:cache`, eager loading everywhere,
  paginate every list, cache settings and translations, compound indexes for the
  hot queries, and no queries inside loops.
- Record the measured numbers (bundle sizes, query counts on the main screens) in
  `PROGRESS.md`.

## Security and privacy

- Policies on every model; test them. FormRequests for every input. Rate limits on
  auth, forms and webhooks. Security-headers middleware (CSP in report-only first).
- Uploads: validated by real MIME type and size, stored **outside `public/`**,
  served through signed, authorised routes, never executed as PHP. Audio uploads
  have a size and duration cap.
- Secrets only in `.env`; ship `.env.example` with every key and a comment. Never
  commit secrets. Never call a real external API with a real key during this task.
- Privacy: collect the minimum; consent records with policy versions; a user can
  request export and deletion; children's data is minimised and only reachable
  through their guardian and assigned teachers.
- The old production site was compromised. Do not copy any file from it except
  the read-only inputs named in this brief.

## Environment and hard rules

- PHP `C:\xampp\php\php.exe` (8.2). MySQL (XAMPP): create DB `afiidah_platform`,
  user `root`, no password. Composer is `php ..\affidah\composer.phar`.
- Dev server: `php artisan serve --host=127.0.0.1 --port=8090`. **Never use port
  8000 (another project), never kill all `php.exe` processes, never touch
  `../affidah/` except to read the files named here.**
- No deployment of any kind. No SSH or FTP. Local only.
- Commit after each finished phase with a clear message (`git` is initialised).
- Don't paraphrase or "improve" the client's Arabic copy. Use the masterplan's
  wording where it provides it; otherwise use a clearly marked placeholder.
- Automated tests are required (PHPUnit or Pest): auth and role gating, approval
  flow, impersonation, policies, enrolment capacity under concurrency, payment
  idempotency and webhook handling, time-zone maths, form submissions. Run them
  before you report a phase done. Say plainly what you could not verify; you
  usually cannot open a browser, so list what to check by eye at each width.

## Phases

Keep `PROGRESS.md` (in `afiidah-platform/`) updated after every phase and every
major area, with the exact command to continue. If you are cut off, the next run
resumes from it.

1. **Foundation.** Database and migrations, models, policies, roles and
   permissions, seeders; Fortify auth with the three entry points, the approval
   flow, guardian and child accounts, impersonation; the Vuetify theme from the
   tokens; the app shell (top bar, collapsible side nav, mobile drawer), the
   reusable components, and i18n with the key-parity check.
2. **Academic core.** Programs, plans, cohorts, schedules, sessions, enrolments,
   waitlist, the program state machine, the handbook importer; admin CRUD screens
   built on the reusable table and form components; the student, guardian and
   teacher dashboards (next session first).
3. **Money.** Gateway interface and the Stripe, Mollie and bank-transfer drivers,
   subscriptions, invoices (PDF), webhooks, coupons and supported seats, refunds,
   admin finance screens.
4. **Teaching.** Meeting providers and automatic attendance, learning log,
   assignments with text, file and **audio** submissions and teacher feedback, the
   resource library.
5. **Forms, certificates, communication.** The form builder and inbox, placement
   and contact forms, certificates with the public verify page, notification
   channels and preferences, the public Blade site (home, programs, pricing, about,
   teachers, contact), PWA manifest, settings, backups, and the deploy guide
   (`DEPLOY.md`: Hostinger layout, cron, php82 path, build upload, rollback).

Report phase by phase. After each, write what exists, what is missing, and the
checks the owner should do by eye.
