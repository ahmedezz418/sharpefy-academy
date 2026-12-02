# Roadmap: from today to a platform that takes students, payments and courses

## Definition of "ready" (the launch gate)
1. **A student or guardian** registers, is approved, browses open programs, requests a seat, **pays for real**, sees the next session,
   joins it, reads the lessons, submits work (text, file, audio), gets feedback, and can download a certificate.
2. **An admin** creates programs, circles, plans and prices, approves people, confirms transfers, refunds, **uploads and organises
   course content (text, PDF/files, video)**, builds forms, and sees finance.
3. **A teacher** sees their circles, marks attendance, writes the learning log, reviews submissions, uploads material.
4. **The public** can read about the academy, see programs and prices, ask for a placement, and verify a certificate, in ar/en/fr.
5. **Production** runs on Hostinger with backups, 2FA for staff, email that lands in inboxes, and a rehearsed rollback.

## Phases
| # | Spec | Delivers | Needs from the owner | Depends on | Status |
|---|---|---|---|---|---|
| ✔ 001-003 | foundation, academic core, payments | see `docs/STATE.md` | none | none | done with documented gaps |
| 004 | teaching and content | live sessions, attendance, learning log, assignments (audio), **content library and upload**, "my learning" | Zoom account/host/recording consent | 002, 003 | closed/committed by Claude; build verified in handoff; browser/device checks pending |
| 005 | forms, certificates, communication | form builder, placement form, certificates + verify, emails and in-app notifications | SMTP sender/test; privacy/retention/response times; certificate authority; optional channel accounts | 004 | closed/committed per handoff; prior browser/owner/provider checks remain |
| 006 | public site | Blade site, programs, pricing, policies, contact, PWA | real copy from the client (masterplan §12), legal review of policies | 005 | closed/committed per handoff; owner publication/browser/Lighthouse gates remain |
| 007 | hardening and go-live | 2FA/security/privacy, native auth/style/locale optimization, race tests, backups/restore/health, deploy/UAT runbooks | VAT/accountant, policy/retention, provider/mail/domain/staging/monitor/UAT authorization | 004-006 | closed/committed per current handoff; launch NOT passed: MySQL 8/device/owner/staging gates remain |
| 008 | redesign identity and experience | navigation/stats/course builder/import/assistant + A identity/UI | catalogue/type/AI/legal/prices | 001-007 | closed/committed per current handoff; concurrent visual revisions and prior launch gates remain unverified |
| 009 | course parity/categories/instructors | course extras, categories, consented city profiles and A public/Studio UI | catalogue/media/copy, teacher consent; prior owner gates | 008 | closed/committed per handoff; missing discovery read paths found in current tree repaired as 010 audit fixes; no claim of current UI acceptance |
| 010 | platform completeness | C: reviews/saves/resume/Q&A/settings/home/reports/custom roles/templates/pages/audit/users CSV + audit repairs | real settings/editorial/legal copy and exact-version approval; previous financial/provider/launch decisions | 009 | closed/committed per current handoff; prior owner/browser/launch gates remain |
| 011 | close the loop | eleven admin HTML/Inertia + JSON routes, authorized navigation/badges, public locale guard, local demo and ordered category carousels | real copy/legal and previous financial/provider/launch decisions | 010 | closed/committed per current user handoff; prior acceptance gaps remain |
| 012 | home/categories/catalogue | C: verbatim 58-card import/232 units, category tree, cached public filters/home/course/interest contracts; A: live-home identity/sliders/covers/browse pages | protected AR00/AR01/QR08 states, en/fr catalogue/proposed titles, academic/readiness/prices and prior launch decisions | 011 | done/committed per current user handoff; prior owner/readiness/launch gates persist |
| 013 | public polish | marketing ar/en/fr, staff banner, header/font/cards/covers/autoplay and Claude creative include | marketing approval, Camel licence/actual face; credential/testimonial evidence and consent | 012 | done/committed per current user handoff; prior owner/font/browser acceptance remains open; 014 supersedes theme/sliders |

| 014 | theme flash/sliders | synchronous shared theme on every browser shell; CSP hash/cache refresh; 5s looping sliders, 8s interaction resume, RTL side arrows | no new decision; prior marketing/font/catalogue/legal/launch approvals persist | 013 | implemented; SQLite 262/10243, Node 23, portable quick ALL GOOD; outside build/browser/measurements/full bash check/commit pending |

Order is chosen so each phase is usable: after **004** the academy can teach and share content internally; after **005** it can
onboard and certify; after **006** it can be found; **007** makes it safe to charge real money.

