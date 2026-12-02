# Privacy operations (007)

This is an implementation contract, not legal wording. The owner must approve retention, identity verification,
financial record retention, deletion exceptions and response times before publication or real data collection.

- /account/privacy is for an approved adult and, for guardians, their currently linked children. Password confirmation
  precedes requests/downloads. Impersonation, children themselves, other families and assigned teachers cannot export another person's data.
- Export requests are idempotent while pending and dispatch BuildPrivacyExport after commit. The job rechecks current guardian
  authority/approval and writes a random private ZIP on the privacy disk, with data.json and the subject's submitted form/work files.
  Profile, enrollment/progress, attendance/log, certificates, consent, messages/preferences, forms and payer invoices are whitelisted.
  No program staff_notes, answer keys/rubrics, staff form notes, credentials, gateway metadata or another family's data are selected.
- Billing is absent from a child's export. A guardian's own invoice export can contain invoices they pay for their children.
  Teacher-authored class library files are not personal submissions and are not copied. Guest form submissions without a linked
  account need manual identity review; the system never matches by an unverified email address to export someone else's data.
- Exports are temporary delivery artifacts (PRIVACY_EXPORT_HOURS, default 24), denied after expiry and removed hourly by
  afiidah:purge-exports. This window is not a legal retention decision. Backups exclude generated export ZIPs.
- Deletion requests are an audited queue: requested -> reviewing/rejected, with a staff-only paginated inbox. There is no
  automatic completed/purge action while the retention policy is unknown. An operator must resolve the request under the
  approved policy, including private uploads, invoices, consent evidence and backups. No deletion SLA is invented.
- Existing guardian child removal is a soft deletion, not erasure. Removed accounts and logged-out/suspended/pending users
  require operator-assisted identity review. Do not treat a soft-delete timestamp as completion of a deletion request.
- Registration and guardian-child creation record actor, subject, purpose, exact configured policy version, acceptance and date
  atomically. Missing/stale version or missing acceptance rejects the input. PRIVACY_POLICY_APPROVED=false prevents production
  registration/child creation. Draft UI previews and the guardian consent label are marked as pending owner approval; final reviewed legal wording/publication still needs owner work.
- Existing form consent remains bound to the exact form revision; communication consent to COMMUNICATION_POLICY_VERSION.
  Existing users have no invented retrospective consent: re-acceptance/migration needs the owner's approved wording and scope.
- Export archives never include passwords or 2FA secrets.

## Not verified
Owner legal policy and response workflow, client data-request rehearsal, privacy UI/browser checks, cron removal on hosting,
large real-account export limits and deletion/anonymisation implementation after approved retention rules. Tests use fake personal data.
