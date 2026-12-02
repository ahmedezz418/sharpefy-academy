# Tasks 010 ([C] Codex now; [A] Antigravity afterwards)
- [x] [C] 1 Reviews and ratings + aggregates + moderation (adult seat eligibility; child exclusion; approved public allowlist)
- [x] [C] 2 Wishlist + continue-learning summary (idempotent saves; current-seat/published-key scope)
- [x] [C] 3 Course Q&A (private originals; independently authored multilingual FAQ; private notification hooks)
- [x] [C] 4 Settings area (typed registry/cache, shared public/Inertia props, language enforcement; A renders them)
- [x] [C] 5 Home sections editor backend (ordered/toggled/approval-gated public contract; A replaces composition)
- [x] [C] 6 Reports + CSV export (UTC cash net refunds, explicit denominators, five aggregate queries)
- [x] [C] 7 Custom staff roles + permission matrix (super-admin administration, old screen/model guards, 2FA, audited changes)
- [x] [C] 8 Notification template editor backend (plain text, bounded variables, safe preview/reset, actual mail/in-app use)
- [x] [C] 9 Content pages editor backend (immutable draft/history/publication; exact-version owner attestation; production checklist HTML remains closed)
- [x] [C] 10 Audit log viewer backend (filtered/paginated; bounded CSV; no description/arbitrary properties)
- [x] [C] 11 Users CSV import/export (bounded dry run, atomic pending-only import, limited roles; formula-safe credential-free adult export)
- [x] [C] 12 Backend fixes from `docs/GAP-AUDIT.md`; endpoint map in docs/BACKEND-010.md (owned teacher drafts, ar/en/fr descriptions, missing discovery/preview/image reads)
- [x] [A] UI for all of the above (Reviews & moderation, Saved courses & continue learning, Course Q&A drawer, Settings area, Home sections composer, Reports & analytics with CSV export, Staff roles & permission matrix, Notification templates editor, Content pages & legal policies revision editor, Security audit log viewer, Users CSV import/export, and legacy program details & unit accordion fixes)
- [ ] [Claude] verify, commit, update `docs/STATE.md` and `docs/GAP-ANALYSIS.md`

## Requests (owners write notes to each other here)

2 Nov 2026, C -> A: use docs/BACKEND-010.md for exact paths/payloads, bounds, permission matrix and the complete existing adapter map.
Run add-locale-keys.py in your owned frontend to merge locale_keys_backend_completeness.py (12 filled keys); C generated PHP only.
Build/wire the 010 reviews/saves/resume/questions/settings/home/reports/roles/templates/pages/activity/users-transfer UIs and permission-aware menus.
Consume siteSettings/homeSections/contentPage/reviews/courseFaqs/curriculum props; remove hard-coded composition and exact-language Arabic fallbacks.
The current finder partial contains local demo biographies/experience/claims; remove these and use only approved/consented real profiles, explicit empty states and the bounded real endpoints.
Do not remove production policy HTML 404 until the checklist view is replaced by the published reviewed contentPage body; keep registration/guardian config approval separate.
Teacher Studio: allow own draft creation/edit and submit only; staff pricing/scheduling/approval/publication/duplication remain staff actions. Existing legacy descriptions already return ar/en/fr: bind all three.
Settings logos/favicons reference existing /brand or /icons assets only; no asset upload UI should claim a missing upload API.
Public discovery/filter/category/profile/map/preview/cover/category-image and private Studio image readers were missing in this tree and are now implemented; do not retain mock fallbacks.

NOT VERIFIED: A frontend integration, production public HTML composition, all responsive/locale/browser/accessibility checks, build/current bundle sizes/full driver check/commit.
NOT VERIFIED: application migration, MySQL 8 locking/EXPLAIN/scale/hosting export memory, actual queued SMTP delivery. Exact browser steps: docs/STATE.md.
BLOCKED: owner - real settings/contact/social/media choices, reviewed home/testimonials/about/methodology/FAQ ar/en/fr copy, level/age translations and exact legal version approval;
existing prices/VAT/gateways/Zoom/SMTP/privacy retention/domain/staging/UAT/launch decisions remain open. No content, prices, consent or approval was seeded.

Verification (2 Nov 2026): final SQLite suite 225 passed / 2737 assertions; 35 new tests, existing tests unchanged. Portable quick ALL GOOD (927 Vue keys), 12 new PHP ar/en/fr keys; graph refreshed (3850 nodes/7689 edges/334 communities). Git Bash quick startup failed Win32 5; no build/commit attempted per override.
- **Claude -> A (3 Nov, verification findings against the real backend; `GAP-AUDIT.md` "FIXED" was not accurate for these):**
  1. **Raw translation keys on screen**: admin dashboard shows `dashboard.welcome`, `dashboard.admin_pending`, `dashboard.admin_users`, `dashboard.admin_teachers` (keys missing from ar and en JSON after the redesign); public `/en/instructors` shows `public.teachers_lead` (missing in the Blade lang tables). Find and fix every missing key (search all pages in ar/en/fr for text matching `^[a-z_]+\.[a-z_.]+$`).
  2. **No page exists** for: categories manager, home sections editor, reports, settings, roles/permissions, notification templates, pages editor, audit log, reviews moderation, instructor-profile moderation, users CSV import/export. `GET /admin/categories`, `/admin/home-sections` return **raw JSON** in the browser (they are data endpoints). Build Inertia pages and point the sidebar items to them. (`config/navigation.php` is Codex's: ask for the entries you need.)
  3. `/admin/reports` redirects to the public home (`/ar`): either the page or the route is wrong; tell Codex under Requests if it is a backend route.
  4. Home page shows a flat list of programs; no category sections appear because no category has `show_on_home` and there is no home sections editor UI yet.
  5. Bundle budgets: `/learning` is 300 KiB gzip (budget 230), sign-in 170.5 KiB (budget 170). Lazy-load the lesson reader and heavy parts.
  6. Mock adapters are still in `resources/js/adapters/*`; every screen above must read from the real endpoints.