## Parallel work (does not wait for code)
Client decisions in `docs/STATE.md` · writing real en/fr level names · preparing the first batch of programs (masterplan §1.4) ·
collecting teacher accounts · recording or choosing the first course videos and PDFs · policy wording review.

## Rules for every phase
Spec first, tests with the rule, `scripts/check.sh` green, browser-measured at 360/768/1280 in ar and en, `docs/STATE.md` updated
with what is still **not** verified, commit.

## Not verified (3 Nov 2026, 012)
012 A live-home/templates/sliders/generated covers/filter/course/locale JSON integration and screenshots at 360/768/1280 ar/en/fr; current build/bundles/fonts/Lighthouse/full driver check/commit; MySQL 8/hosting plans and owner protected-state/copy/academic/pricing approval. C imported locally on MariaDB: 6 created/52 updated; repeat 0 changes; 58 codes present, 55 approved/waitlist, 3 existing admin states preserved. Exact steps/contracts: BACKEND-012.md, 012/tasks.md Requests, STATE.md.

011 A screen/real-data integration/frontend key guard/locale JSON/adapters, screenshots at 360/768/1280 ar/en/fr, Studio/profile/public course, /learning <=230 KiB and sign-in <=170 KiB gzip; build/full driver check/commit/application demo seed/MySQL 8 carousel query plans. Exact contract and steps: BACKEND-011.md, 011/tasks.md Requests, STATE.md.
010 A UI/public HTML consumption/locale merge, legal policy renderer, MySQL 8/hosting scale, current bundles/full driver check/commit; exact steps in STATE.md and BACKEND-010.md.
008 A UI integration/locale merge, build/current budgets/full driver check/commit, browser at 360/768/1280 ar/en/fr, real devices/PWA/print/mail,
keyboard/contrast/Lighthouse/CLS, actual MySQL 8, representative-data EXPLAIN/hosting limits, real providers/secret rotation/SMTP/DNS,
hosted backups/off-site alerts/cron/OPcache/staging/rollback, final prices/VAT/content/legal retention/deletion and UAT/live cut-over.
No deployment or real-key call. Exact steps/owner gates: STATE.md, REDESIGN-BACKEND.md, DEPLOY.md, LAUNCH.md and UAT.md. Prior browser gates persist in BROWSER-CHECKS.md.

## Not verified (current, 013)
013 header overflow audit/screenshots/accessibility/themes/devices/typography at 360/768/1280 ar/en/fr plus 390/1024/1536 header widths; Camel licence/actual face and owner marketing approval. Current build/manifest bundle/font/network totals/Lighthouse/full check/commit belong to Claude/outside driver; all exact steps are in STATE.md and 013/tasks.md. Public implementation and automated role/cache/copy/availability/consent/leakage/slider checks pass: full SQLite 259 tests/9817 assertions, Node 14, portable quick ALL GOOD (1201 keys). This is not visual acceptance. Files are deliberately uncommitted per run override. Prior 001-012 are committed per user handoff; prior owner/provider/MySQL 8/staging/UAT/launch gates persist. No deployment or real-key call.

## Not verified (current, 014)
First-paint computed html backgrounds/72-page proof/screenshots and arrows in ar/en/fr at 360/768/1280, actual keyboard/touch/reduced-motion/offline-v2 upgrade/print/theme contrast; fresh production build/manifest/network/font totals/Lighthouse/full outside bash check/commit. Exact commands are in STATE.md and design/screenshots/014/README.md. The shared bootstrap, all layouts and sliders are implemented; HTTP/VM/controller tests do not constitute browser acceptance. No new owner decision; previous copy/font/catalogue/financial/legal/provider/MySQL 8/staging/UAT/launch gates persist. Files deliberately uncommitted per run override; no deployment or external-key call.


## 018 — Membership bundles
018 complete locally: 19/39/99 EUR monthly course-content bundles, admin course-tier assignment, responsive pricing and demo accounts. Live provider activation, public hosting/deployment and physical-device checks remain open. Monthly renewal is manual.


## 019 — Workspace management
019 complete locally: course/user management UX and role dashboard shortcuts. Existing super-admin-only impersonation retained. Public hosting, physical device/screen-reader testing and earlier launch gates remain open.


## 020 — Workspace workflows and light-mode repair
020 complete locally: seven workspace workflows and follow-up light-mode surface/text repair. Automated tests/build and real isolated browser workflows pass. No deployment; production/MySQL/device acceptance remains open.
