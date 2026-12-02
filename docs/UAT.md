# Client acceptance script (007)

**Status: NOT RUN.** Owner/tester/date/staging URL/release ID: pending. Use approved test accounts and test-mode money only.
For each row record expected/actual, ar/en/fr, device/browser, evidence and defect ID. Never put credentials or child identities in reports.

| ID | Actor and steps | Expected |
|---|---|---|
| U01 | Guest: each public page, catalog filters/detail/pricing, switch languages | reviewed text, correct locale/time zone, no drafts/private roster/keys, real owner-priced plans only |
| U02 | Adult register, terms version; admin approve/reject/suspend; sign in all portals | pending users denied; correct portal; status changes audited; current consent recorded |
| U03 | Teacher/admin: password -> enroll QR -> invalid/valid OTP -> recovery -> re-login | business pages denied until confirmation; code once only; staff disable denied; recent-password guard |
| U04 | Guardian create child, consent, wrong-family URLs, child catalog/work/billing | exact policy version; own children only; child never pays or sees staff material |
| U05 | Two adults request last circle seat concurrently | one seat held; other waitlisted; no duplicate invoice/month |
| U06 | Pay Stripe TEST, return before webhook, replay signed event, wrong amount, partial refund | browser confirms nothing; one state change; exact cents; partial refund recorded |
| U07 | Repeat U06 with Mollie TEST; separate bank transfer admin confirm/reject | remote verification; same idempotency; transfer never confirmed by a learner |
| U08 | Coupon/supported seat/child invoice; two simultaneous code uses | cap upheld, family-bound recipient, guardian payer, one pending gateway per invoice |
| U09 | Teacher upload private lesson/file; student handbook progress; reschedule/cancel/join | correct ordering, teacher-only columns absent; signed file authorization and join window preserved |
| U10 | Student text/file/120s audio assignment -> teacher feedback/redo/accepted | permission deny fallback, private playback/file ranges, state/deadline/guardian read-only rules |
| U11 | Contact/placement/support, conditions/consent/file MIME/errors; staff inbox/CSV | no hidden answers accepted; draft privacy notice; confidential outcomes; safe CSV |
| U12 | Certificates 4 kinds, print/save PDF, public known/invalid/revoked code | Arabic readable; correct authority; no child names in public result |
| U13 | Email/in-app/preferences; real Gmail/Outlook after DNS authorization | correct recipient/locale, optional consent respected, real inbox receipt, queue retries reviewed |
| U14 | Adult/guardian export and other-family/teacher/impersonation/expiry URLs; deletion review | private ZIP contains subject data/files only; no credentials/staff notes; expiry/purge; no unapproved erasure |
| U15 | Public PWA/offline + signed-in private routes on Android/iPhone | only generic offline guidance cached; no private/forms/verify data; fresh data on reconnect |
| U16 | Stop staging cron safely, monitor alert, retry failed job, backup/restore/rollback | 503/alert then recovery; private DB/upload markers match; financial events reconciled |

Device/accessibility pass: real Android Chrome and iPhone Safari sign-in/pay/join/microphone grant+deny/record/playback/rotation;
all main screens in French. At 360/768/1280 ar/en/fr: keyboard only, visible focus, labels/errors announced, QR readable, no horizontal
scroll, tables scroll inside themselves, 44px targets, 16px inputs, Arabic multiline headings 1.45-1.5, zoom/enlarged text and contrast.
Run Lighthouse mobile on approved staging and save HTML/JSON for public main pages plus auth/dashboard budgets (PERFORMANCE).

## Defects and sign-off
| Defect | UAT ID | Severity | Expected / actual | Evidence | Owner / resolution / retest |
|---|---|---|---|---|---|
| Pending | - | - | UAT has not occurred; no defects assumed absent | - | - |

Owner release decision: **PENDING**. Signature/date/scope: **PENDING**. All money, privacy, safeguarding and access defects must be
resolved or explicitly rejected from launch scope by the owner; retain the evidence and approved remaining issues.

## Not verified
Every client UAT row, real devices, accessibility/contrast, French screen pass, staging Lighthouse, defects/retest and sign-off.
