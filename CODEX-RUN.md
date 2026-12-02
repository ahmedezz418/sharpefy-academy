# Codex run: finish the platform, specs 004 to 007, in order

## OVERRIDES (learned from the 004 run; they win over anything below)
- **If tasks carry an owner tag** (`[C]` = you, `[A]` = Antigravity), do only the `[C]` tasks and **never edit** `resources/js`, `resources/css`, `resources/views`, `public`, `design`. Antigravity edits those at the same time. Put notes for it under "Requests" in the spec's `tasks.md`.
- **EXCEPTION, specs 013, 014 and 015**: the owner-tag rule above does NOT apply. There is no Antigravity this time. You MUST edit `resources/**`, `public/`, `design/` yourself (header, fonts, home template, cards, sliders, CSS/JS, wiring the 72 keys from `scripts/locale_keys_public_polish.py`, `@includeIf('public.partials.creative-section')`). Do not leave these as "REQUEST". Do not touch `resources/views/public/partials/creative-section.blade.php` (Claude owns it). If the sandbox truly blocks writing there, say so plainly in the final report.
- **You cannot commit and you cannot build** in this sandbox (`.git/index.lock` denied, esbuild `spawn EPERM`). **Do not stop or wait because of that.**
  A driver script outside the sandbox runs `bash scripts/check.sh` and commits after your run. Never write "blocked: environment" as a reason to stop.
- **One spec per run.** The prompt appended at the end names the spec for this run. Do that spec only, then stop with a final report.
- Use `python scripts/check.py` / `php artisan test` / `bash scripts/check.sh quick` for what you can run. Write tests as you go.
- Whatever needs a build or a browser goes under "Needs a browser check" in `docs/STATE.md` (exact steps at 360/768/1280, ar and en). Claude verifies it.
- Leave files uncommitted and consistent: tests green, docs updated, tasks ticked. Update the spec's `tasks.md`, `docs/STATE.md`, `docs/ROADMAP.md`,
  `docs/ARCHITECTURE.md`, `PROGRESS.md` exactly as in the loop below. Put `## Decisions` and `## Not verified` in the spec's `spec.md`.

You work only inside `afiidah-platform/` (this folder). Claude built specs 001-003 and the tooling; you take over the rest.
Document exactly the way Claude did. The documentation is part of the job, not an extra.

## Read first, in this order (and nothing else until you need it)
1. `CLAUDE.md` (rules, Always/Never)
2. `docs/STATE.md` (the project's memory; about 40 lines)
3. `.specify/memory/constitution.md` (the principles you are judged against)
4. The spec you are on: `specs/NNN-*/spec.md` and `tasks.md`
5. `docs/ARCHITECTURE.md` when you need the "why"; `../../AFIIDAH_Masterplan_AR.md` for product wording (path from here: `..\..\AFIIDAH_Masterplan_AR.md`)

## Work order
**004 → 005 → 006 → 007.** Finish a spec completely (tasks ticked, tests, docs, commit) before starting the next.
Inside 004 follow the task order in its `tasks.md` (content library first).

## How to work on each spec (the loop)
1. Read its `spec.md` and `tasks.md`. If a story is ambiguous, choose the simplest reading that satisfies the constitution and write the choice in that spec's `spec.md` under a "Decisions" heading. Do not stop to ask.
2. Explore with the graph before reading files: `python -m graphify query "<question>" --budget 1500`, `python -m graphify explain "<Name>"`. Read files by line range.
3. Implement with the rules tested the moment you write them (feature tests in `tests/Feature`). Follow existing patterns: services own state changes, policies on every model, FormRequests/validation on every input, registries for vendors (config + interface), UI strings through `scripts/add-locale-keys.py` / `scripts/locale_keys_*.py` (ar, en, fr all filled), Arabic multi-line headings line-height 1.45-1.5, 44 px tap targets, 16 px inputs, no horizontal scroll at 360 px.
4. Run `bash scripts/check.sh` (add `quick` for lint + locales). It must print `ALL GOOD`. Never paste long logs into your notes.
5. Update documentation **in the same commit**:
   - tick the tasks in `specs/NNN-*/tasks.md`; move anything not done or not verified to a clearly labelled line, with the reason;
   - rewrite `docs/STATE.md` (keep under ~80 lines): the table row for the spec, "Known gaps", "Owner decisions still open";
   - update `docs/ROADMAP.md` status column, `docs/ARCHITECTURE.md` for new decisions/tables, `docs/PERFORMANCE.md` if you changed or measured bundles (re-measure gzip sizes from `public/build/manifest.json` after front-end work);
   - append one dated line to the history in `PROGRESS.md`;
   - if a principle was wrong or incomplete, amend the constitution with a dated log line (rare).
6. Commit with a clear message: `git add -A && git commit -m "Spec NNN: ..."`. One commit per spec at least; more if useful.
7. Add a short `## Decisions` and `## Not verified` section to the spec's `spec.md` before closing it. Say plainly what you could not run.

## Environment
- PHP: `C:\xampp\php\php.exe` (8.2). MySQL: XAMPP, database `afiidah_platform` (user `root`, no password); tests use SQLite in memory.
- Dev server on **port 8091** (`php artisan serve --host=127.0.0.1 --port=8091`). **Never use port 8000 or 8090** (8090 may be Claude's preview). Never kill all `php.exe` processes; stop only your own server.
- Build: `npm run build`. Composer: `php ..\affidah\composer.phar`.
- The sandbox may block a browser. Do not fight it: skip browser checks, and for every UI task write in `docs/STATE.md` under "Needs a browser check" exactly what to verify at 360/768/1280 in ar and en. Claude will verify those afterwards.
- `python -m graphify update .` after code changes (also run by check.sh).

## Hard rules
- **Local only. No deploy, no SSH, no FTP, no calls to any real external service with a real key.** Stripe, Mollie, Zoom, WhatsApp, Telegram, DeepL and SMTP are built behind interfaces, tested with fakes, and **off by config**. Real keys do not exist; never invent any.
- Owner-dependent items (prices, VAT rule, which gateways to enable, bank details, Zoom account, real page copy, legal wording, domain, UAT) cannot be finished by you. Build everything that does not need the decision, mark the rest `BLOCKED: owner` in the spec's `tasks.md` and in `docs/STATE.md` "Owner decisions still open". Do not invent prices, VAT rates, legal text or client copy; use clearly marked placeholders.
- Never paraphrase the client's Arabic. Masterplan wording is used verbatim where it provides it.
- Never mass-assign `state` or `status`; never mark a payment confirmed from a browser return; never send teacher-only material to a student (extend the existing leakage test for each new student-facing screen).
- Do not touch `../affidah/` (the old project) except reading `handbook/programs.json` if needed. Do not run `key:generate`.
- `.env` is local. Do not commit it. Keep `.env.example` complete for every new key.
- Do not weaken or delete existing tests to make things pass. If a test is wrong, fix it and say why in `docs/STATE.md`.

## If you run out of budget
Stop at a clean point: tests green, tasks ticked for what is done, `docs/STATE.md` truthful, committed. Put the exact next step at the top of `docs/STATE.md` under "Resume here". Never leave uncommitted half-edits.

## Final report (your last message)
Per spec: what is done, what is not, what needs the owner, what needs a browser check, test count, bundle sizes. Short and factual.
