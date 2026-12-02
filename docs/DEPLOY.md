# Hostinger deployment and rollback (007)

**Not executed on staging. No deployment authorization or credentials were used.** This is the operator runbook.
The existing old site remains untouched until the owner accepts UAT and explicitly authorizes cut-over.

## Layout and prerequisites
~~~text
/home/ACCOUNT/apps/afiidah/
  releases/RELEASE_ID/       app, vendor, bootstrap, public/build, scripts; no runtime data
  shared/.env               private runtime config; preserve APP_KEY
  shared/storage/           uploads, logs, sessions/cache/queue; never replace with a release's empty storage
  backups/                  private encrypted checkpoints/off-site copy policy
  current -> releases/RELEASE_ID
staging domain document root -> current/public (or account-approved equivalent)
~~~
The account name, domain and absolute paths are owner/host inputs. Public document root MUST be public, never project root.
Local PHP: C:/xampp/php/php.exe (8.2). Host PHP82 CLI path: copy the actual PHP 8.2 executable path from hPanel Cron settings,
set PHP_BIN to it and confirm PHP_VERSION/extensions. No server path is claimed verified by this local run.
Require pdo_mysql, openssl, mbstring, fileinfo, zip and OPcache; MySQL 8/InnoDB/utf8mb4, writable shared storage/bootstrap/cache,
HTTPS, database queue/cache/session, cron, mysqldump/mysql clients and disk space for checkpoint plus release.
Align PHP upload_max_filesize/post_max_size with configured audio/video/file limits; test 413 handling. No Node runtime is needed.

## Build and inspect locally (outside sandbox driver)
1. From lockfiles run composer install --no-dev --prefer-dist --optimize-autoloader, npm ci, npm run build. No credentials in assets.
2. Run full scripts/check.sh in the development checkout before packaging (dev test dependencies required there), then
   python scripts/measure-bundles.py. Review every budget and active-language chunk; repeat dependency audits.
3. Upload an explicit release artifact only: app/bootstrap/config/database/lang/public/resources/routes/vendor/artisan/composer
   files plus operations scripts. Exclude .env, .git, node_modules, test data, caches, logs and local storage/backups.
4. Record release ID, lockfile/artifact hashes and test/bundle/audit evidence. Keep the previous release for rollback.

## Staging dry run (owner authorization required)
1. Provision a separate staging subdomain/DB/private .env/storage, noindex via APP_ENV=staging and PUBLIC_SITE_COPY_APPROVED=false.
   Never reuse the old site's credentials/data. Use masked approved test fixtures; create an admin via the existing CLI, no default passwords.
2. Start APP_DEBUG=false, all real providers off, log mail, PAYMENTS_FAKE=false, MEETING_FAKE_ENABLED=false,
   secure cookies, unique staging session cookie, database drivers. Set canonical APP_URL to staging HTTPS. Never key:generate
   on an existing install; create/escrow a NEW staging key only as an owner-controlled provisioning step.
3. Create shared storage directories and link release storage/.env to the correct shared paths. Use only public disk for public/storage;
   private learning/forms/privacy/backup disks remain outside web root. Verify file/dir permissions and /.env,/vendor,/storage/test.php denial.
4. Take a quiescent DB+storage checkpoint and escrow .env/APP_KEY separately. Run the restore drill in OPERATIONS before risky changes.
5. In the uploaded staging release run PHP_BIN=/confirmed/php82 bash scripts/prepare-release.sh staging. It validates runtime,
   runs migrate --force, artisan optimize and queue:restart; it does not upload, switch a domain or mutate the old project.
6. Point ONLY the staging document root/current pointer at the prepared release. Verify /up, /ops/health (503 until cron heartbeat),
   public pages/ar/en/fr, all role sign-ins/2FA, private files and signed links. Enable the single schedule:run cron from OPERATIONS.
7. Revoke previous staff sessions/remember tokens and prove TOTP/recovery enrollment. Review CSP report-only, then enable
   SECURITY_CSP_ENFORCE=true and HTTPS HSTS only after all main flows pass. Rebuild config cache; keep APP_DEBUG=false.
8. Under separate owner-run test authorization complete LAUNCH payment/mail/DNS/provider/device/Lighthouse/UAT evidence.
   Never treat a browser return, log mail, fake test or /up alone as go-live proof.
9. Rehearse rollback now, time it, compare record/file hashes and test private access. Record operator/date/evidence in LAUNCH.

## Rollback
Stop new writes/queue while preserving all post-checkpoint financial events. If schema remains backward-compatible, repoint current
(or the staging document root) to the previous immutable release, use its matching config, run optimize/queue:restart and verify.
Do not blindly migrate:rollback or overwrite shared storage/.env. If a destructive schema/data restore is required, restore the checkpoint
into a separate DB/storage copy, reconcile later payments/webhook IDs/uploads with the owner, then deliberately switch connections.
Never erase confirmed money or replay fulfillment by restoring an old DB over the current one. Rebuild public cache/offline worker version
when release assets change; test login/health/files/fake money in the rollback rehearsal.

## Main-domain cut-over
Only after every LAUNCH gate has dated evidence and owner sign-off: schedule a write freeze, checkpoint/restore validation, reconcile
orders/payments, change the approved domain/document root/APP_URL and mail/webhook URLs, rebuild caches, verify HTTPS/DNS and core flows.
Move from test to live gateway credentials only after VAT/invoice review and explicit owner authorization. Observe health/queue/logs,
real receipt and one owner-approved transaction/refund; keep a timed rollback decision window and the old site preserved/read-only.
This script does not enable gateways and this run performs none of these steps.

## Not verified
Actual Hostinger PHP82 path/layout/OPcache/permissions/cron/limits, artifact build/current budgets, staging prepare/optimize/rollback,
DNS/SMTP/provider keys, main-domain cut-over, real backups/off-site restore, MySQL 8 and client sign-off. No staging URL exists as evidence.
