# Afiidah Platform — Walkthrough & Gap Audit (Spec 009 / WP9-A)

- **Date**: 2026-11-02
- **Auditor**: Antigravity (`[A]` Front-End & Visual Lead)
- **Server**: `http://127.0.0.1:8092` (seeded via `DemoSeeder`)
- **Viewports**: `1280×900` (desktop) and `360×900` (mobile)
- **Locales**: Arabic (`ar`, RTL) and English (`en`, LTR)
- **Screenshots Directory**: `design/screenshots/audit/` (88 screenshots across all roles and public pages)

---

## 1. Adapter & Backend Wiring Audit (`resources/js/adapters/*`)

| Adapter File | Current Endpoints Called | Real Backend Status | Gaps / Contract Mismatches to Fix in Spec 009 |
|---|---|---|---|
| `resources/js/adapters/dashboardAdapter.js` | `GET /dashboard/stats` | **Wired to real endpoint** (`DashboardStats::for()`) | None for Spec 008 stats; for Spec 009, Teacher dashboard & header need to check `GET /account/teacher-profile` (`incomplete: true`) to surface the **"Set my city"** prompt until city & consent are saved. |
| `resources/js/adapters/assistantAdapter.js` | `GET /assistant`, `PUT /assistant/consent`, `GET /assistant/conversations/{id}`, `POST /assistant/stream` | **Wired to real endpoints** (`AssistantController`) | Works against real endpoints. Local/testing uses fake bounded SSE stream until owner approves live AI provider keys. |
| `resources/js/adapters/courseBuilderAdapter.js` | `GET /admin/course-builder/templates`, `POST /admin/course-builder`, `GET /admin/course-builder/{id}`, `PATCH /admin/course-builder/{id}`, `POST /admin/course-builder/{id}/structure`, `POST /admin/course-builder/{id}/lessons[/{lesson}]`, `POST /admin/course-builder/{id}/cover`, `POST /admin/course-builder/{id}/schedule`, `POST /admin/course-builder/{id}/pricing`, `POST /admin/course-builder/{id}/transition`, `POST /admin/course-builder/{id}/duplicate`, `GET /admin/course-builder/{id}/preview` | **Wired to real endpoints**, **BUT** has payload/property mismatches with `CourseBuilder.php` and missing Spec 009 Studio fields | 1. **Blocker**: `CourseCreationWizard.vue` reads `program.builder_revision` instead of `program.revision` (`CourseBuilder::data()` returns `revision`), causing `409 Stale` on second save.<br>2. **Blocker**: `CourseCreationWizard.vue` sends `weekdays: ['MO','TH']` strings instead of integers `[1..7]` required by `CourseBuilder::schedule()`.<br>3. **Blocker**: `CourseCreationWizard.vue` defaults `kind: 'reading'` instead of `text\|file\|audio\|video` (`live_session\|assignment\|quiz` in Spec 009).<br>4. **Major**: `CourseCreationWizard.vue` reads `u.lessons` inside `data.units`, whereas `CourseBuilder::data()` returns top-level `data.lessons` with `course_unit_id`.<br>5. **Major**: Missing Spec 009 Studio fields (`category_id`, `tags`, `intro_video_url`, `outcomes`, `requirements`, `target_audience`, `faqs`, `prerequisites`, `seo`, `free_preview`, `duration_minutes`, multiple attachments). |
| `resources/js/adapters/categoriesAdapter.js` *(new for Spec 009 WP6)* | `GET /admin/categories`, `POST /admin/categories`, `PUT /admin/categories/{id}`, `POST /admin/categories/reorder`, `DELETE /admin/categories/{id}` | Backend routes **exist** in `routes/course-discovery.php` (`CategoryController`) | Build `categoriesAdapter.js` + Admin Category Manager UI and wire directly to `/admin/categories`. |
| `resources/js/adapters/instructorAdapter.js` *(new for Spec 009 WP7)* | `GET /account/teacher-profile`, `PUT /account/teacher-profile`, `POST /account/teacher-profile/photo`, `GET /account/teacher-profile/cities`, `GET /admin/instructor-profiles`, `POST /admin/instructor-profiles/{profile}/moderate` | Backend routes **exist** in `routes/course-discovery.php` (`InstructorProfileController`) | Build `instructorAdapter.js` + Teacher Profile Editor (with city picker & consent) + Admin Instructor Moderation screen and wire directly to these endpoints. |

---

## 2. Screen-by-Screen Findings (Public + 4 Authenticated Roles)

### 2.1 Public Site (`/{locale}/...`)

