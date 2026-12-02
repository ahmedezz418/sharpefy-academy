# Tasks 006
- [x] Tailwind public layout, CSS variables matching dashboard tokens, local Cairo/Jakarta fonts and licenses, RTL/LTR
- [x] Locale-prefixed routes and language switcher; hreflang, canonical, sitemap, robots (indexing off pending copy approval)
- [x] Pages: home, programs (paginated list, validated search/state filter, detail with circles/seats), approved-plan pricing, about, methodology, children and youth, teachers, FAQ, contact
- [x] Placement and contact embed the shared spec 005 renderer; prefixed POST delegates to existing validation/consent/throttle; minimal certificate lookup/verify
- [x] Eight policy drafting pages from masterplan §16; explicit legal-review flag outside production, production 404 (no unapproved policy published)
- [x] Full HTML-body cache for clean guest GETs; bypass auth/query/Inertia/flashed errors, locale isolation, model/source/deploy invalidation
- [x] PWA manifests, SVG + 192/512 PNG icons, install affordance, localized offline fallback; worker persists generic offline text only
- [x] Feature tests for routes/locales, public whitelist/leakage, states/prices/seats, cache invalidation/isolation, forms/adult placement, minimal verify/revocation, SEO and PWA
- [x] Local quick checks print ALL GOOD; PHP formatting and standalone JS syntax; docs/STATE, ROADMAP, ARCHITECTURE, PERFORMANCE and PROGRESS updated
- [ ] NEEDS BROWSER CHECK: after outside build, run all docs/STATE steps at 360/768/1280 in ar/en (also fr for acceptance); no browser/device/install/CLS claim here
- [ ] NEEDS BROWSER CHECK: staging Lighthouse mobile >=90 in all four categories; record actual scores in docs/PERFORMANCE.md after authorized staging setup (no deployment this run)
- [ ] OUTSIDE DRIVER: build, measure current manifest/public entry, full scripts/check.sh, graph refresh and commit. No build or commit attempted per run override; local Python lacks graphify
- [ ] BLOCKED: owner — approve public operational claims and supply missing en/fr client copy, level/age translations, legal/operator/contact details and consent-approved teacher profiles; PUBLIC_SITE_COPY_APPROVED stays false
- [ ] BLOCKED: owner — first open programs and prices/VAT, final legal policies/review and publication, contact/placement privacy/retention/response times, canonical domain, staging authorization and UAT. No proposed masterplan prices or private teacher/student profiles seeded/published

## Not verified
Production CSS/font output and bundle budgets, full driver check/graph refresh/commit, browser/device/PWA install/offline/print behavior, Lighthouse/CLS, real providers and hosting. See docs/STATE.md; 007 was not started.
