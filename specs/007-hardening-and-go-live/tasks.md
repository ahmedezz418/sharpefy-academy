# Tasks 007

Local implementation is complete; the launch gate is NOT passed. No commit/build attempted per run override.
Owner-dependent and not-verified work is split out below instead of being ticked as executed.

## Money
- [ ] BLOCKED: owner — real Stripe/Mollie test checkout, authorized HTTPS webhook/tunnel, partial refund and bank rehearsal; evidence template in docs/LAUNCH.md. No real service called.
- [ ] BLOCKED: owner — VAT/accountant decision -> invoice lines/tests; numbering/seller details review. No rate/prices/legal text invented.
- [x] Separate guarded real-InnoDB two-process suite: seat, same/other-gateway payment, coupon use, replay; disposable database only.
- [x] One active payment gateway per invoice under lock; refreshed zero/paid totals; idempotent free settlement. Duplicate-capture ledger defense retained.
- [ ] NOT VERIFIED — target MySQL 8 rerun; available local server is MariaDB 10.4.32 (results in STATE). No app DB migrations/seeding.

## Security and privacy
- [x] Fortify QR/OTP enrollment, password-confirm screen, recovery display/regeneration, admin/super_admin/teacher enforcement, disable/impersonation guards; feature tests.
- [x] Security headers, configurable CSP report-only/enforced + HTTPS HSTS; upload/dotfile Apache deny rules; rate-limit audit/added auth-sensitive limits; secret/session rotation procedures.
- [x] Password-confirmed private queued data/file exports, guardian authority recheck, expiry/purge; paginated deletion requests/review; policies/validation/services and leakage tests.
- [x] Atomic registration/child consent with actor/subject/purpose/exact policy version; stale/absent acceptance rejected; unapproved/draft production policy denied.
- [x] Anonymous npm/Composer audits reviewed: no security advisories; 3 abandoned dev-only locale-tool dependencies recorded in LAUNCH, unsuppressed.
- [ ] BLOCKED: owner — final policy/guardian wording/version, retention/identity/response times, existing-user re-consent and deletion/anonymisation rules. No automatic purge of accounts/invoices.
- [ ] NOT VERIFIED — real session revocation/secret rotation; host permissions/Apache/HTTPS/proxies/cookies and browser enforced CSP/HSTS.

## Performance
- [x] Native sign-in/register and language selector without VMenu/VForm; selective Vuetify utility transform with runtime-family safelist/tests; lazy active-language locale packs.
- [x] Bundle tool includes selected dynamic language chunks, rejects stale entries and reports public form script/fonts separately.
- [x] Staging preparation includes artisan optimize; read-only EXPLAIN sampler and schema index review; docs/PERFORMANCE.md updated.
- [ ] NOT VERIFIED — outside build/current bundles/budgets, actual staging optimize/OPcache, representative-data EXPLAIN and mobile Lighthouse. Source gzip is not a bundle result.

## Operations
- [x] Config-off scheduled MySQL + storage backup, manifest/checksum restore to new private directory; credential-safe client, CLI health/cron heartbeat and minimal uptime probe; tests.
- [x] Real disposable database dump/import and upload-byte restore drill, plus tamper/traversal/existing/public-path tests (local evidence only).
- [x] docs/DEPLOY.md and staging-only prepare-release.sh: layout, PHP82 path confirmation, cron, build upload, .env/shared storage, rollback/cut-over.
- [ ] BLOCKED: owner — staging authorization/account paths/domain, encrypted off-site backup/retention/monitor destination, hosted timed restore/rollback and cron alert rehearsal.
- [ ] BLOCKED: owner — email DNS/SPF/DKIM/DMARC and authorized Gmail/Outlook delivery test.

## Quality
- [x] Automated security/privacy/operations/regression tests; Vue syntax/style tests; ar/en/fr locale parity; quick checks ALL GOOD (final counts in STATE).
- [x] UAT script, defect/retest/sign-off ledger and launch evidence checklist; browser steps at 360/768/1280 ar/en/fr in STATE.
- [ ] NOT VERIFIED — Android/iPhone, all-screen French, keyboard/contrast/accessibility and staging Lighthouse; no browser/build attempted.
- [ ] BLOCKED: owner — client UAT session, defect triage/retest and dated sign-off.

## Content and launch
- [ ] BLOCKED: owner — enter prices/plans/VAT, first programs, real teacher accounts, reviewed translated levels/ages, supported-seat funding and actual public/legal copy.
- [x] Written go-live checklist, evidence ledger, cut-over/checkpoint/reconciliation/rollback plan.
- [ ] BLOCKED: owner — execute staging/rollback gates then explicitly authorize main-domain cut-over/live gateways. Nothing deployed or enabled.

## Not verified
Outside build/budgets/full driver check/graph refresh/commit, actual MySQL 8, host-scale limits, all browser/devices/staging/provider/DNS/UAT/live gates.