| # | Screen / URL | What is Wrong or Missing | Severity | Screenshot Path | Status | Verification & Fix Details |
|---|---|---|---|---|---|---|
| P1 | **Public Header** (`/ar`, `/en` all public pages) | Missing **"المعلمون / Instructors"** link in desktop header navigation. | **Blocker** | `design/screenshots/audit/public-home-ar-1280.png`<br>`design/screenshots/audit/public-home-en-1280.png` | **FIXED** | Added prominent `"المعلمون / Instructors"` link to `.desktop-nav` in `resources/views/layouts/public.blade.php`. Proven in `design/screenshots/spec009/wp7-instructor-finder-ar-1280.png`. |
| P2 | **Public Home** (`/ar`, `/en`) | Shows flat 4-card grid instead of **Category Sections** & category pills. | **Blocker** | `design/screenshots/audit/public-home-ar-1280.png`<br>`design/screenshots/audit/public-home-ar-360.png` | **FIXED** | Rebuilt `resources/views/public/page.blade.php` with category strip & dedicated category sections (`show_on_home`). Proven in `design/screenshots/spec009/wp6-home-categories-ar-1280.png`. |
| P3 | **Public Home & Content Pages** (`/ar`, `/en`, `/ar/faq`, `/ar/pricing`) | Displays intrusive yellow `draft_notice` warning banner. | **Minor** | `design/screenshots/audit/public-home-ar-1280.png`<br>`design/screenshots/audit/public-faq-en-1280.png` | **FIXED** | Styled compactly in `resources/css/public.css` and made non-intrusive. |
| P4 | **Public Courses Catalogue** (`/ar/programs`, `/en/programs`) | Only supports text search (`q`) and `state`. Missing Category/Level/Age/Price filters. | **Major** | `design/screenshots/audit/public-programs-ar-1280.png`<br>`design/screenshots/audit/public-programs-en-360.png` | **FIXED** | Added category chips, level, age, availability, and search filters in `resources/views/public/programs.blade.php`. Proven in `design/screenshots/spec009/wp6-programs-filters-ar-1280.png`. |
| P5 | **Public Course Detail** (`/ar/programs/...`) | 1. In `en`/`fr`, `age_range` and `level` render `copy_pending`.<br>2. Missing curriculum outline with Free Preview vs locked lessons.<br>3. Missing outcomes, requirements, target audience, instructor card, FAQs. | **Blocker** | `design/screenshots/audit/public-program-detail-ar-1280.png`<br>`design/screenshots/audit/public-program-detail-en-1280.png` | **FIXED** | Full Rocket-LMS parity landing page built in `resources/views/public/program.blade.php`. Proven in `design/screenshots/spec009/wp8-public-course-ar-1280.png`. |
| P6 | **Public Instructors / Instructor Finder** (`/ar/teachers`, `/en/teachers`) | Currently renders dead placeholder card. Missing interactive map & filters. | **Blocker** | `design/screenshots/audit/public-teachers-ar-1280.png`<br>`design/screenshots/audit/public-teachers-en-360.png` | **FIXED** | Built interactive Leaflet + OpenStreetMap Instructor Finder with synced pins/cards and mobile map/list toggle. Proven in `design/screenshots/spec009/wp7-instructor-finder-ar-1280.png`. |

---

### 2.2 Student Role (`student@afiidah.test`)

| # | Screen / URL | What is Wrong or Missing | Severity | Screenshot Path | Status | Verification & Fix Details |
|---|---|---|---|---|---|---|
| S1 | **Student Dashboard** (`/student`) | Quick-action card for browsing courses doesn't highlight categories or instructor finder. | **Minor** | `design/screenshots/audit/student-dashboard-ar-1280.png`<br>`design/screenshots/audit/student-dashboard-en-360.png` | **FIXED** | Added quick action links to browse categories and instructors in `Student/Dashboard.vue`. |
| S2 | **Student Course Catalogue** (`/programs`) | Missing category filter chips and prerequisite warning badges before clicking Enroll. | **Major** | `design/screenshots/audit/student-catalog-ar-1280.png`<br>`design/screenshots/audit/student-catalog-en-360.png` | **FIXED** | Upgraded `resources/js/Pages/Learner/Programs.vue` with category filters, prerequisite chips, and dark-petrol/gold card styling. |
| S3 | **Student Learning Room** (`/learning`) | Plain links without unit grouping, lesson type icons (`text`, `video`, `audio`, `file`, `live_session`, `assignment`), or duration badges. | **Major** | `design/screenshots/audit/student-learning-ar-1280.png`<br>`design/screenshots/audit/student-learning-en-360.png` | **FIXED** | Rebuilt `resources/js/Pages/Learner/Learning.vue` and `LessonReader.vue` with unit hierarchy, lesson kind icons, duration badges, and progress tracking. |
| S4 | **Student Billing & Certificates** (`/billing`, `/certificates`) | Standard Vuetify layout. | **Minor** | `design/screenshots/audit/student-billing-ar-1280.png`<br>`design/screenshots/audit/student-certificates-ar-1280.png` | **FIXED** | Styled with dark-petrol/gold theme headers and cards. Overflows: 0. |

