# Gap analysis: Afiidah platform vs a full LMS (Rocket LMS as the yardstick)

Written 3 Nov 2026 after the owner tried the platform and found many gaps. Sources: the platform's models/routes/specs (graph), `docs/REDESIGN-BACKEND.md`, the live Rocket demo
(`lms.rocket-soft.org`, instructor-finder page read on 3 Nov), the old project's Rocket code, and the masterplan. **Priority**: P0 = needed to launch and requested by the owner;
P1 = expected of a complete LMS, build next; P2 = later or on request; SKIP = deliberately not built (masterplan §13.9: no gamification/forum/store bloat).
The owner's own list of problems is merged into section 9 when sent; a real walkthrough audit by role is task 009-A.

## 1. Course studio (the owner: "complete like Rocket, with units and lessons, but easier")
| Capability | Rocket | Us today | Gap | Pri |
|---|---|---|---|---|
| Tabbed course editor (one place for everything) | Many separate forms | Wizard exists (008); legacy editor for old programs | One **Course Studio** with tabs: Basics, Curriculum, Live circles, Pricing and access, Extras, SEO, Publish | P0 |
| Units (chapters) and lessons | Chapters with text/file/session/quiz items | Units + lessons (text, file, audio, video) | Add item types **live session, assignment, quiz link**; multiple attachments per lesson; lesson duration; free-preview flag | P0 |
| Intro video, cover, gallery | yes | cover only | intro video (embed), optional gallery | P0 |
| What you will learn / requirements / who it is for | yes | no | structured lists (translatable) | P0 |
| FAQs per course | yes | no | translatable Q&A list | P0 |
| Prerequisites | yes | stored (codes), **not enforced** | enforce at enrolment, show on page | P0 |
| Access period / capacity | days of access, capacity | circle capacity only | access window per enrolment (optional), capacity shown | P1 |
| Co-teachers | yes | one teacher per circle | several teachers per course/circle | P1 |
| Related courses / tags | yes | no | tags + manual related list | P1 |
| Certificate rules | auto on completion | staff-attested manual | optional rule: completion % + assignments accepted -> eligible; staff still attests | P1 |
| SEO fields per course | yes | no | slug, meta title/description, share image | P0 |
| Duplicate / draft / publish | yes | yes (008) | keep | done |
| Course reviews and ratings | yes | no | reviews by enrolled students, moderated | P1 |
| Q&A / comments | yes | messages only | per-course questions to teacher | P1 |
| Quizzes | yes | assessments are oral (handbook) | simple quiz item (MCQ, true/false) with pass mark; off by default | P1 (ask owner) |
| Bundles / learning paths | bundles | prerequisites chain exists | "path" page that chains programs | P1 |
| Installments, points, affiliate, store, forums, blog, jobs, events | yes | no | not wanted by the masterplan | SKIP |

## 2. Categories and sections (the owner: "categories and sections; a course belongs to a section; they show on the home page")
| Capability | Rocket | Us today | Gap | Pri |
|---|---|---|---|---|
| Category tree (category -> subcategory) | yes, admin CRUD | 8 fixed departments, no CRUD, no sub-levels | **Categories** with parent, name ar/en/fr, slug, icon, image, colour, order, active, "show on home" | P0 |
| Assign a course to a category | primary + filters | department only (set by import) | primary category (+ optional extra), editable in the studio | P0 |
| Category pages | `/categories/{slug}` | none | public page per category with its courses and sub-categories | P0 |
| Home sections by category | home builder | home lists open programs only | home shows category sections (carousel of courses) in the admin-set order | P0 |
| Filters and search | yes | none public | filter by category, level, age, language, price, availability; search by title | P0 |
| Featured / ordering | yes | no | featured flag + manual order | P1 |
| Home page editor (hero, sections, banners, testimonials) | admin "Home sections" | text in locale files | **Home sections** editor: choose and order blocks | P1 |

