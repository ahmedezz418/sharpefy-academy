# SHARPEFY Academy deployment — 2026-12-04

The implemented workspace changes were deployed to `https://academy.sharpefy.com` over the existing `sharifi` SSH connection. This is a deployment record, not full launch acceptance.

- Application: `/home/u609341040/domains/sharpefy.com/public_html/academy`
- Runtime: `/opt/alt/php82/usr/bin/php`; existing Composer lock matched the workspace, so vendor dependencies were preserved.
- Release SHA-256: `30de24809d08207fbc832dc2740e93a30d4a3ea7d2a2b8a90299ec0464a9cd4b`
- Code/environment rollback checkpoint: `/home/u609341040/backups/academy-deploy-20261204-182211`
- Fresh database/storage backup: `storage/backups/20261204-182213-cfe34291-dfee-4a68-8ea8-7e34dd094d70.zip`

Seven additive migrations (200000 through 260000) completed on production MySQL. The targeted `SharpefyLaunchSeeder` completed. Laravel configuration, routes and Blade caches were rebuilt, the queue restart signal was sent, and the application returned from maintenance mode. Existing credentials, APP_KEY, uploads and runtime data were preserved.

Archive extraction initially restricted public-file permissions, causing web-server 404 responses. Public directories were restored to 0755 and public files to 0644; the deployment script was corrected to prevent recurrence. The fix did not traverse the public storage symlink or change private environment permissions.

## Observed live responses

| URL | Response |
| --- | --- |
| `/fr` | 200; new approved-copy heading present |
| `/en` | 200 |
| `/fr/hubs` | 200 |
| `/fr/pricing` | 200 |
| `/fr/mini-briefs` | 200 |
| `/admin/login` | 200 |
| `/ar` | 302 to `/fr` |
| `/academy.css` | 200 |
| `/.env` | 403 |

No additional automated tests were run during this deployment, as requested. The frontend was rebuilt before packaging; the live checks above were read-only HTTP deployment verification.

## Remaining launch constraints

Training content, final legal/company details and approved policies are still outstanding. New registration remains blocked by `PRIVACY_POLICY_APPROVED=false`; junior enrollment and outbound academy mail remain disabled. The existing mail transport is `log`. No real payment or mail transaction was performed. Hostinger scheduler setup remains outstanding because `crontab` is unavailable over SSH. Deployment does not complete automatic subscription renewal or resolve the previously reported full-suite failures.


## Homepage restoration — 5 December 2026

Restored the original public homepage visual system (animated hero, discovery cards, creative method section, agents and Pass cards). AcademyController now supplies launch data to public.page for home only. Integrated approved brief, agency, founder, truth-counter and FAQ content using the original components. Hero programme badges are previews, and programme counters use actual launch readiness. Hub cards link to the current hub catalogue. No database or environment changes.

Deployed four files via home-restore.tgz and rebuilt Blade cache. Backup: /home/u609341040/backups/home-before-restore-20261205-022725.tgz. Both FR and EN return HTTP 200 with the restored hero and new launch sections. Production desktop screenshot confirmed the original styling and animated studio render. No automated suite rerun.
