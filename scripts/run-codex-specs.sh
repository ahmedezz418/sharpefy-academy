#!/usr/bin/env bash
# Runs Codex on one spec at a time, then verifies and commits from OUTSIDE the Codex sandbox
# (which can neither build nor write .git). Usage: bash scripts/run-codex-specs.sh 005 006 007
set -u
cd "$(dirname "$0")/.."
LOG_DIR="${TMPDIR:-/tmp}/codex-specs"; mkdir -p "$LOG_DIR"
for n in "$@"; do
  dir=$(ls -d specs/${n}-* 2>/dev/null | head -1); [ -n "$dir" ] || { echo "no spec $n"; continue; }
  echo "=== spec $n ($dir) $(date +%H:%M) ==="
  { cat CODEX-RUN.md; printf '\n\n---\n# THIS RUN: spec %s only (%s). Specs before it are done and committed. Stop after this spec.\n' "$n" "$dir"; } > "$LOG_DIR/prompt-$n.md"
  codex exec --skip-git-repo-check -m gpt-6.1-sol -s workspace-write -c 'windows.sandbox="unelevated"' \
    -c sandbox_workspace_write.network_access=true -c model_reasoning_effort="high" \
    --add-dir "C:\Users\Work station\Downloads\work 2026" -o "$LOG_DIR/final-$n.md" - < "$LOG_DIR/prompt-$n.md" > "$LOG_DIR/run-$n.log" 2>&1
  echo "codex exit $? at $(date +%H:%M)"
  bash scripts/check.sh > "$LOG_DIR/check-$n.txt" 2>&1; rc=$?
  tail -7 "$LOG_DIR/check-$n.txt"
  tag=""; [ $rc -eq 0 ] || tag=" [check FAILED: needs review]"
  # COMMIT_PATHS limits what is committed (another agent may be editing other folders at the same time).
  if [ -n "${COMMIT_PATHS:-}" ]; then git add -A -- $COMMIT_PATHS >/dev/null 2>&1; else git add -A >/dev/null 2>&1; fi
  git -c user.name=afiidah -c user.email=dev@afiidah.local commit -qm "Spec $n (written by Codex, verified by script)$tag

Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>" && echo "committed spec $n$tag"
done
echo "ALL RUNS DONE $(date +%H:%M)"
