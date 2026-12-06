# SHARPEFY Academy readiness review — 2026-12-04

Status: **not ready for full production launch**. This document records the initial audit and is historical. Subsequent implemented changes were deployed on 2026-12-04; see [the deployment record](DEPLOYMENT-2026-12-04.md) for the current deployment evidence and remaining constraints. The client confirmed that final training materials and company/legal information are not currently available.

## References reviewed

The implementation guide, architecture, programme model, FR/EN site copy, identity and AI agent references were reviewed alongside the catalogue. The catalogue shows an earlier seven-domain / €19 Pass offer. The newer coordinated references define eleven hubs, five Passes and FR/EN launch. The earlier offer must not be reinstated. Legacy Afiidah documentation is not product authority; 2FA remains disabled.

## Implemented in this review

- Correct hub registry: DAI, MKT, DSN, WEB, SAS, MOB, CLD, CYB, TRF, OPS and CAR. Existing launch hub IDs are preserved; obsolete categories are hidden, not deleted. The targeted seeder was applied locally.
- Correct launch agents: Orion → DAI, Mira → MKT, Lyra → DSN, Atlas → WEB. Corrected showcase/hero example codes to the assigned client codes.
- Lifetime membership now has a nullable end date. Migration repairs existing Lifetime memberships and was applied locally. Refund and paid-payment checks still govern access.
- Durable inventory mutex serializes Lifetime invoice reservations. Open and paid invoices consume the cap; voiding an unpaid invoice frees its reservation. The public counter reads invoices rather than the nonexistent `memberships` table. HTML cache keys reflect reservation changes.
- Annual checkout uses server-configured annual prices and grants one year after verified payment. Posted prices are ignored. Monthly checkout still grants one month.
- Pass Pôle requires a launch hub and restricts included courses to that department. Sharpefy, Pro and Lifetime share catalogue access rather than giving Lifetime exclusive course tiers.
- Membership account now includes actual checkout forms and cycle/hub selection. Lifetime display and dashboard handle non-expiring access. Added missing Pass translation labels across AR/EN/FR.
- PHPUnit no longer references a nonexistent Unit directory. Updated old membership fixtures to the current product while retaining payment, ownership, expiry and private-access assertions.

## Verification

- `npm run build` and `npm run lint:i18n` pass. All three locale dictionaries have 1,617 keys.
- Blade templates compile with `php artisan view:cache`.
- Payments + new SHARPEFY membership suite: 43 passing tests, 193 assertions.
- Lifetime, annual, hub isolation and bounded catalogue query checks: 6 passing tests, 40 assertions.
- Initial full Feature baseline: 269 passed, 48 failed, 1 skipped. Many failures predate this review and expect old Arabic public routes, old memberships, eight categories or mandatory 2FA. These are not reasons to restore retired product behaviour. Additional failures include catalogue/demo import assumptions and certificate/public-page assertions; each needs review against current requirements.
- Final complete suite: **284 passed, 38 failed, 1 skipped** (10,723 assertions). The suite remains red; remaining failures must be resolved before release. The final membership smoke test also passes (5 tests, 28 assertions).
- Inventory tests use SQLite; simultaneous last-seat purchase behaviour must also be exercised against the production database engine before launch.
- Vite reports unresolved legacy Arabic font URLs. Build success does not establish browser visual acceptance or production readiness.

## Outstanding engineering work

1. Model the five content levels explicitly, including the 45 specialties and programme type/format/level. Current `membership_tier` remains an older eligibility mechanism; it is not yet a complete Insight/Skill/Career entitlement model.
2. Create the 15 assigned programme records and 23 Career paths from the programme model. Career pricing must be computed from included programmes with the 20% reduction. Preserve assigned codes permanently.
3. Implement configurable London opening date, manual admin override, per-programme opening dates and visibility/enrollment guards. A date must not publish unreviewed or empty training content.
4. Implement guest mini-brief choice, consent, email delivery, private submission, AI draft review and delivery to the learner. The current admin test-draft queue is not an end-to-end learner submission flow. Wire 36-hour warnings and the 48-hour review process.
5. Implement 100 numbered founder seats, free-month activation, subsequent promotional billing, reminder seven days before expiry, and one-click cancellation. Do not conflate the 100 founders with the separate 200 Lifetime places.
6. Integrate the exact FR/EN copy and page structure throughout, including Hubs, Method, Founders, Team, Truth and Mini-briefs. The current home retains older sections and illustrative course cards; the corrections here do not amount to complete copy integration.
7. Build database-backed Truth counters and editorial journal. Add Host/Access/Space billing, organization seats, commissions, Impact verification and launch-offer inventory. Pricing text alone is not an operational organization offering.
8. Implement Sharp Passport, Sharpmarks, Sharpfolio, Sharpstone/Sharpview human approvals and Insight validation rules (20 questions drawn from at least 40, pass at 12, retry after 24 hours). Existing generic certificate/quiz features require adaptation.
9. Review junior account, consent, parent payment, private-message isolation and moderated cohort rules against the 15–17 specification before opening junior enrollment.
10. Reconcile the remaining legacy tests, then perform browser acceptance on mobile/desktop and actual production-environment verification. Monthly/yearly renewal currently remains manual, explicitly disclosed in the account; recurring billing/cancellation is not implemented by this review.

## Required client deliveries

- Approved lessons, video/assets, Sprint briefs, question banks, final-project rubrics and course review sign-off. Reference PDFs specify structure, not a complete deliverable course library.
- Company number, registered address, contact email and founder/team identity.
- Approved terms, privacy/cookies, refunds and safeguarding policies, plus the safeguarding contact and decisions needed before junior access.
- Final designer assets for logo/agent characters/certificates, if the current illustrative assets are not approved.
- Production hosting, verified payment provider/webhook setup, mail delivery, queue/cron and backup/restore verification. Never place real credentials in Git or confirm a payment from a browser return.

Do not mark this checklist complete or advertise the platform as launch-ready until the outstanding workflows and client deliveries have been verified.
