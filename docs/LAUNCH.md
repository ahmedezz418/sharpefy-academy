# Launch gate and evidence ledger (007)

**NOT READY FOR GO-LIVE.** Local implementation is reviewable; owner/provider/staging/device gates below remain open.
No deploy, tunnel, SSH/FTP, real-key request, DNS change, real charge or email delivery occurred. Prices/VAT/legal text were not invented.

| Gate | Local evidence | Remaining evidence / owner input |
|---|---|---|
| Stripe / Mollie | existing fake/stub/signature tests retained | BLOCKED: owner test accounts/keys, public authorized HTTPS webhook, checkout + verified/replayed webhook + partial refund each |
| Bank transfer | manual confirmation/rejection regression retained | BLOCKED: owner account details; reconciled staging rehearsal |
| Tax / invoices | integer-EUR rules retained; no rate chosen | BLOCKED: owner/accountant VAT treatment, invoice seller fields/numbering; implement decision + tests before real money |
| Concurrency | isolated independent PHP workers; see OPERATIONS | repeat on dedicated MySQL 8; local MariaDB 10.4.32 evidence is not MySQL 8 |
| Staff security | enforced confirmed TOTP; password-protected recovery; rate guards | revoke old sessions/remember tokens; browser/device QR, OTP, recovery; operator recovery rehearsal |
| Headers / uploads | configurable CSP report-only/enforced, no-store/nosniff; Apache denies | browser/host report-only -> enforced; HTTPS/HSTS/proxy/cookies/.env/execute-denial checks |
| Privacy | family-scoped ZIP export/files, expiry, reviewed deletion requests, versioned consent | BLOCKED: owner legal versions/wording/retention/identity/response policy; deletion implementation after decision |
| Performance | native auth, selective utilities, active-language packs; source checks | outside build/manifest budgets, optimize/OPcache, real-data EXPLAIN, staging Lighthouse/CLS |
| Backups | real disposable DB dump/import marker + file; checksum/traversal tests | hosting cron, encrypted off-site copy/access/retention, timed restore/rollback |
| Monitoring | minimal /ops/health; heartbeat, queue/failed jobs/backups; CLI logs | BLOCKED: owner monitor/alert destination; real failure/recovery alert and log retention |
| Mail | existing queued log/fake tests retained | BLOCKED: owner domain/sender; SPF/DKIM/DMARC; real Gmail and Outlook inbox evidence |
| Content | administration/tools exist; no real content entered in 007 | BLOCKED: owner first programs/prices/teachers/supported-seat funding/translated levels/ages, reviewed ar/en/fr/legal copy |
| Devices / accessibility | source controls/labels/44px/16px/1.5 headings; no measured claim | Android/iPhone sign-in/pay/join/record; French every screen; keyboard/contrast; 360/768/1280 ar/en/fr |
| Staging / UAT | DEPLOY, staging prepare script, UAT script and defect ledger | BLOCKED: owner staging/domain authorization, rehearsal, client defects/retest/sign-off |
| Live cut-over | documented freeze/checkpoint/reconcile/switch/rollback plan | BLOCKED: owner sign-off after all gates; reviewed VAT and keys; explicit authorization before live switch |

## Local test evidence (2 Nov 2026)
Full SQLite PHPUnit: **151 tests / 1635 assertions**. Separate MariaDB 10.4.32/InnoDB: **6 tests / 38 assertions**, including real disposable database/storage restore. CSS: **2 tests**. Both quick checks ALL GOOD; 668 locale keys; 50 Vue SFCs; PHP/Pint/JS/staging-shell syntax and whitespace checks passed. No production build/browser check was attempted.

## Anonymous dependency audit (2 Nov 2026)
- npm audit on current package-lock: **0 known advisories** (240 total dependency entries per npm metadata).
- Composer audit --locked: **0 security advisories**, exit 1 because **3 abandoned dev-only packages**:
  dragon-code/contracts 2.25.0, dragon-code/pretty-array 4.2.0, dragon-code/support 6.17.1. Confirm exact lock versions before replacement.
  They are transitive through laravel-lang tooling; production --no-dev does not install them. Review/update the upstream locale tools
  separately with locale regression checks; no lockfile churn or silent audit suppression in 007.
- The audit-only Composer PHAR was downloaded anonymously from official getcomposer.org, checked against its published SHA-256,
  run with no plugins/scripts and removed with its isolated cache. No old-project composer.phar was read.
- Repeat both audits for the release. These scans do not cover application flaws or prove absence of vulnerabilities.

## Owner-run payment evidence template
For EACH Stripe test and Mollie test record: release/time/test-mode dashboard ID (no keys), expected EUR cents, checkout ID,
return-before-webhook unchanged, signed/reverified event ID, one paid invoice/active enrollment/subscription, replay no-op,
wrong-amount rejection, partial refund cents/provider ID/ledger status and signed-out/other-family denial. Test simultaneous
same/other-gateway clicks; one active attempt per invoice. Legacy duplicate captures must remain recorded/flagged for refund.
Record bank transfer match/reference/admin/audit, rejected transfer and receipt. Test only non-production credentials/accounts.

## Cut-over approval ledger
Staging URL/release/operator/date: **PENDING**. Restore/rollback measured time: **PENDING**. RPO/RTO decision: **PENDING**.
DNS/mail/device/Lighthouse/UAT evidence: **PENDING**. Accountant/VAT review: **PENDING**. Owner live authorization: **PENDING**.
Do not fill these fields from local fake/log tests. Client acceptance steps and defect/retest/signature slots: UAT.md.

## Not verified
Every external/staging/real-device gate above, post-007 build/current production budgets, graph refresh/full driver check/commit,
actual MySQL 8 and large hosting data. No go-live readiness, delivery or deployment is claimed.
