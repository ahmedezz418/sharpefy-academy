"""Portable equivalent of check.sh for Windows sandboxes that cannot initialize MSYS."""
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys

sys.stdout.reconfigure(encoding='utf-8', errors='replace')

ROOT = Path(__file__).resolve().parent.parent
os.chdir(ROOT)
PHP = os.environ.get('PHP', r'C:\xampp\php\php.exe' if os.name == 'nt' else 'php')
failed = False

def run(label, cmd, summary=None):
    global failed
    result = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True, encoding='utf-8', errors='replace')
    output = re.sub(r'\x1b\[[0-9;]*m', '', result.stdout)
    lines = [line.strip() for line in output.splitlines() if line.strip()]
    selected = [line for line in lines if summary and re.search(summary, line)]
    print(f'{label:9}' + (' | '.join(selected) if selected else (lines[-1] if lines else f'exit {result.returncode}')), flush=True)
    if result.returncode:
        failed = True
        print('\n'.join(lines[-25:]), flush=True)
    return result

run('locales', ['node', 'scripts/check-locales.mjs'])
paths = subprocess.check_output(['git', 'ls-files', '-m', '-o', '--exclude-standard', '--', '*.php'], text=True).splitlines()
# Parse source without CLI extensions/JIT, which intermittently crash standalone lint locally.
# Runtime tests below deliberately use the normal PHP configuration.
bad = [p for p in paths if Path(p).exists() and subprocess.run([PHP, '-n', '-l', p], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL).returncode]
print('php-lint ' + (', '.join(bad) if bad else 'ok'), flush=True)
failed |= bool(bad)
if 'quick' not in sys.argv:
    run('styles', ['node', '--test', 'scripts/vuetify-css.test.mjs', 'scripts/public-sliders.test.mjs', 'scripts/theme-bootstrap.test.mjs', 'scripts/door-of-light.test.mjs'], r'pass|fail')
    run('tests', [PHP, 'artisan', 'test', '--compact'], r'Tests:')
    run('build', [shutil.which('npm.cmd' if os.name == 'nt' else 'npm'), 'run', 'build'], r'built in')
    run('graph', [sys.executable, '-m', 'graphify', 'update', '.'], r'Rebuilt')
print('CHECK FAILED' if failed else 'ALL GOOD', flush=True)
sys.exit(1 if failed else 0)