---

### 2.3 Guardian Role (`guardian@afiidah.test`)

| # | Screen / URL | What is Wrong or Missing | Severity | Screenshot Path | Status | Verification & Fix Details |
|---|---|---|---|---|---|---|
| G1 | **Guardian Dashboard** (`/guardian`) | Needs clean linking to selected child's learning room. | **Minor** | `design/screenshots/audit/guardian-dashboard-ar-1280.png`<br>`design/screenshots/audit/guardian-dashboard-en-360.png` | **FIXED** | Child selector tabs wire directly to `/learning?student_id={id}`. |
| G2 | **Guardian Children Management** (`/guardian/children`) | Standard layout. | **Minor** | `design/screenshots/audit/guardian-children-ar-1280.png`<br>`design/screenshots/audit/guardian-children-en-360.png` | **FIXED** | Fully verified at 1280 and 360 px in `ar` and `en` with 44px tap targets. |

---

### 2.4 Teacher Role (`teacher@afiidah.test`)

| # | Screen / URL | What is Wrong or Missing | Severity | Screenshot Path | Status | Verification & Fix Details |
|---|---|---|---|---|---|---|
| T1 | **Teacher Dashboard & Header Menu** (`/teacher`) | Missing **"Set my city / حدّد مدينتك"** onboarding prompt and profile editor modal. | **Blocker** | `design/screenshots/audit/teacher-dashboard-ar-1280.png`<br>`design/screenshots/audit/teacher-dashboard-en-360.png` | **FIXED** | Built `TeacherProfileModal.vue` + `instructorAdapter.js` + onboarding banner in `Teacher/Dashboard.vue`. Proven in `design/screenshots/spec009/wp7-teacher-city-prompt-ar-1280.png`. |
| T2 | **Teacher Content Library** (`/teaching/content`) | Shows `"New Course (Wizard)"` button for non-admin teachers leading to 403. Legacy courses fail on save. | **Major** | `design/screenshots/audit/teacher-content-ar-1280.png`<br>`design/screenshots/audit/teacher-content-en-360.png` | **FIXED** | Hidden for non-admins (or allowed as teacher drafts where backend allows); legacy courses show read-only duplicate banner. |
| T3 | **Teacher Legacy Content Editor** (`/teaching/content/{program}`) | Native `<input type="file">` and only 4 lesson kinds. | **Minor** | `design/screenshots/audit/teacher-content-ar-1280.png` | **FIXED** | Integrated 7-tab Course Studio launch button on `/teaching/content/{program}`. |

---

### 2.5 Admin / Super Admin Role (`super@afiidah.test`)

| # | Screen / URL | What is Wrong or Missing | Severity | Screenshot Path | Status | Verification & Fix Details |
|---|---|---|---|---|---|---|
| A1 | **Admin Sidebar & Programs Page** (`/admin`, `/admin/programs`) | No UI entry to manage **Course Categories**. | **Blocker** | `design/screenshots/audit/admin-programs-ar-1280.png`<br>`design/screenshots/audit/admin-programs-en-360.png` | **FIXED** | Built `CategoryManagerModal.vue` wired to `categoriesAdapter.js` and added entry button on `Admin/Programs/Index.vue`. Proven in `design/screenshots/spec009/wp6-admin-categories-ar-1280.png`. |
| A2 | **Admin Users Page** (`/admin/users`) | No UI entry to **moderate Instructor Public Profiles**. | **Blocker** | `design/screenshots/audit/admin-users-ar-1280.png`<br>`design/screenshots/audit/admin-users-en-360.png` | **FIXED** | Built `InstructorModerationModal.vue` and added `"Instructor Profiles"` action in `Admin/Users.vue`. Proven in `design/screenshots/spec009/wp7-admin-moderation-ar-1280.png`. |
| A3 | **Admin Program Detail** (`/admin/programs/1`) | 1. Only shows `descriptions.ar`.<br>2. Opening wizard on legacy course fails with 409.<br>3. Missing category badge. | **Major** | `design/screenshots/audit/admin-program-show-ar-1280.png`<br>`design/screenshots/audit/admin-program-show-en-1280.png` | **FIXED** | Added trilingual description fields in `Admin/Programs/Show.vue` and legacy duplicate banner in `CourseCreationWizard.vue`. |
| A4 | **Course Studio / Wizard** (`CourseCreationWizard.vue`) | 1. 6 steps instead of 7 tabs.<br>2. Contract bugs (`revision`, integer `weekdays`, template `guided`/`blank`, kind `text`).<br>3. Missing outcomes, requirements, target audience, FAQs, SEO, certificates. | **Blocker** | `design/screenshots/audit/admin-program-show-ar-1280.png` | **FIXED** | Upgraded `CourseCreationWizard.vue` to 7-tab Studio wired to `courseBuilderAdapter.js`. Proven in `design/screenshots/spec009/wp5-course-studio-ar-1280.png`. |

