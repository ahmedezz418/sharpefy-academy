# Prompt for Antigravity: spec 009 (course parity, categories, instructor finder)

You are still the **front-end and visual lead**. Same rules, ownership, ports and environment as `ANTIGRAVITY-REDESIGN.md` (re-read its "Ownership", "Environment" and "How to report" sections; they still apply:
you edit only `resources/**`, `public/`, `design/`, `vite.config.js`, `package.json`, `docs/DESIGN-LOG.md`, `docs/GAP-AUDIT.md`, your tasks in the spec, and `scripts/locale_keys_design.py`; no `git add`/`commit`; your server is port 8092).

## Why
The owner tried the platform and found many gaps: the course must be as complete as **Rocket LMS** (units, lessons, files, live sessions, assignments, FAQs...) but easier; courses need **categories** that appear as **sections on the home page**;
and they want an **instructor finder** like https://lms.rocket-soft.org/instructor-finder (teachers set a city, a **map** shows all of them, linked from the **header**).

## Read first
`docs/GAP-ANALYSIS.md` (the full gap list and priorities), `specs/009-course-parity-categories-instructors/spec.md` and `tasks.md` (you own every `[A]` task), `docs/REDESIGN-BACKEND.md` (backend contracts already built), `docs/DESIGN-BRIEF.md`.
Open https://lms.rocket-soft.org/instructor-finder and a Rocket course page in your browser to see the reference; copy the **capabilities**, not the look: our look is the Afiidah identity.

## Do this in order
1. **WP9-A, the walkthrough audit, FIRST.** Seed demo data if needed (`php artisan db:seed --class=DemoSeeder`). Sign in as each role (student, guardian, teacher, admin/super; staff need the 2FA code from `scripts/dev/otp.php`) and walk **every screen** at 360 and 1280 px in Arabic and English.
   Write `docs/GAP-AUDIT.md`: for each problem or missing thing give: screen/URL, what is wrong or missing, severity (blocker / major / minor), screenshot path (save in `design/screenshots/audit/`), and a one-line fix idea.
   Include things still running on mock adapters (`resources/js/adapters/*`) that must be wired to the real backend (list the endpoints), broken layouts, dead buttons, missing empty states, missing translations, anything that feels unfinished. Be harsh and specific. This list drives the next work.
2. Then build WP6 (categories UI and home sections), WP7 (instructor finder with a **Leaflet + OpenStreetMap** map, lazy-loaded on that page only; list synced with the map; filters; mobile map/list toggle; header link; teacher profile editor with a city picker; "Set my city" prompt; admin moderation), WP5 (Course Studio UI with tabs), WP8 (public course page).
   Codex builds the matching backend now (categories, instructor profiles, geocoder, discovery data, studio extras). Until an endpoint lands, build against the contract in the spec behind **one adapter file per feature**, and wire to the real endpoints as soon as they exist (check `tasks.md` Requests and `docs/REDESIGN-BACKEND.md`; Codex will add its contracts there).
3. Replace every mock adapter from spec 008 with the real endpoint where the backend exists. Record what you wired in `docs/DESIGN-LOG.md`.

## Quality bar and reporting
Same as before: bold Arabic, gradients and motion done with taste, RTL and LTR at 360/768/1280, no horizontal scroll, 44 px targets, 16 px inputs, gold focus rings, AA contrast, reduced motion, budgets (the map page lazy so other pages do not pay for it). Report after each work package in `tasks.md` and `docs/DESIGN-LOG.md`, with screenshots. Finish with the full `bash scripts/check.sh`.
