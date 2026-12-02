# 005 Forms, certificates, communication

**Status**: implemented locally; automated checks recorded in docs/STATE.md. Build/browser/owner checks remain below. Authority: masterplan §11, §13.2, §13.7, §14, §16. Depends on 004.

## Stories
- As an admin I build a form without code: field types (text, long text, number, email, phone, select, radio, checkbox, date, file, consent),
  required, help text, simple show/hide conditions, translatable labels, reorder, preview. Submissions land in an inbox with search, filters,
  status, notes, CSV export and an email notification. Spam control: honeypot and rate limit.
- As a family I fill the **placement form** (masterplan §13.2) and get a recommendation or an assessment slot; a contact form exists too.
- As a student I get certificates of four separate kinds (attendance, completion, level report, ijazah); each has a unique code and a public verify page that shows only what is needed.
- As anyone I receive messages in my language by **email and in-app**: approval/rejection, seat held, payment received, invoice due, session reminder, feedback ready.
  Channel classes for WhatsApp (Meta Cloud API) and Telegram (Bot API) exist behind config flags, off.
- As a user I choose channels and opt out of marketing separately; consent and policy versions are recorded.
- As an admin I handle confidential **supported-seat requests** (masterplan §11) and grant a code to a named person from a person picker.
- Translation drafter interface (DeepL or LLM driver, off by default): fills an empty language as `needs_review`; nothing machine-translated is public until approved.

## Acceptance
Tests: form validation and conditions, submission isolation, rate limit/honeypot, certificate uniqueness and verify page leakage, notification routing and opt-out,
queued mail, consent records. Browser at 360/768/1280, ar/en. Mail verified with the log driver and one real SMTP test.

## Out of scope
Marketing campaigns, surveys beyond forms, PDF certificate design beyond a clean printable page (same Arabic-shaping reason as invoices).

## Decisions
- Notification delivery uses one private outbox record per recipient/event, an after-commit queue job, and a config/class registry. In-app visibility is created by its channel; disabling a channel before delivery is respected. Successful channels are committed independently on retry. SMTP remains at-least-once if the provider accepts mail before a timeout/save failure.
- Transactional mail contains a localized system event and an authorization link, without feedback, answer keys or financial-family details. Children route to their current guardian, with the correct student_id on assignment links. Reminders point to the dashboard, which shows time/zone and gates the join window. The masterplan placement receipt and join-window sentence are verbatim Arabic; other event labels are operational UI text, pending the owner's final branded templates.
- Placement and supported-seat forms require an adult account; a guardian supplies minimal age-group information, not a child's full birth date. Contact/custom forms can be public. Staff manually recommend an available program or record a future assessment time with an explicit zone; no assessment algorithm or automatic acceptance is invented. Pending families may read their own requests, independent of teaching access.
- All three seeded forms are drafts until privacy wording, retention and response time are approved. Publishing requires filled ar/en/fr titles, field labels and option labels. Drafts can leave target languages empty for translation review. Form revision snapshots retain the questions and consent version used; stale submissions are rejected and hidden answers/files discarded.
- Support review is staff-only. Approval creates one expiring, single-use supported-seat code for the requester or their child; repeat approval returns the same code. Teachers receive no support-request details. Coupon creation/toggle/grant changes now share CouponService.
- Certificates are issued manually by staff after an eligibility/content attestation, including qualified ijazah approval. An active/completed program enrollment is required; completion/ijazah is never inferred from attendance alone. A private printable page replaces PDF, matching the invoice approach. Public verification shows code, kind, issue date and revocation status, with no name, program, child ID or private report.
- The translation registry initially supplies DeepL, off. The review workflow targets empty form titles/field labels/help, keeps drafts separate, and checks source text and form revision before human approval. It never automatically publishes a form or translates academic/religious content in place.
- Shared hosting uses one schedule:run cron: session reminders every five minutes; queue:work runs bounded batches (50 seconds, stop-when-empty, database driver, no Supervisor/Redis). SMTP delivery and provider account setup stay owner-gated.

## Not verified
- Build and commit were not attempted, per the run override; full scripts/check.sh was not run. The existing manifest was measured but seven 005 pages are absent, so current bundle sizes are unavailable. Browser/device/print-client checks remain unverified. The outside driver builds/checks/commits; Claude checks UI at 360/768/1280 in ar/en (docs/STATE.md).
- Graphify query/update could not run: the current Python has no graphify module. Static source/navigation were used after that attempt; the outside driver must refresh the graph.
- No real SMTP, Meta, Telegram or DeepL call; no real credentials, deployments or local MySQL migrations/seeding. Log mail was exercised with an in-memory log handler, optional vendors with HTTP fakes. Cron execution, queue timing/failover and MySQL concurrency require runtime verification.
- Owner approval remains needed for privacy/consent and retention, public response time, final message/certificate wording, ijazah authority, SMTP sender/test authorization and optional vendor accounts/templates/bindings. Operational notes: docs/COMMUNICATION.md.
