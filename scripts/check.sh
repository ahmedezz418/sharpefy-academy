#!/usr/bin/env bash
# One health check that prints one line per step. Use it instead of running the pieces and pasting their output.
#   bash scripts/check.sh          everything (locales, php lint, tests, build, graph)
#   bash scripts/check.sh quick    locales + php lint only (seconds)
set -u
cd "$(dirname "$0")/.."
PHP=${PHP:-/c/xampp/php/php.exe}; [ -x "$PHP" ] || PHP=php
fail=0
strip() { sed 's/\x1b\[[0-9;]*m//g'; }

printf '%-9s' locales; node scripts/check-locales.mjs 2>&1 | tail -1; [ "${PIPESTATUS[0]}" -eq 0 ] || fail=1

printf '%-9s' php-lint
# Standalone syntax lint does not need CLI extensions/JIT (the local configured CLI intermittently crashes).
# Runtime tests below retain the normal PHP configuration.
bad=$(git ls-files -m -o --exclude-standard -- '*.php' | while read -r f; do "$PHP" -n -l "$f" >/dev/null 2>&1 || echo "$f"; done)
if [ -z "$bad" ]; then echo ok; else echo "SYNTAX ERROR in: $bad"; fail=1; fi

if [ "${1:-}" != "quick" ]; then
  printf '%-9s' styles
  out=$(node --test scripts/vuetify-css.test.mjs scripts/public-sliders.test.mjs scripts/theme-bootstrap.test.mjs scripts/door-of-light.test.mjs scripts/workspace-adapter.test.mjs 2>&1); style_status=$?
  echo "$out" | grep -E 'pass|fail' | tr '\n' ' '; echo
  [ "$style_status" -eq 0 ] || fail=1

  printf '%-9s' tests
  out=$("$PHP" artisan test 2>&1); test_status=$?
   out=$(echo "$out" | strip)
  echo "$out" | grep -E "Tests:" || echo "no summary line"
  if [ "$test_status" -ne 0 ] || ! echo "$out" | grep -q "Tests:" || echo "$out" | grep -qE "Tests:.*failed|Parse error|Fatal error"; then
    echo "$out" | grep -E "⨯|FAILED|Error:|Failed asserting" | cut -c1-200 | head -12; fail=1
  fi

  printf '%-9s' build
  out=$(npm run build 2>&1 | strip)
  echo "$out" | grep -E "built in" || { echo FAILED; echo "$out" | tail -12; fail=1; }

  printf '%-9s' graph
  python -m graphify update . 2>&1 | grep -E "Rebuilt" | cut -c1-120 || echo skipped
fi

[ "$fail" -eq 0 ] && echo "ALL GOOD" || echo "CHECK FAILED"
exit "$fail"