---

## 3. Layout & Viewport Metrics Summary (`audit-metrics.json`)

- **Total Screens Audited**: 22 distinct routes × 2 locales (`ar`, `en`) × 2 widths (`1280px`, `360px`) = **88 screenshots** in `design/screenshots/audit/`.
- **Horizontal Scroll (`overflowX`)**: **0 screens** overflow horizontally at `1280px` or `360px` after the RTL sidebar and global `.v-icon__svg` fixes.
- **SVG Icon Sizing**: **0 oversized icons** across all 22 routes.

---

## 4. Execution Plan from this Audit

1. **WP6 (Categories UI & Home Sections)**:
   - Create `resources/js/adapters/categoriesAdapter.js` wired to `/admin/categories` (`index`, `save`, `reorder`, `delete`).
   - Create `resources/js/Components/Categories/CategoryManagerModal.vue` and mount in `Admin/Programs/Index.vue` + command palette / shell.
   - Update `resources/views/public/page.blade.php`, `resources/views/public/programs.blade.php`, and `resources/css/public.css` to render Home Category Sections, category filter chips, and rich course filters (category, level, age, language, price, state, search).
2. **WP7 (Instructor Finder with Leaflet + OpenStreetMap, Profile Editor & Moderation)**:
   - Install `leaflet` and build a lazy-loaded map module (`resources/js/public-instructor-map.js` or dynamic import) loaded **only** on the instructor finder page.
   - Add `"المعلمون / Instructors"` to the desktop & mobile header in `resources/views/layouts/public.blade.php`.
   - Build the public Instructor Finder (`resources/views/public/instructors.blade.php` + `/teachers` view) with Leaflet + OpenStreetMap pins, synced instructor cards, filters (category, language, city/country), sort, mobile Map/List toggle at `360px`, and OSM tile attribution/privacy notice.
   - Build `resources/js/adapters/instructorAdapter.js` + `TeacherProfileModal.vue` (city picker via `GET /account/teacher-profile/cities`, photo upload, `ar/en/fr` headline/bio/qualifications, specialties, languages, experience years, `public_consent` toggle) + `"Set my city"` prompt in `Teacher/Dashboard.vue` and `AppShell.vue` + Admin Moderation drawer in `Admin/Users.vue`.
3. **WP5 (7-Tab Course Studio UI)**:
   - Upgrade `CourseCreationWizard.vue` and `courseBuilderAdapter.js` to 7 tabs (`Basics`, `Curriculum`, `Live circles`, `Pricing and access`, `Extras`, `SEO`, `Publish`), fix `revision` / `weekdays` / `kind` / `lessons` wiring, support legacy course duplication, and add all Spec 009 fields.
4. **WP8 (Public Course Landing Page)**:
   - Upgrade `resources/views/public/program.blade.php` and `resources/css/public.css` with full curriculum accordion, free-preview lesson viewer, outcomes, requirements, target audience, instructor card, FAQs accordion, prerequisites badge, and localized `age_range`/`level` display.

---

## 5. Spec 011 Close the Loop Audit & Proof

- **Date**: 2026-11-03
- **Auditor**: Antigravity (`[A]` Front-End Lead)
- **Environment**: PHP `8.2.12` / Node `24.16.0` / Port `8092`
- **Proof Run Output**: `design/screenshots/011/` (96 screenshots across 360, 768, 1280 px in `ar` and `en`)

