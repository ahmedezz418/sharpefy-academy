# 008 Redesign: identity, shell, dashboards, course builder, assistant

**Status**: Codex backend implemented locally; Antigravity UI and Claude acceptance remain open. Written 2 Nov 2026 from the owner's feedback ("no good design yet"). Read `docs/DESIGN-BRIEF.md` first: it is the visual authority.
Claude only plans, verifies and merges. **Antigravity (Gemini) and Codex do the work.**

## Who does what (ownership by folder, so nobody collides)
| Owner | Owns | Tools |
|---|---|---|
| **A = Antigravity** | `resources/js/**`, `resources/css/**`, `resources/views/**` (Blade public site, partials), `public/` assets and fonts, `design/`, `tailwind`/`vite` config, `docs/DESIGN-LOG.md` | IDE with a browser: sees and tunes the visuals |
| **C = Codex** | `app/**`, `database/**`, `routes/**`, `config/**`, `lang/**`, `tests/**`, `scripts/locale_keys_backend_*.py` | PHP tests, no browser, no build, no git |
Shared files (`docs/STATE.md`, `specs/008*/tasks.md`) are edited by their owner for their own tasks only. A adds UI strings in `scripts/locale_keys_design.py`;
C adds server/UI strings in `scripts/locale_keys_backend_*.py`; run `python scripts/add-locale-keys.py` after either. Never edit another owner's folder: write a note under
"Requests" at the bottom of `tasks.md` instead.

## Goals (from the owner)
1. One identity everywhere: the home page's dark petrol + gold, bold modern Arabic type, gradients and tasteful motion, on **every** screen, button, menu and list.
2. A rich dashboard per role with statistics, details and quick-action buttons.
3. A sidebar that **groups similar tabs under one heading** so an admin never gets lost.
4. A great icon library, strong buttons and tabs.
5. A **course-creation system with a top-level user experience**: easy, smooth, and explained in detail at every step.
6. A place for an **AI personal assistant**.
7. A beautiful sign-in page for each kind of user, true to the brand.
8. The public site restyled to match (same tokens, same motion language).
Later (separate step): the owner supplies a catalogue file with course images; an importer will seed the courses.

