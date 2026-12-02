# 006 Public site

**Status**: implemented and tested locally; build/browser/Lighthouse and owner publication gates remain. Authority: masterplan §4, §12, §16, §17. Depends on 005 (forms) and 003 (prices). **Needs the client's real copy.**

## Stories
- As a visitor I open a fast, server-rendered site in Arabic (default), English or French with a language URL prefix and correct `lang`/`dir`.
- I read: home, programs (list and detail with circles and seats), pricing (from plans; nothing is shown without a price the client set), about,
  methodology, children and youth, teachers, FAQ, contact, the placement form, certificate verification, and the policy pages.
- I can install the site as an app (PWA manifest, icons) and it works on a phone first.
- Search engines can index it: titles, descriptions, canonical and hreflang, sitemap, structured data for courses.

## Acceptance
Lighthouse mobile >= 90 (performance, accessibility, best practices, SEO) on the staging subdomain; no Vue on these pages; full-page cache for guests;
no layout shift; fonts self-hosted; 360/768/1280 in all three languages with no horizontal scroll; wording taken verbatim from the masterplan §12 or marked as placeholder.

## Constraints
Copy for pages not in the masterplan comes from the client. Policy pages (terms, privacy, refunds) need legal review: ship the masterplan §16 structure with a visible
"pending legal review" flag in staging only. The home hero is a mood reference only (the old project's hero): rebuild with Blade/CSS, do not copy markup.

## Out of scope
Blog, marketplace, forums (removed by design).

## Decisions
- Public Blade/Tailwind pages use /ar, /en and /fr; / redirects to /ar. Existing private /programs and 005 routes keep their behavior. The prefix overrides session/query/account language without updating the account.
- Public queries select an explicit whitelist, never handbook content, lessons, staff_notes, enrollments or users. The catalog follows ProgramState::isListed (open/full/started); home shows open programs only. Circles expose schedule/time zone and aggregate seats, never a roster. Actual enrollment/payment stays behind the existing account guards.
- Prices come only from active EUR plans with an owner-set non-null amount on listed programs; no masterplan proposal prices appear. Course JSON-LD has no speculative offers/accreditation. Missing en/fr model translations and Arabic-only level/age fields show an explicit copy placeholder.
- Masterplan §12 Arabic prose/FAQ and §16 drafting structure are verbatim in the locale source table. The fee proposal/price FAQ is omitted until owner prices exist. English/French navigation is filled; unapproved client prose stays explicitly pending. Editorial previews are visibly flagged outside production; production suppresses unapproved promotional prose. PUBLIC_SITE_COPY_APPROVED defaults false and keeps indexing off until all languages/claims are reviewed.
- No public-profile consent/model exists for teachers. The teachers page shows the source introduction and an explicit profile placeholder, never private account names, emails or qualifications. The operator/contact information is also an explicit owner placeholder.
- §16 is a legal drafting checklist, not effective terms: all eight policy pages are non-production previews with a legal-review flag; production returns 404 and the footer marks policies pending. Publishing reviewed legal text remains owner work.
- Contact/placement embed the same renderer used by 005. Prefixed submissions reuse FormService and its policies/consent/private files/throttle. Draft forms stay unavailable; placement requires an adult account. Form pages and verification are always private/no-store and excluded from sitemap.
- Certificate verification accepts a validated code and exposes only code/kind/date/revocation. Unknown valid-format codes get the masterplan's neutral failure message; no names, programs, private grades or accreditation claims are disclosed.
- Guest cache stores rendered HTML only, never cookies/headers/tokens. Auth, query strings, Inertia and flashed validation/old-input sessions bypass it. Program/plan/circle/enrollment/department changes and user deletion invalidate immediately and again after transaction commit; source/manifest/version/environment/approval changes also vary the key. Bulk SQL/imports outside model events require cache:clear or a version bump.
- PWA uses a code-native open-book mark. The worker caches only three generic offline text pages; public live prices/forms/verification and all private requests are never stored. Secure-context install and actual browser offline behavior remain to verify.
- Palette mirrors the existing petrol/amber tokens as public CSS variables. Cairo Arabic and Jakarta Latin fonts are self-hosted with licenses; the public CSS entry is separate from Vue/Vuetify. No external fonts, external calls or old-project markup were used.

## Not verified
No production build or commit attempted, per run override. The current pre-006 manifest lacks resources/css/public.css; current public bundle sizes are not claimed. Quick checks are green; full scripts/check.sh is for the outside driver. graphify query/explain/update were attempted but the Python module is unavailable; driver refresh is still required.
No browser at 360/768/1280, French/device checks, font/CLS measurements, staging Lighthouse, PWA install/offline interaction, real services, MySQL concurrency, hosting or UAT. Exact browser steps and owner gates are in docs/STATE.md. Local-only; no deployment or 007 implementation.
