# Operations runbook (007)

## Schedule, queue and monitoring
Use one hPanel cron per minute with the account's confirmed PHP 8.2 path and absolute application path:
~~~sh
* * * * * cd /home/ACCOUNT/apps/afiidah/current && /CONFIRMED/PHP82 artisan schedule:run >> storage/logs/cron.log 2>&1
~~~
Do not paste placeholder paths into a live cron. Confirm PHP version/extensions first. Existing bounded queue:work batches,
reminders and monthly billing remain; 007 adds a minute heartbeat, hourly export expiry and optional 02:10 backup.
OPS_BACKUPS_ENABLED=false by default. Use database queue/cache/session, no Redis/Supervisor/Node runtime.
/ops/health returns only ok/200 or unavailable/503. Checks DB/cache, cron heartbeat (5m), queued-job age (10m), failed jobs,
and last successful backup (26h, only when enabled). Never cache this probe at a CDN.
Configure an OWNER-APPROVED external HTTPS uptime monitor to alert on 503/timeout; rehearse a missed-cron alert.
afiidah:health prints problem keys and logs operations.unhealthy, exiting nonzero. It sends no real email/alert itself.
Read laravel.log, cron.log, queue:failed and recent communication deliveries daily. Retry individual jobs after fixing their cause;
do not purge evidence to turn health green. Rotate/compress logs on hosting, restrict access and approve retention with the owner.
Never log passwords, OTPs, tokens, request bodies or children's audio.

## Backups
- afiidah:backup uses MySqlDumper behind DatabaseDumper, a protected temporary client config (no password on process argv),
  single-transaction/quick/routines/events/triggers and a result file. Temporary credentials/dump are removed in finally.
- ZIP: database.sql plus learning/forms/local/public disks and SHA-256 manifest. Generated privacy exports, runtime caches,
  sessions/logs and .env are excluded. Keep APP_KEY in separate controlled escrow.
- OPS_BACKUP_PATH must be private and outside public and every included upload disk; default storage/backups. Unix directory/archive permissions: 0700/0600.
  Temporary credentials in storage/framework are 0600. Cron needs mysqldump and DB read/view/trigger/event permissions.
- Checksums provide integrity, not encryption or a signature. Use encrypted host storage/off-site encrypted copies, restricted access
  and owner-approved retention. No cloud account, automatic off-site copy or unapproved backup purge is enabled.
- single-transaction covers InnoDB rows, not concurrent upload replacement. Pause writes/queue or take a host snapshot for a release
  checkpoint. Do not claim a hot DB+filesystem ZIP is an atomic snapshot. Rehearse against actual hosting size/time limits.

## Restore and rollback drill
1. Outside public, run afiidah:restore-backup ARCHIVE NEW_TARGET. Target must not exist. All checksums/paths are checked before
   writing; existing paths, traversal/extra entries and modified data are refused.
2. Provision a NEW empty staging database and import NEW_TARGET/database.sql using protected mysql client config. Restore each
   storage/DISK to its configured disk root. Never restore into populated production during a drill.
3. Use release-matching private .env/APP_KEY escrow, distinct DB/session cookie and all external providers off. Rebuild caches.
4. Compare counts/marker hashes, private downloads, family isolation and fake payment state; save evidence and measured recovery time.
5. Delete disposable copies under the approved handling policy. Real RPO/RTO needs a timed hosting rehearsal.
Local BackupRestoreTest dumps only afiidah_007_concurrency_test, imports into afiidah_007_restore_test, compares a DB marker/upload,
then removes that disposable restore database. It never reads/migrates/seeds afiidah_platform or the old application.

## Concurrency and indexes
Default tests use SQLite memory. Separate real InnoDB suite:
~~~sh
# Create ONLY this dedicated empty local database first; the suite runs migrate:fresh in it.
AFIIDAH_MYSQL_TESTS=1 DB_USERNAME=root DB_PASSWORD='' php vendor/phpunit/phpunit/phpunit -c phpunit.mysql.xml
~~~
Safety refuses other DB names/remote hosts/non-testing environment/nonempty DB_URL. Workers stop after the service's actual lock,
prove the second worker waits, then check last seat, same/other-gateway checkout, coupon max use and verified webhook replay.
All gateways are fake/manual fixtures. Restore also uses a fixed *_restore_test DB. Never point this suite at staging/production.
Local result: 6 tests / 38 assertions, including the real dump/import/file drill. Restore tests use unique disk roots, so they do not share fake uploads with the SQLite suite.
Local server: MariaDB 10.4.32, not MySQL 8; repeat on a dedicated MySQL 8 instance before launch.
afiidah:explain-hot-queries is a read-only programs/payments/seats/billing sampler. Existing state, department/state, student/status,
cohort/student and payer/status indexes were reviewed in schema. Save EXPLAIN on representative approved staging data before
adding indexes; tiny fixture plans do not prove real-data selectivity or performance.

## Not verified
Hosting cron/permissions/mysqldump/OPcache, encrypted off-site copies/retention, timed hosting restore/rollback, real uptime alerts,
representative-data EXPLAIN, MySQL 8, large backup/export limits, SMTP and incident response rehearsal.
