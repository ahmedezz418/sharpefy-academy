"""Gzip bytes of entry, transitive static imports and page; each asset counted once."""
import gzip
import json
import sys
from pathlib import Path

root = Path(__file__).resolve().parent.parent / 'public' / 'build'
manifest = json.loads((root / 'manifest.json').read_text(encoding='utf-8'))
# Inline theme bytes ship with every HTML shell. Conservatively gzip each source separately;
# this is not a network-compression measurement of the whole HTML document.
critical = {kind: len(gzip.compress((root.parents[1] / path).read_bytes(), mtime=0)) for kind, path in {
    'js': 'resources/js/theme/bootstrap.js', 'css': 'resources/css/theme-first-paint.css',
}.items()}
print('Shared inline theme allowance (included below): ' + ' / '.join(f'{kind}={size} B gzip' for kind, size in critical.items()))

def measure(page, dashboard=True, locale='ar'):
    assets = set()
    seen = set()
    def visit(key):
        if key in seen:
            return
        seen.add(key)
        item = manifest[key]
        assets.add(item['file'])
        assets.update(item.get('css', []))
        for dependency in item.get('imports', []):
            visit(dependency)
    if dashboard:
        visit('resources/js/app.js')
        # Dynamic language chunks are downloaded too; include only the selected language.
        for language_key in [f'resources/js/locales/{locale}.json', f'node_modules/vuetify/lib/locale/{locale}.js']:
            if language_key in manifest:
                visit(language_key)
    visit(page)
    sums = {kind: sum(len(gzip.compress((root / name).read_bytes(), mtime=0)) for name in assets if name.endswith('.' + kind)) for kind in ['js', 'css']}
    sums = {kind: size + critical[kind] for kind, size in sums.items()}
    return {**sums, 'total': sums['js'] + sums['css']}

for key in manifest:
    if key.startswith('resources/js/Pages/'):
        per_locale = {locale: measure(key, locale=locale) for locale in ['ar', 'en', 'fr']}
        largest = max(per_locale, key=lambda locale: per_locale[locale]['total'])
        sizes = per_locale[largest]
        print(f'[max active locale: {largest}] ' + key.replace('resources/js/Pages/', '') + ': ' + ' / '.join(f'{kind}={value / 1024:.1f} KiB' for kind, value in sizes.items()))

missing = [p.relative_to(root.parents[1]).as_posix() for p in (root.parents[1] / 'resources' / 'js' / 'Pages').rglob('*.vue') if p.relative_to(root.parents[1]).as_posix() not in manifest]
# ar/fr must be lazy packs after 007; Vuetify may retain its built-in English default statically.
missing += [key for key in [f'resources/js/locales/{locale}.json' for locale in ['ar', 'en', 'fr']] + [f'node_modules/vuetify/lib/locale/{locale}.js' for locale in ['ar', 'fr']] if key not in manifest]
public_key = 'resources/css/public.css'
if public_key not in manifest:
    missing.append(public_key)
else:
    sizes = measure(public_key, dashboard=False)
    # 013's native module imports the shared slider controller outside Vite.
    for filename in ['public-site.js', 'public-sliders.js']:
        sizes['js'] += len(gzip.compress((root.parent / filename).read_bytes(), mtime=0))
    sizes['total'] = sizes['js'] + sizes['css']
    print('Public Blade (CSS + public modules + inline theme, no Vue): ' + ' / '.join(f'{kind}={value / 1024:.1f} KiB' for kind, value in sizes.items()))
    hero_js = len(gzip.compress((root.parent / 'door-of-light.js').read_bytes(), mtime=0))
    hero_css = len(gzip.compress((root.parents[1] / 'resources/css/door-of-light.css').read_bytes(), mtime=0))
    print(f'Home only hero JS: {hero_js} B gzip; hero CSS source: {hero_css} B gzip (CSS already included in fresh public bundle)')
    print(f'Home Blade including hero JS: {(sizes["total"] + hero_js) / 1024:.1f} KiB gzip')
    print(f'Public form conditions extra JS gzip: {len(gzip.compress((root.parent / "form-fields.js").read_bytes(), mtime=0))} B')
    print('Public local fonts (gzip; additional to CSS/JS): ' + ', '.join(f'{p.name}={len(gzip.compress(p.read_bytes(), mtime=0)) / 1024:.1f} KiB' for p in sorted((root.parents[1] / 'resources' / 'fonts').glob('*.woff2'))))
    camel = root.parent / 'fonts' / 'TheYearofTheCamel-Regular.otf'
    print(f'Public Arabic Camel OTF (static gzip, additional to CSS/JS): {len(gzip.compress(camel.read_bytes(), mtime=0)) / 1024:.1f} KiB')

if missing:
    print('STALE BUILD: entries missing from manifest: ' + ', '.join(missing))
    sys.exit(1)
