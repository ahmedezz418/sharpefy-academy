# Afiidah Platform Constitution

The rules this project is built under. Every spec, plan and change is checked against them.
If a rule is wrong, amend it here first (see Governance); never work around it silently.

## Core Principles

### I. The masterplan is the product authority
`../../AFIIDAH_Masterplan_AR.md` decides product, wording, program states, payment states and policy.
Where a spec or a developer disagrees with it, the masterplan wins until the owner changes it.
The client's Arabic text (especially religious and educational copy) is **never** paraphrased,
shortened, "improved" or machine-published. Missing copy is a marked placeholder, not an invention.
Prices, VAT treatment and the first open programs are the client's decisions: nothing is seeded for them.

### II. Money and access are guarded at the door (NON-NEGOTIABLE)
- A payment is **confirmed only** by a verified gateway message or by an admin confirming a bank transfer.
  A browser returning from a gateway proves nothing.
- Every webhook is signature-checked or re-verified at the source, recorded once, and idempotent.
  A late or repeated message can never move a payment backwards.
- Money is integer cents in EUR. An amount that does not match what was asked is never accepted.
- Every model has a policy; every input goes through validation; every state change goes through one method
  that knows the legal moves (program state, payment status, enrolment).
- Teacher-only material (answer keys, rubrics, plans) is stored apart from student content and is never
  selected into a student response. A test proves it.
- Children are reachable only through their guardian and assigned teachers; a child never pays and never
  appears in a public list; collect the minimum, keep consent and policy versions.

### III. Tests are the proof, and honesty is the report
No phase is "done" without automated tests for its rules (auth gating, policies, state machines, money,
isolation of teacher material). Browser checks are written down as what was measured, not assumed.
Every status document ends with what is **not** verified. Saying "works" about something never run is a defect.

### IV. Built for Hostinger, fast by default
PHP 8.2 and MySQL on shared hosting: no Node at runtime, no Redis, no Supervisor. The front end is built
locally and uploaded; queues use the database driver driven by one cron line. Anything slow goes to the queue.
Public pages are server-rendered Blade with no Vue. Dashboards ship one lazy chunk per page and per role.
Performance budgets live in `docs/PERFORMANCE.md` and are measured, not guessed.

### V. Three languages, right-to-left first, phone first
Arabic (default, RTL), English, French. Every UI string exists in all three in one table that fails the build
when they drift. Machine translation is a drafting aid that needs human approval before anything is public.
At 360 px: no horizontal scroll, tap targets 44 px or more, inputs 16 px or more, tables scroll inside
themselves, the collapsed side nav is clean in RTL and LTR. Arabic headings that wrap use line-height 1.45-1.5.
Status is never conveyed by colour alone.

### VI. Extend by registry, not by edit
New payment gateways, meeting providers, notification channels and translation drafters are classes behind an
interface plus one config line. Business code never names a vendor. Vendors without credentials ship built,
tested against a fake, and switched off.

### VII. Tokens are a budget
The knowledge graph (`graphify-out/`) is consulted before files are read. `docs/STATE.md` is the memory:
a session starts there, not in history. Outputs are summarised (`scripts/check.sh`), files are read by range,
one spec is one session, and bulk work is written as a brief for Codex. See `docs/TOKEN-SAVING.md`.

## Additional Constraints

- **Stack**: Laravel 12, MySQL 8, Fortify, spatie permission/translatable/activitylog, Inertia + Vue 3 + Vuetify
  for dashboards, Blade + Tailwind for the public site. Swapping any of these needs a written reason in a spec.
- **Design**: the identity is the live home page's: deep petrol inlaid with gold, bold modern Arabic type, gradients and tasteful motion, dark-first with a light mode (see `docs/DESIGN-BRIEF.md`).
  Colour and type are defined once in `resources/js/theme/tokens.js` (mirrored for Blade). No raw colours in components. Motion is CSS first and respects reduced motion.
- **Secrets** live only in `.env`; `.env.example` lists every key. No real external call with a real key during
  development. The old production server was compromised: nothing is copied from it.
- **No deployment** happens without the owner's explicit go-ahead; deploys follow `docs/DEPLOY.md` (written in spec 007).
- Never use port 8000; the dev server runs on 8090.

## Development Workflow

1. **Specify** in `specs/NNN-name/spec.md`: user stories, acceptance, what is out of scope.
2. **Plan** in `plan.md`: decisions, data, files. **Tasks** in `tasks.md`: small, checkable.
3. **Implement** against the tasks; write the test with the rule, not after the bug.
4. **Check** with `bash scripts/check.sh` (locale parity, tests, build, graph refresh, one summary).
5. **Record**: tick the tasks, update `docs/STATE.md`, list what is still unverified, commit.
A phase is complete when its spec's acceptance criteria pass and `docs/STATE.md` says so truthfully.

## Governance

This constitution outranks every other document in the repository except the masterplan on product matters.
Amend it by editing this file with a dated line in the log below and the reason; a principle is removed only
by replacing it with a better one. Complexity beyond what a spec needs must be justified in that spec's plan.

**Version**: 1.1.0 | **Ratified**: 2026-11-02 | **Last Amended**: 2026-11-02

Amendment log: 2026-11-02, v1.0.0, first ratification from phases 1-3 (auth, academic core, payments).
2026-11-02, v1.1.0, design principle changed from light Google-style dashboards to the home-page identity (dark petrol + gold), at the owner's request.
