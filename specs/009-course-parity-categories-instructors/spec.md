# 009 Course parity, categories and instructor finder

**Status**: planned (3 Nov 2026). Authority: `docs/GAP-ANALYSIS.md` (every P0 row is in scope), `docs/DESIGN-BRIEF.md` (visual), masterplan. Builds on 008 (course builder, navigation, redesign).
Claude plans and verifies; **Codex** does the `[C]` work, **Antigravity** the `[A]` work (same ownership folders as spec 008; see its `spec.md` table).

## Goals (the owner's words)
1. A course as **complete as Rocket LMS** (units, lessons, files, live sessions, assignments, FAQs, outcomes...) but with a **much easier experience**.
2. **Categories and sections**: a course belongs to a category; categories appear on the home page.
3. An **instructor finder** like `lms.rocket-soft.org/instructor-finder`: the teacher sets a city in their profile, a **map** shows all teachers, linked from the **header**.
4. A real gap list and the start of closing it (`docs/GAP-ANALYSIS.md`, task 009-A).

## Work packages
**WP1 Categories** [C]: `categories` (parent_id, slug, name ar/en/fr, description, icon key, image, colour, position, active, show_on_home, featured), admin CRUD with reorder and safe delete (cannot delete a category that has courses: move them first),
programs get `category_id` (primary) + tags; migrate the 8 departments into root categories (keep `department_id` working); policies, activity log, tests. Public data: category tree, category page data, home sections data (category, its listed courses, order).
**WP2 Course Studio parity** [C]: extend the 008 builder (same revision/409 rules): `extras` = learning outcomes, requirements, audience, FAQs (all translatable lists), intro video (approved hosts), tags, SEO (slug, meta title/description, share image), co-teachers, related courses, access window (optional days), certificate rule (optional);
curriculum items beyond lessons: **live session**, **assignment** reference, **quiz placeholder** (off); **multiple attachments per lesson**, lesson duration, **free-preview** flag; **prerequisites enforced** at enrolment with a clear message; readiness checklist updated; tests incl. leakage (free preview shows only that lesson).
**WP3 Instructor profile and location** [C]: `instructor_profiles` (user, slug, photo (private upload + public derivative rules), headline, bio ar/en/fr, specialties (categories), languages, qualifications text, experience years, country, city, lat/lng, `public_consent`, `approved_at`, `approved_by`, visibility);
**`Geocoder` interface**: default driver = a bundled curated city list (Arab world, Europe, North America; ar/en/fr names; coordinates), optional Nominatim driver config-off; **city-level coordinates only** (rounded, never an exact address);
teacher self-edit endpoints (`/account/teacher-profile`), admin moderation (approve/hide), "profile incomplete" flag for the prompt, tests (consent required, nothing public before approval, coordinates rounded, other teachers cannot edit).
**WP4 Public discovery data** [C]: `/{locale}/instructors` data (filters: category, language, city/country; sort; pagination; map JSON with bounding box and clustering-friendly minimal fields), `/{locale}/instructors/{slug}`, `/{locale}/categories/{slug}`, course list filters and search (category, level, age, language, price, availability), home category sections, public course page data (curriculum outline with locked lessons and free previews, instructor, FAQs, outcomes, plan, seats, schedule). Cached like the 006 public pages; no private data; tests.
**WP5 Studio UI** [A]: the Course Studio with tabs (Basics, Curriculum, Live circles, Pricing and access, Extras, SEO, Publish), inline help, autosave, preview; category picker; drag-and-drop curriculum with item types; attachments; free-preview toggle; readiness jump-to-problem.
**WP6 Categories UI** [A]: admin category manager (tree, drag to reorder, icon/image/colour picker, show on home), category public pages, home sections (carousels) with the new identity, filters/search UI on the courses page.
**WP7 Instructor finder UI** [A]: the page (**Leaflet + OpenStreetMap**, lazy-loaded on this page only; pins/clusters, card list synced with the map, filters and sort, mobile layout with a map/list toggle), instructor detail page, **header link "المعلمون / Instructors"**, teacher profile editor (photo, bio, specialties, city picker with search), "Set my city" prompt in the teacher header menu and dashboard, admin moderation screen. Note the privacy line: tiles are requested from OpenStreetMap, so mention it in the privacy page text request (owner approves the wording).
**WP8 Public course page UI** [A]: curriculum outline, free-preview lessons, instructor card, FAQs, reviews placeholder, plan/seats/schedule, enrol CTA, SEO markup.
**WP9-A Walkthrough audit** [A]: sign in as each role, walk every screen at 360 and 1280 in ar and en, and write `docs/GAP-AUDIT.md`: each bug or missing thing with the screen, a screenshot path, severity and a one-line fix idea. Do this **first**, before building, so the findings shape the work.

## Acceptance
- A teacher can fill a profile, pick a city, give consent; after admin approval they appear on the map and the list; before that nobody can see them.
- Instructor finder: map + cards, filters, sort, works at 360 px, link in the header, no private data, coordinates city-level.
- An admin can create/reorder categories, assign a course to one, and the home page shows category sections in that order.
- A course created in the studio can have units, lessons of every type, FAQs, outcomes, tags, SEO, attachments and a free-preview lesson, and the public course page shows them correctly; prerequisites block enrolment with a clear message.
- ar/en/fr for every string; budgets (map page lazy; public pages still Lighthouse 90+); `bash scripts/check.sh` ALL GOOD.

## Out of scope here (see gap analysis P1/P2)
Reviews and ratings, wishlist, quizzes, paid 1-to-1 meetings, reports, roles matrix, settings area, template editor.

## Decisions
(Owners append dated decisions.)

## Not verified
(Owners append.)