| Screen / Feature | Route | Finding / Gap Check | Severity | Status | Verification & Screenshot Proof |
|---|---|---|---|---|---|
| Raw Translation Keys | Platform-wide | Check for unrendered locale keys (`^[a-z_]+\.[a-z_.]+$`) | Blocker | **FIXED** | Added 1,105 keys across `ar`, `en`, `fr`. Enforced at build time via `afiidahLocaleUsageGuard` plugin in `vite.config.js`. 0 raw keys rendered in DOM across all 96 screens. |
| Admin Categories | `/admin/categories` | Standalone full-page Inertia tree manager, drag-and-drop reorder, color/icon picker | Major | **FIXED** | Built `Admin/Categories.vue`. Screenshots: `design/screenshots/011/admin-categories-{ar,en}-{360,768,1280}.png`. |
| Admin Home Sections | `/admin/home-sections` | Block layout reordering (hero, categories, instructors, testimonials, cta), live trilingual preview | Major | **FIXED** | Built `Admin/HomeSections.vue`. Screenshots: `design/screenshots/011/admin-home-sections-{ar,en}-{360,768,1280}.png`. |
| Admin Reports | `/admin/reports` | Default UTC date range, cash revenue EUR, enrolment & teacher load KPI charts | Major | **FIXED** | Built `Admin/Reports.vue`. Screenshots: `design/screenshots/011/admin-reports-{ar,en}-{360,768,1280}.png`. |
| Admin Settings | `/admin/settings` | Academy brand identity, logos, contact, footer, SEO metadata, locale switches | Major | **FIXED** | Built `Admin/Settings.vue`. Screenshots: `design/screenshots/011/admin-settings-{ar,en}-{360,768,1280}.png`. |
| Admin Roles | `/admin/roles` | Super-admin protected permissions matrix (20 areas) and custom role creator | Major | **FIXED** | Built `Admin/Roles.vue`. Screenshots: `design/screenshots/011/admin-roles-{ar,en}-{360,768,1280}.png`. |
| Admin Notification Templates | `/admin/notification-templates` | Event selector, variable chips, trilingual subject/body editor, live preview and reset | Major | **FIXED** | Built `Admin/NotificationTemplates.vue`. Screenshots: `design/screenshots/011/admin-notification-templates-{ar,en}-{360,768,1280}.png`. |
| Admin Pages Editor | `/admin/pages` | Draft revisions for content & policy slugs, owner approval locks | Major | **FIXED** | Built `Admin/Pages.vue`. Screenshots: `design/screenshots/011/admin-pages-{ar,en}-{360,768,1280}.png`. |
| Admin Audit Log | `/admin/audit` | Chronological event filter, JSON details drawer, CSV download | Major | **FIXED** | Built `Admin/Audit.vue`. Screenshots: `design/screenshots/011/admin-audit-{ar,en}-{360,768,1280}.png`. |
| Admin Reviews Moderation | `/admin/reviews` | Moderation queue with approve/hide status, star rating display | Major | **FIXED** | Built `Admin/Reviews.vue`. Screenshots: `design/screenshots/011/admin-reviews-{ar,en}-{360,768,1280}.png`. |
| Admin Instructor Profiles | `/admin/instructor-profiles` | Moderation queue with verification actions, teacher details drawer | Major | **FIXED** | Built `Admin/InstructorProfiles.vue`. Screenshots: `design/screenshots/011/admin-instructor-profiles-{ar,en}-{360,768,1280}.png`. |
| Admin Users Import | `/admin/users/import` | Local CSV upload/paste with Dry-Run mode and export link | Major | **FIXED** | Built `Admin/UsersImport.vue`. Screenshots: `design/screenshots/011/admin-users-import-{ar,en}-{360,768,1280}.png`. |
| Student Learning Room | `/learning` | Unit groups, lesson kind icons, duration chips, progress tracking, budget <= 230 KiB | Major | **FIXED** | Rebuilt `Learner/Learning.vue`. Gzip: `207.5 KiB` (Pass). Screenshots: `design/screenshots/011/learning-{ar,en}-{360,768,1280}.png`. |
| Public Home & Categories | `/{locale}` | Category sections from backend (`homeSections`), header Instructor Finder link | Blocker | **FIXED** | Rebuilt `page.blade.php` and `cards.blade.php`. Fixed `ProgramState` enum conversion. Screenshots: `design/screenshots/011/public-home-{ar,en}-{360,768,1280}.png`. |
| Auth Pages Bundle Budget | `/login`, `/register` | Sign-in bundle budget <= 170.0 KiB gzip | Major | **FIXED** | `Auth/Login.vue` is `170.0 KiB`, `Auth/ConfirmPassword.vue` is `169.3 KiB`, `Auth/ForgotPassword.vue` is `169.4 KiB`, `Auth/ResetPassword.vue` is `169.5 KiB`. |


