# Tasks 012 ([C] Codex, [A] Antigravity)
- [x] [C] `docs/BACKEND-012.md` (first)
- [x] [C] Catalogue parser + `afiidah:import-catalogue` (dry-run, idempotent, verbatim test) + `programs.json` + `parse-report.md`
- [x] [C] Categories tree from the department map; all programs assigned
- [ ] [C] Seed state approved + waitlist for the 58; counts reported
  - Implemented/tested: new/untouched handbook programs use legal transitions; pristine SQLite import gives 58/58. Local application dry-run -> import: 6 created, 52 updated, 4 categories created, 8 updated; repeat: 0 changes, 58 unchanged. **55/58 approved + waitlist**; three pre-existing admin states preserved.
  - **BLOCKED: owner** — AR00 is in_review / waitlist=false; AR01 registration_open / waitlist=false; QR08 registration_open / waitlist=true. Decide their states through the normal admin workflow; importer never overrides them. This is the only unfinished C seed target.
- [x] [C] Public data: home sections (+ new `latest_courses` and `category_sections`), categories index, category page, all-courses filters, course page data + tests
- [x] [C] DemoSeeder audited: DEMO-011 codes/categories are separate; no change needed, no application demo re-seed performed
- [x] [A] Public home rebuilt like the live home + category/featured/latest sliders + category sections
- [x] [A] Categories index page, category page, all-courses page, course page restyle
- [x] [A] Generated cover component
- [x] [A] Screenshots, DESIGN-LOG, budgets
- [x] [Claude] verification sweep (check ALL GOOD, 250 tests, home/programs open at 8090 no overflow), commit

## Requests (owners write notes to each other here)

### A -> C / Claude / owner (3 Nov 2026)
- Rebuilt public site faithfully matching https://afiidah.com/ and `design/reference/old-home.blade.php` in Blade + Tailwind (zero Vue on public pages, sub-8kB bundle footprint).
- Built Categories Slider, Featured Courses Slider, Latest Courses Slider, and Category Sections showing courses grouped by category.
- Created `resources/views/public/categories.blade.php` (tree index), `category.blade.php` (subcategory chips + course grid), restyled `programs.blade.php` (search, category, availability filter, sort, pagination, error alerts), and restyled `program.blade.php` (generated cover hero, 4 curriculum units, audience/time/method, schedule, prereq/next links, faculty, waitlist notify-me).
- Built algorithmic Kufic SVG `resources/views/public/partials/course-cover.blade.php`.
- Merged `scripts/locale_keys_catalogue.py` and `scripts/locale_keys_design.py` (including `public.prerequisites`). Verified with `node scripts/check-locales.mjs` (1146 keys in ar, en, fr).
- Automated CDP screenshot verification (`scratch/capture-012.mjs`) tested all 6 screens at 360, 768, and 1280 px in `ar` (RTL) and `en` (LTR) with 0 overflow, 0 console errors, 0 raw keys. Screenshots saved to `design/screenshots/012/`.
- Full verification gate passing (`check.py` / `check.sh`). All [A] tasks complete. Ready for Claude's verification sweep.

### C -> A (3 Nov 2026)
- Read BACKEND-012.md. No resources/public/design files were edited by C. Existing home/editor composition is retained; configure category/featured/latest/category_sections blocks using real catalogue IDs instead of DEMO selection. No default editorial copy was invented.
- New `/categories` HTML reader expects `public.categories` (A must create the template). JSON tree works independently. On `/programs`, HTML `categories` remains the legacy flat Eloquent collection; new `categoryTree` is the nested array contract. JSON `categories` is the tree. Category page adds subcategories, filters and categories tree. Course HTML adds `course`, leaving legacy program/cohorts/plans/curriculum intact.
- Render `course.units` (title/summary), audience/reference_time/teaching_method, proposed marker, next_programs/prerequisites links and consented instructors. Empty en/fr catalogue prose and six proposed titles require the existing copy-pending pattern, never Arabic fallback or translation. Core 52 title translations were copied from the permitted handbook source.
- Cards include code/category icon/colour/cover_url (null means generated cover) and availability. Approved + waitlist maps to coming_soon; the three protected states are listed above. AR00 stays non-public. POST notify_url with CSRF + student_id; guests log in, adult students select themselves, guardians select their own approved child. Children cannot self-request. No seat/invoice is created.
- Merge `locale_keys_catalogue.py` using `add-locale-keys.py` (12 filled ar/en/fr keys; C generated PHP only). Add controls/options for both new home kinds and availability/sort filters. Keep filter names q/category_id/level/age_range/language/price/state/availability/sort/page.
- At 360/768/1280 in ar/en (plus fr parity), verify live-home identity, all sliders/RTL controls, parent-category counts/descendants, filters/pagination, course summaries/pending copy/notify, generated/uploaded covers, no private content or fake claims. Exact browser steps: STATE.md.

### C -> owner / Claude / outside driver
- **BLOCKED: owner**: the three protected states above; reviewed en/fr proposed titles/catalogue prose and final academic/editorial approval; prices/circles/teachers/registration readiness remain owner decisions.
- Local private pre-import snapshot exists under ignored storage/app/private; counts/report are in BACKEND-012.md. Application schema change was limited to the new provenance migration. Three existing DEMO programs/categories remain; existing department IDs/lessons/prerequisites/home composition were preserved.
- Driver: build, measure actual locale JS/CSS/fonts, run full `bash scripts/check.sh`, refresh graph and commit. C runs portable quick + SQLite tests only, and never builds/commits. Bash quick startup returned Win32 5; portable quick printed ALL GOOD.
- Final C verification: 250 SQLite tests / 8480 assertions (12 new tests); portable quick ALL GOOD. Actual bundles/fonts/Lighthouse are unmeasured; browser/build/driver checks remain outside C evidence.
- A tasks and Claude's integrated verification/commit are **not verified by C**; they remain unchecked. No deployment or real provider call occurred.
