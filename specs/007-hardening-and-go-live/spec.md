# 007 Hardening and go-live (local safeguards implemented; launch gate open)

**Status**: local code, tests and operating procedures implemented on 2 Nov 2026. The launch gate below is NOT passed: owner decisions, staging/provider/device evidence and UAT remain required. Specs 001-006 are closed/committed per handoff; this run changes 007 only and leaves files uncommitted per override.

## Stories
- As the owner I can switch on Stripe and Mollie in **test mode**, run a real checkout, webhook and refund, then flip to live with a written checklist.
- As the system I stay correct under pressure: two people cannot take the last seat or pay one invoice twice (MySQL two-connection tests).
- As staff I sign in with two-step verification (enrolment screen, recovery codes, enforced for admins and teachers).
- As a user I can export or delete my data; children's data is minimised; consent and policy versions are on record.
- As the operator I have backups with a tested restore, error logging, uptime alert, and a rehearsed rollback.
- As the owner I get the site on a Hostinger subdomain first, then the main domain, with the old site untouched until cut-over.

## Acceptance (the launch gate; each line is checked and recorded)
- Real Stripe test checkout + signed webhook + partial refund recorded; Mollie the same; bank transfer confirm rehearsed.
- VAT decision implemented and shown on invoices; invoice numbering reviewed by the client's accountant.
- Security: headers (CSP report-only then enforced), rate limits audited, webhook secrets rotated, `.env` outside web root or denied, `APP_DEBUG=false`, no default credentials,
  upload directories cannot execute code, dependency audit (`composer audit`, `npm audit`) reviewed.
- Performance: budgets in `docs/PERFORMANCE.md` met and measured; `php artisan optimize`; OPcache.
- Email: SPF, DKIM, DMARC set; a test message lands in Gmail and Outlook inboxes.
- Devices: real Android and iPhone passes for sign-in, pay, join, audio recording; French pass on every screen.
- Accessibility pass (keyboard, contrast, labels) on the main flows.
- UAT with the client using a written script; defects triaged; sign-off recorded.
- Content: first batch of programs (masterplan §1.4) filled and opened; prices entered; teachers created; levels translated.
- `docs/DEPLOY.md` exists and was executed once on staging end to end, including rollback.

## Decisions
- Reuse Fortify TOTP/actions/challenge. All admin/super_admin/teacher business routes require confirmed enrollment; recovery secrets require recent password confirmation, staff disable is denied, and impersonators cannot edit security/privacy. Revoke pre-existing staff sessions on rollout.
- Keep security CSP report-only by default, enforce/HSTS after staging review. Styles retain unsafe-inline for Vuetify; scripts are self-only. Move form conditions to a same-origin file; do not weaken CSRF/webhook verification.
- One processing checkout per invoice across gateways under its lock; same gateway resumes, another is refused. Re-read totals; free settlement retries reuse their record. Keep verified legacy duplicate captures recorded/flagged. The existing duplicate-money test now seeds a legacy attempt while retaining every ledger assertion.
- Test real locks with independent PHP workers stopped after the service's actual first relevant lock. Safety permits only a dedicated loopback test DB; no local application DB is migrated/seeded. Available engine is MariaDB 10.4.32; actual MySQL 8 remains a separate gate.
- Export only authenticated adults' own/guardian-linked-child personal data and submitted files to a temporary private ZIP. Queue generation, recheck guardian authority, require password confirmation, expire and purge. No teacher-only content, credentials or other-family data. Removed/guest accounts need manual identity review.
- Deletion is an audited request/review queue while retention/accounting rules are unknown. Do not implement guessed automatic erasure. Record exact consent actor/subject/purpose/version atomically; reject stale/missing acceptance and unapproved/draft production policies. Guardian legal wording is explicitly pending owner approval.
- Native auth controls remove VMenu/VForm; production-only utility pruning preserves Vuetify base/components/runtime utility families. Load the active locale pack. Source gzip/tests do not establish production budgets; measure selected language chunks after outside build.
- Backups include dump/private uploads and checksums, never .env/generated exports; restore verifies into a fresh private directory, SQL import stays explicit. Backup cron defaults off; no unapproved cloud copy/retention. Local real restore uses disposable DBs only. Health probe/CLI/heartbeat expose no personal/config details; external alert setup needs owner.
- No real provider call, tunnel, deployment, key generation, domain change, price/VAT or client/legal copy is invented. Staging preparation/UAT/cut-over are written reviewable procedures, not evidence of execution. No constitution amendment was needed.

## Not verified
Outside production build/current budgets/full driver check/graph refresh/commit (per run override; graphify is not installed), all browser checks
at 360/768/1280 ar/en/fr, real Android/iPhone/French/accessibility/contrast/Lighthouse/CLS/PWA/print/mail, actual MySQL 8 and representative
EXPLAIN/large data limits; provider test checkout/webhook/refund, VAT/accountant review, DNS/SMTP, real secret/session rotation, Hostinger
PHP82 path/cron/OPcache/permissions/backups/off-site restore/alerts, staging prepare/rollback, final content/legal retention/deletion,
client UAT/sign-off and live cut-over. These are listed separately in tasks.md, STATE.md and LAUNCH.md; no go-live readiness is claimed.