## 3. Instructors and the instructor finder (the owner: "like Rocket's instructor-finder, teacher sets a city, a map of all teachers, linked from the header")
Rocket's page: a map (Leaflet + OpenStreetMap) with pins per instructor, a card list (photo, name, headline, rating, short bio, categories, member-since, courses, hours, "book a meeting" with hourly price),
filters (available for meetings, free, discount), sort (all, top rated, top sellers), and a link in the header.
| Capability | Rocket | Us today | Gap | Pri |
|---|---|---|---|---|
| Teacher public profile | photo, headline, bio, specialties, ratings | none (teachers page is a placeholder) | profile: photo, headline, bio ar/en/fr, specialties (categories), languages, qualifications text, experience years | P0 |
| Location | country/city + map pin | none | teacher sets **country + city** (picker) and the platform stores approximate coordinates; **city-level only, never an exact address** | P0 |
| Public-profile consent | n/a | none ("no consent model") | explicit switch + admin approval before a teacher appears publicly | P0 |
| Instructor finder page | `/instructor-finder` | none | `/ar|en|fr/instructors`: map + list + filters (category, language, city) + sort; mobile-first; link in the header | P0 |
| Instructor detail page | yes | none | `/instructors/{slug}`: bio, courses, circles, city | P0 |
| "Set my city" prompt | in profile | none | prompt in the teacher's header menu and dashboard until filled | P0 |
| Ratings | yes | none | from course reviews (P1) | P1 |
| Book a 1-to-1 meeting with hourly price | yes | none | separate feature; ask the owner whether the academy wants paid private sessions | P2 (ask) |

## 4. Student experience
| Gap | Pri |
|---|---|
| Course page before enrolling: curriculum outline (locked lessons, free-preview), instructor, reviews, FAQs, price/plan, seats, schedule | P0 |
| Wishlist / saved courses; "continue learning" card; progress bar per course | P1 |
| Certificate list with download page (exists) + completion celebration | P1 |
| Notifications centre for course updates, session changes (in-app exists; per-course updates missing) | P1 |
| Search across programs and lessons | P1 |

## 5. Admin and operations
| Gap | Pri |
|---|---|
| Categories manager, home sections editor, teacher profile moderation, instructor map overview | P0 |
| Settings area: site identity (name, logo, favicon), contact details, social links, footer, default SEO, currency display, languages on/off | P1 |
| Roles and permissions beyond the fixed five (e.g. finance-only, content-only, support) with a permission matrix UI | P1 |
| Reports: enrolments, revenue, attendance, completion, teacher load; CSV export | P1 |
| Email/notification template editor with preview (ar/en/fr) | P1 |
| Content pages editor (about, policies, FAQ) without a developer | P1 |
| Bulk actions and CSV import/export for users and courses (course import exists) | P1 |
| Audit log viewer (data exists, screen missing) | P1 |
| Announcements/banners | P2 |

## 6. Platform and quality gaps already known
Wiring the redesigned UI to the real backend (adapters still mock) · en/fr names for levels and ages · real gateway test runs · VAT · email delivery · real devices · Lighthouse ·
MySQL 8 concurrency · staging deployment · UAT. See `docs/STATE.md` and `specs/007-*`.

## 7. Build order
1. **009 (now):** categories, course <-> category, tags, Course Studio parity (P0 rows), instructor profiles + city + consent, instructor finder with map, header link, home category sections, public course page, filters.
2. **009-A (in parallel):** a real walkthrough audit by role with screenshots -> `docs/GAP-AUDIT.md` (adds everything the owner hit that is not above).
3. **010:** P1 items in this order: reviews and ratings, wishlist/continue-learning, settings area, home sections editor, reports, roles and permissions, template editor, pages editor, quizzes (if wanted).
4. Then 007's launch gate (real providers, devices, staging, UAT).

## 8. Questions for the owner (answer when convenient, they do not block 009)
Paid 1-to-1 meetings with an hourly price like Rocket? · Quizzes wanted or oral assessment only? · Teachers shown publicly by default or only after their consent and your approval (recommended)? ·
Should a course be allowed in two categories? · Which languages must every course have before it can be published (the studio currently requires ar, en and fr)?

## 9. Owner's own findings (to be added)
(Paste what you saw missing or broken; each becomes a line here with a priority.)
