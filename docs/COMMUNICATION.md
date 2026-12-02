# Forms, certificates and communication (005)

## Local operation
- Apply migrations locally, then php artisan db:seed --class=FormSeeder (or DatabaseSeeder). The seed is idempotent and never overwrites/publishes an existing form. No local MySQL migration/seed was run by Codex.
- Admin: /admin/forms, /admin/translations, /certificates, /admin/coupons. Families: /requests, /messages, /certificates. Forms: /forms/contact, /forms/placement, /forms/supported-seat (seeded drafts return 404 until published).
- Placement/support require an adult account. The owner supplies approved privacy/consent wording, retention and response times before publishing. Add a consent field with that approved text; each submitted consent records its exact form/revision and submission. Marketing is separate in /messages, default off; COMMUNICATION_POLICY_VERSION is a visibly marked draft until replaced with an approved version.
- Placement outcomes are entered by staff in the inbox: an available program or assessment date/time plus IANA zone. Results are visible only to the submitter/staff. Do not put confidential notes in the public outcome. Support grants require an expiry and a person from the requesting family; the code has one redemption. Discount values are entered by staff, never seeded.
- Certificates require staff attestation and an active/completed enrollment in the selected program. Qualified ijazah authority/content is an owner decision. Printable details are private; /verify/{code} reveals only kind/date/code/revocation. No public list or recipient-name lookup exists.

## Queue and mail
Use database queues, with MAIL_MAILER=log until the owner authorizes SMTP. One hosting cron (paths are placeholders to be replaced by the operator):

    * * * * * cd /ABSOLUTE/PATH/afiidah-platform && /PATH/TO/php artisan schedule:run >> /dev/null 2>&1

The scheduler queues upcoming-hour session reminders every five minutes and drains jobs in bounded queue:work --stop-when-empty --max-time=50 --tries=3 batches every minute, with overlap locks. There is no Node/Redis/Supervisor runtime requirement.
For a local smoke check, keep log mail and all optional vendors off, trigger an approval/placement/feedback event, run php artisan queue:work --stop-when-empty --tries=3, then inspect /messages and the local mail log. Do not share logs containing personal data. Use php artisan queue:failed / queue:retry <id> when investigating failures; no real SMTP test is authorized in this run.
Each recipient/event has a unique outbox key; queued jobs run after commit. A channel checks the latest preferences at delivery. Earlier successful channels are retained when a later one fails. SMTP cannot guarantee exactly-once if the server accepted a message immediately before a timeout; inspect failures before retrying. The mail body contains an event and authorized account link, not feedback or confidential financial details.

## Optional providers (off)
Channel classes implement MessageChannel; add one class and config/communication.php entry for another channel. WhatsApp requires an approved generic account-update template (WHATSAPP_TEMPLATE), token and phone ID. Telegram requires an operator-verified user-to-chat binding in config; no chat identity is inferred from a submitted phone/username. Enabling a flag alone is insufficient. Missing configuration fails the queued job rather than silently marking it sent. Enabling either channel requires owner authorization and a real-provider test outside this run.
Translation drivers implement TranslationDrafter and live in config/translation.php. TRANSLATION_ENABLED=false by default; the DeepL key/endpoint is listed in .env.example. Only empty form titles/field labels/help are drafted; no client academic text is overwritten. Draft output stays needs_review until staff edit/approve it against the unchanged source/revision. Publish the form separately after all languages are filled.

## Privacy and files
Form definitions and questions are snapshotted per submission. Conditions refer only to earlier scalar fields; hidden values/files are not stored. Attachments are limited to actual PDF/JPEG/PNG, 5 MiB each, on a private disk without an automatic storage route. Downloads reauthorize the submission owner or staff and force attachment/no-sniff/sandbox responses. CSV applies the same inbox filters and neutralizes leading spreadsheet formulas. Supported requests and notes are unavailable to teachers and other families. Retention duration and the operational deletion policy remain owner decisions; do not publish the draft forms before those are agreed.

## Not verified
Real SMTP/Meta/Telegram/DeepL, real queue cron/recovery/timing on hosting, MySQL concurrent workers, production build/current bundles, browser/mail-client printing and the 360/768/1280 ar/en review in docs/STATE.md. No deployment or real external call occurred.
