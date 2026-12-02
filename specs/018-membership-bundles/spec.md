# 018 — Membership bundles and pricing landing

User authorization: add three EUR course-content memberships at 19, 39 and 99, a polished pricing landing, and local admin/student/teacher demo accounts. Prices are now explicitly authorized for these bundles; prior prohibitions on inventing course or live-circle prices remain.

## Decisions
- Monthly prepaid access: Essential/Bداية tier 1 (€19), Plus/التقدّم tier 2 (€39), Complete/التميّز tier 3 (€99). One month from verified payment; no recurring card charge or implicit renewal. Renew after expiry. Active membership prevents a second overlapping purchase.
- An admin assigns a minimum tier to each course; higher memberships include lower tiers. Unassigned/draft/unlisted courses stay excluded. Published lessons/files open through the existing learning policies; teacher-only content and live seat/capacity rules are preserved. Live-circle enrollment and monthly plans remain separate.
- Prices and currency are server owned. Bundles use existing invoices, gateway registry, verified event handling and refund service. An additive nullable enrollment reference allows bundle invoices without artificial live enrollments. Membership expiry is enforced on every access query; full refunds/void invoices revoke access. Cancellation of an untouched unpaid basket allows another tier choice; processing baskets cannot be discarded.
- Three local demo accounts use generated passwords. Admin and teacher retain mandatory 2FA, with generated one-use recovery codes. Credentials are outside Git in private storage. No credentials are printed by the setup command. Existing accounts are never overwritten; command reruns are non-destructive and refused outside local environments.

## Verification
Full check: 272 PHP passed, 10781 assertions, one optional legacy-fixture skip; 36 Node passed; production build passed. Nine new membership tests cover server prices, verified fulfillment, idempotency, expiry, refund, tier/draft restrictions, ownership, assignment authorization, unavailable/failed gateways and child purchases. Existing course payment tests remain green.
Chromium: full Plus signup/payment/unlock flow, admin and teacher login with 2FA recovery, dashboards and admin assignment screen. Pricing: 18 combinations (ar/en/fr × dark/light × 360/768/1440), no overflow or JS errors; correct three prices, course lists and touch targets. Normal Vite login renders after dependency cache refresh. Demo student has active Plus with two of three demo courses; Premium-only content stays locked.

## Not verified
Live card charges/production gateway credentials, recurring card renewals, hosting/public preview, physical Safari/iOS, tax treatment and deployment. No deployment occurred. All performed charges used the fake gateway. Graphify unavailable. Bundle migration rollback retains nullable enrollment to avoid destroying financial history; do not roll back code with outstanding bundle invoices without a migration plan.
