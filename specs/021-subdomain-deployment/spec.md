# 021 — Deploy to new.afiidah.com

The owner authorized SSH deployment to the new subdomain, creation of an independent database and migration of the current project data. The existing main domain must remain intact. SSH endpoint supplied by the owner: 82.25.99.133:65002, user u609341040; owner supplied host-key fingerprints in the SSH panel screenshot.

Prepare a production dependency release from the current checkout, excluding secrets, development packages, local databases, caches, sessions and private credentials. Inspect actual hosting paths/PHP/database privileges before making remote changes. Verify the server host key against the supplied fingerprints before authentication. Create a separate application/database/storage/session context for the subdomain; keep real providers disabled until explicitly configured and tested.

The local source database contains three demo users and three demo courses, plus one confirmed fake payment and a demo bundle membership. These are development fixtures, not real customer payment evidence. The isolated browser database is not the migration source. Existing encrypted 2FA fields require deliberate preservation or re-encryption of their application key context.

## Current evidence and blocker
Production-only Composer install and local platform check passed. Production package discovery, config/route/view caches passed locally. Eight local kernel HTTP checks returned 200: /up, /ar, /en, /fr, /ar/pricing and the three sign-in entry points. Private SQLite backup passed integrity_check; a separate data export excludes runtime/session/reset-token/passkey/bulk-review tables. A checksummed release archive contains no .env, database, demo credential file or development dependency packages.

Remote access has not succeeded. The executor's TCP allowlist has no grants; its configured TCP CONNECT proxy at proxy:8088 refused the connection. An HTTPS request to the requested subdomain was denied by the environment HTTP proxy with 403. Saved an additive environment configuration draft allowing 82.25.99.133 and new.afiidah.com; result saved/requires_publish=true. This does not apply runtime changes or grant TCP. User configuration must enable TCP access to 82.25.99.133/32 and activate the saved HTTP rule before retrying.

Follow-up owner handoff: real MySQL 8.0.46 migration/import/export/restore passed for 61 tables and all rows, with 86 foreign keys checked. Demo passwords, role assignments and encrypted 2FA match; SQL excludes runtime rows and credentials are in separate private owner artifacts. The .env handoff retains the required APP_KEY and contains placeholders for the new hosting database credentials.

Not verified: host-key match, SSH authentication, remote paths/PHP/MySQL privileges, database creation/import, real cron/HTTPS/private-file checks, actual browser acceptance on the subdomain. No remote files or data changed; no deployment or live payment occurred.
