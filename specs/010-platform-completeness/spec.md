# 010 Platform completeness (P1 of the gap analysis)

**Status**: C backend implemented locally (2 Nov 2026); A UI and Claude acceptance remain pending. Authority: `docs/GAP-ANALYSIS.md` sections 1, 4, 5 (P1 rows) and `docs/GAP-AUDIT.md` (Antigravity's walkthrough; every finding that needs a backend change is a `[C]` item here).
Same ownership split as 008/009: **Codex** = `[C]` (backend, data, tests), **Antigravity** = `[A]` (UI) in a later run. Claude plans and verifies.

## Scope: what Codex builds now (backend + contracts, UI comes after)
1. **Course reviews and ratings**: only students with an active/completed seat can review; one per student per course; star rating + text; moderation (pending/approved/hidden) by staff; aggregates (average, count) on course and on instructor; public data exposes only approved reviews with first name + initial; tests (no review without a seat, no duplicates, no child names, moderation).
2. **Wishlist ("saved courses") and "continue learning"**: save/unsave endpoints, saved list, and a per-student summary (last lesson, progress %, next session) for the dashboard card.
3. **Course Q&A**: a student asks the course teacher a question inside a course; teacher/admin answer; visibility rules (private to the asker unless the teacher publishes the answer as an FAQ); notification hook.
4. **Settings area**: site identity (name, logo, favicon), contact details, social links, footer text, default SEO, languages enabled; stored in a `settings` table with a typed registry, cached, editable by staff, ar/en/fr where text; public site and shell read from it; tests.
5. **Home sections editor (backend)**: ordered, toggleable blocks (hero text, category sections, featured courses, featured instructors, testimonials, call-to-action) with per-language text; public home reads them; replaces hard-coded home composition; tests (order, hidden blocks never rendered, no unapproved copy in production).
6. **Reports**: enrolments, revenue (net of refunds), attendance rate, completion, teacher load, by date range and category; CSV export; staff only; query-count-safe (no N+1); tests.
7. **Roles and permissions**: keep the five base roles; add **custom staff roles** (e.g. finance, content, support) built from a permission matrix (spatie permissions) mapped to the existing policies and the navigation registry; a permission list per screen; admin screens return 403 without the permission; 2FA enforcement still applies to every staff-like role; audited changes; tests.
8. **Notification/email template editor (backend)**: per event, per language subject/body overrides with variables and a safe preview endpoint; fallbacks to built-in text; no raw HTML injection; tests.
9. **Content pages editor (backend)**: about, methodology, FAQ and the policy pages stored as versioned pages (draft/published, author, history), ar/en/fr; **policy pages cannot be published without the owner-approval flag** (existing legal gate); public site reads them; tests.
10. **Audit log viewer (backend)**: filterable, paginated read endpoint over the activity log for staff; export CSV; no secrets; tests.
11. **Users CSV import/export** (staff): bounded, validated, dry-run report, roles limited, no passwords in exports; tests.
12. **Fixes from the audit** (read `docs/GAP-AUDIT.md`, take every item that needs backend work and is not already listed): in particular let **teachers create draft courses** (staff approve/publish; a teacher can only edit their own drafts), expose English and French description fields where only Arabic was exposed, and list in `docs/REDESIGN-BACKEND.md` every endpoint the mock adapters in `resources/js/adapters/*` must be wired to (and any endpoint still missing).

## Not in this spec (waiting for owner answers, see gap analysis section 8)
Quizzes, paid 1-to-1 meetings, learning paths/bundles, installments, anything marked SKIP.

## Acceptance
All new endpoints have policies, validation and tests (authorisation, leakage, idempotency where it applies); ar/en/fr strings through `scripts/locale_keys_backend_*.py`; contracts documented in `docs/REDESIGN-BACKEND.md` (or a new `docs/BACKEND-010.md`); `bash scripts/check.sh` (what the sandbox allows) green; the driver verifies and commits.

## Decisions
2 Nov 2026, C: backend contracts are in docs/BACKEND-010.md; A-owned folders are untouched. Public HTML consumption remains A's task.
Reviews require an approved adult student and active/completed seat; no child review or identifying child data is published. Staff must review prose before approval.
Continue learning means the last existing published lesson with updated progress, not tracking page views; expired/paused seats revoke the summary immediately.
Q&A originals stay private; publication requires a separately authored ar/en/fr FAQ, never copying a child's question/name into public data.
Settings are typed, cached, allowlisted; ar remains enabled, EUR unchanged, logos/favicons reference existing local assets; no external asset fetch/upload was added.
Home PUT replaces a bounded ordered list under a lock. Production needs block approval plus the existing public-copy flag. No copy is seeded.
Pages are immutable revisions. Publishing a legal revision needs super_admin's explicit owner attestation; registration's legal config gate remains independent.
Legacy policy HTML stays 404 in production until A replaces the checklist renderer; the owner-approved JSON page reader is implemented.
Reports use inclusive UTC dates: cash captures less refund cash movements in the interval; completion uses current status of newly created seats;
attendance denominator is recorded rows, teacher load scheduled minutes. No VAT/accounting-profit or teaching-delivery inference.
Custom roles are staff_<identifier>, created/assigned only by super_admin; old screen middleware and model policies check permissions, 2FA still applies.
User imports create pending adult student/guardian/teacher accounts with random passwords and no invented consent; exports exclude children and secrets.
Audit exports omit descriptions/arbitrary properties. All CSVs neutralize formula prefixes. Template overrides are plain text with only url/site_name variables.
Teachers own new builder drafts and can submit, but cannot approve/price/schedule/publish. Historical authorship is not guessed.
Audit repair includes missing public category/instructor/filter/preview/media routes found in the current tree; existing 009 files/spec ownership is preserved.

## Not verified
A UI/adapters/locale JSON merge, public HTML settings/home/pages/reviews integration, production policy renderer, browser at 360/768/1280 ar/en/fr,
keyboard/contrast, production build/current bundle/font budgets/full driver check/commit. Build/commit are assigned to the external driver by the run override.
Application database migration, MySQL 8 locks/EXPLAIN, representative hosting/export limits, actual SMTP/provider delivery, owner copy/legal/VAT/launch decisions.
No real provider call, server start, application database change, seed, deployment or other spec implementation was performed.