## Work packages
**WP1 Design system** (A): tokens, gradients, glass, typography pair chosen after a side-by-side test, motion tokens, Vuetify theme override (dark + light), logo SVG, base components
(button, tab, chip, card, stat card, input, select, dialog, drawer, table, toast, skeleton, empty state, page header with breadcrumb and help). Everything else depends on this.
**WP2 Icons** (A): offline Iconify set via `unplugin-icons`, `AppIcon`, dev icon gallery, replace `@mdi/js` usage.
**WP3 Shell** (A): rebuilt app shell: grouped sidebar (see below), rail mode, command palette (Ctrl/Cmd+K: go to, search people/programs, quick actions), top bar (search, notifications bell,
assistant button, language, theme, user menu), mobile drawer + bottom quick bar, breadcrumbs, page transitions.
**WP4 Navigation registry** (C): `App\Navigation` + `config/navigation.php`: groups and items per role with icon key, permission, badge source, search keywords, ar/en/fr labels; shared
through Inertia; tests that every route in a menu exists and that nobody sees a link they cannot open.
**WP5 Sign-in pages** (A): learner, teacher and admin each get a distinct, branded, animated page (logo reveal, kufic backdrop, gradient, role-specific copy and illustration), plus
register, forgot, reset, two-factor, security. Same components, three moods.
**WP6 Dashboards**: (C) `DashboardStats` services + endpoints with caching and tests: admin (users, pending approvals, revenue 7/30/90 days, seats filled, sessions today, awaiting
transfers, open requests, submissions waiting, attendance rate, series for sparklines), teacher (today's sessions, attendance to mark, submissions to review, class progress),
student (next session, tasks due, progress, streak-free encouragement), guardian (each child at a glance, invoices due). (A) the pages: hero band, stat cards with sparklines and
deltas, charts (lightweight, SVG or lazy chart lib), quick-action buttons, activity feed, calendar strip, "needs your attention" list, skeletons, empty states.
**WP7 Course builder**: (C) backend: draft courses with **autosave**, readiness checklist (what is missing before publish), unit/lesson tree with reorder, upload endpoints for covers, PDFs,
audio and video links within Hostinger limits (chunked or direct, with clear errors), duplicate course, templates, publish/unpublish with state-machine rules, preview-as-student data,
activity log, and a **bulk import** command/service (CSV/XLSX/JSON + images folder or zip, dry-run mapping report). (A) the wizard UI: steps (Basics, Structure, Content and media,
Circles and schedule, Pricing, Review and publish), a visible progress rail, autosave indicator, inline field help with examples and "why we ask", a help drawer per step, drag-and-drop
structure, upload progress, live student preview, readiness checklist that jumps to the problem, success screen with next actions, and a first-run guided tour. It must feel effortless.
**WP8 Assistant**: (C) `AssistantProvider` interface + registry (Claude, OpenAI, Gemini drivers **off**; Fake driver for dev/tests), conversation store, role-aware tools (read-only first:
explain this screen, find a setting, draft a course description, translate a draft through the existing `TranslationDrafter`), privacy guard (no personal data sent without per-user
consent, redaction, no teacher-only or other-family data), rate limits and a monthly cost cap, streaming (SSE) endpoint, audit, tests with the fake. (A) the panel UI: slide-over from the
top bar and sidebar, suggested prompts per screen, streaming text, copy/insert-into-field actions, clear consent and "off" states.
**WP9 Public site restyle** (A): the Blade site uses the same tokens, type, gradients and motion (hero from the live home's mood), still no Vue, still Lighthouse mobile 90+.
**WP10 Quality** (A+C then Claude): ar/en/fr parity, accessibility (focus, contrast, labels), budgets measured, screenshots at 360/768/1280 in ar and en (A saves them in
`design/screenshots/`), tests green, docs updated.

## The grouped sidebar (admin; other roles get their own subset)
- **Overview**: Dashboard, Activity
- **Learning**: Programs, Courses and content, Circles and sessions, Assignments and reviews, Certificates
- **People**: Students and families, Teachers, Approvals, Requests (placement, support), Messages
- **Money**: Payments, Invoices, Plans and prices, Discount codes and supported seats
- **Communication**: Forms and inbox, Notifications, Translations
- **Insights**: Reports (later)
- **System**: Settings, Security and 2FA, Privacy requests, Backups and health, Audit log
Groups collapse and remember their state; the active group opens; each item has an icon, a badge when something needs attention, and search keywords for the command palette.

## Acceptance
- Every screen uses the new identity; no leftover default Vuetify/Material look.
- Sign-in per role is distinct and on-brand; the dashboard per role is rich (stats, sparklines, quick actions, attention list).
- The sidebar is grouped, collapsible, searchable; admin can reach any screen in at most two clicks or Ctrl+K.
- A new course can be created, structured, given media, scheduled, priced and published through the wizard without reading documentation; each step explains itself.
- The assistant panel works against the fake driver with consent and privacy guards tested; real providers stay off.
- Budgets in `docs/DESIGN-BRIEF.md` met and measured; 360/768/1280 in ar and en have no horizontal scroll; keyboard and contrast pass; `bash scripts/check.sh` ALL GOOD.

## Out of scope now
The catalogue import with the owner's file and images (next step), real AI provider keys, reports module, native mobile app.

## Decisions
- C, 2 Nov 2026: preserve existing role/2FA/policy authorization and program state machine; omit menu entries without implemented routes rather than create dead destinations. Labels/keywords are ar/en/fr; assistant is a panel action. Existing combined people/payment screens remain combined.
- C, 2 Nov 2026: DashboardStats is a 30-second per-role/family/assignment-scope cache. Financial series are gross confirmed captures, not net revenue; windows/today use explicit UTC reporting. Existing open/new/reviewing/accepted/needs_redo states are reused. Student progress ignores drafts/deleted lesson keys; no streaks.
- C, 2 Nov 2026: builder courses reuse Program/Lesson with stable CourseUnit IDs and a locked revision. Draft-only editing, full checklist before opening registration, original review transitions, private signed media and whitelisted preview. Legacy courses keep their editor; legacy mutation routes reject builder-managed courses. Held-seat courses cannot return to draft: duplicate to preserve live learning content.
- C, 2 Nov 2026: blank/guided templates contain only empty structure. Deep duplication preserves all translations/content and independent private files, excluding staff notes/prices/schedules/seats/progress. Direct uploads use existing MIME/extension/PHP limits; no shared-hosting media conversion. Wizard pricing/scheduling create plans/circles using explicit staff input, never seeded owner decisions.
- C, 2 Nov 2026: create-only atomic importer with dry-run mapping: CSV/XLSX basics and covers, JSON optionally text unit/lesson trees; 200-row/10MiB catalogue bounds, safe folder/ZIP covers, no formulas/XML entities/traversal/extraction/silent updates. Unknown price/state/staff fields rejected. Real catalogue execution waits for the owner.
- C, 2 Nov 2026: assistant defaults off/cap 0; fake only in local/testing. Claude/OpenAI/Gemini have bounded text-only adapters tested via HTTP fakes; all stay disabled behind driver/approval/model/key/owner cost-bound gates. Model/cost/account/privacy approval and live activation remain owner gates. Tools read only navigation metadata or caller-authored draft text through existing TranslationDrafter, never business records. No autonomous field insertion/publication.
- C, 2 Nov 2026: exact-version per-user consent, no children/impersonation, heuristic input/output redaction, encrypted redacted history/own export, metadata-only audit, 10 requests/minute and conservative globally locked monthly reservations before calls. Reservations remain spent on failures. Bounded fake output is validated/stored before POST SSE framing; no live-provider streaming claim.
- C, 2 Nov 2026: highest-priority ownership override forbids writing resources/js even through the locale generator. The backend locale table writes only lang/*/redesign.php when run directly; A runs add-locale-keys.py to merge Vue JSON. API contracts and UI integration requests: docs/REDESIGN-BACKEND.md and tasks.md.

## Not verified
- C, 2 Nov 2026: A's UI/screenshots/locale JSON merge, browser/device/keyboard/contrast and 360/768/1280 ar/en/fr acceptance, production build/current bundles/full driver check/commit remain open. C did not edit A-owned folders, build or commit.
- Actual MySQL 8 concurrent autosave/budget locking, hosting import/upload/SSE scale, real catalogue, real AI/translation/provider/SMTP delivery, owner prices/type/provider/privacy/retention decisions and launch/UAT remain unverified. Redaction is heuristic and not a general PII guarantee. Test evidence is recorded in STATE.md; no whole-spec completion is claimed.
