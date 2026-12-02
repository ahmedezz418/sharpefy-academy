# Working cheaply (token rules)

Where the tokens actually went in phases 1-3: huge command outputs pasted into the conversation (composer, artisan test,
vite), re-reading whole files to edit three lines, and re-deriving context that was already decided. These rules remove those.

## Every session
1. Open Claude Code **in `afiidah-platform/`** (the Graphify hooks and `CLAUDE.md` only load there).
2. Read `docs/STATE.md` (≈60 lines). Do not read `PROGRESS.md` or old specs unless STATE points there.
3. Work on **one spec** (`specs/NNN-*`). Finish, commit, `/clear`.

## Code questions: graph before files
```
graphify query "how does a payment become confirmed" --budget 1500   # a scoped subgraph with file:line
graphify explain "PaymentService"                                    # one concept and its neighbours
graphify path "BillingController" "Subscription"                     # how two things connect
graphify affected "ProgramState"                                     # what breaks if it changes
graphify update .                                                    # after code changes; AST only, costs no tokens
```
Then read **only the lines** it points to (use an offset and limit). The graph covers code. Decisions are in `docs/ARCHITECTURE.md`.

## Commands: summaries, not logs
- `bash scripts/check.sh` (full) or `bash scripts/check.sh quick`: one line per step, failures only.
- Never print an artisan or composer table, a migration list or a build chunk list: pipe to `tail -3` or `grep`.
- Seed or inspect data with a short query, not by dumping tables.

## Writing code
- Edit with small, exact changes; do not rewrite a file to change a few lines.
- Add UI strings through the locale tables, not by hand-editing three JSON files.
- Prefer a test that states the rule over re-reading code to prove it.

## Delegating
Large, well-specified work becomes a brief (see `BRIEF.md`): a spec's `spec.md` + `tasks.md` is already one. Codex does the
bulk; the next session verifies with `scripts/check.sh` and the browser. Codex limits reset on 4 Nov 12:47.

## Spec Kit commands (in the agent's chat)
`/speckit-specify` → `/speckit-plan` → `/speckit-tasks` → `/speckit-implement` → `/speckit-converge`.
Use `/speckit-clarify` before planning a vague spec and `/speckit-analyze` before implementing a big one.
