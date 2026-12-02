# Afiidah platform: instructions for the agent

A live-circle LMS (Laravel 12, Inertia + Vue + Vuetify, MySQL, Hostinger). **Start every session by reading `docs/STATE.md`** (about 60 lines).
Rules: `.specify/memory/constitution.md`. Product authority: `../../AFIIDAH_Masterplan_AR.md`. Roadmap: `docs/ROADMAP.md`. Why: `docs/ARCHITECTURE.md`.

## Always
- Work on **one spec per session** (`specs/NNN-*`: spec.md, tasks.md). Tick the tasks and update `docs/STATE.md` when done, including what is still not verified.
- Run `bash scripts/check.sh` (or `quick`) instead of pasting test, build or artisan output. Read files by range, not whole.
- New UI strings go in the locale tables (`scripts/add-locale-keys.py`, `scripts/locale_keys_*.py`) so ar, en and fr stay identical; the build fails on drift.
- Dev: `C:\xampp\php\php.exe artisan serve --port=8090`, database `afiidah_platform` (root, no password), `DemoSeeder` is local only.

## Never
Use port 8000 · seed prices · paraphrase the client's Arabic · mass-assign `state` or `status` · put teacher material in a student response ·
mark a payment confirmed from a browser return · call a real external service with a real key · deploy without the owner's go-ahead.

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

Rules:
- For codebase questions, first run `graphify query "<question>"` when graphify-out/graph.json exists. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.
