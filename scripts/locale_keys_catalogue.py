"""012 shared keys. Direct execution updates PHP only; A merges Vue JSON."""
from pathlib import Path
import re

KEYS = {
    'public.categories': ('التصنيفات', 'Categories', 'Catégories'),
    'public.latest_courses': ('أحدث البرامج', 'Latest programs', 'Derniers programmes'),
    'public.featured_courses': ('برامج مختارة', 'Featured programs', 'Programmes à la une'),
    'public.coming_soon': ('قريبًا', 'Coming soon', 'Prochainement'),
    'public.notify_me': ('أبلغني عند فتح التسجيل', 'Notify me when registration opens', 'Me prévenir à l’ouverture des inscriptions'),
    'public.audience': ('الدخول والجمهور', 'Entry and audience', 'Admission et public'),
    'public.reference_time': ('الوقت المرجعي', 'Reference time', 'Durée de référence'),
    'public.teaching_method': ('طريقة التدريس', 'Teaching method', 'Méthode pédagogique'),
    'public.sort_newest': ('الأحدث', 'Newest', 'Les plus récents'),
    'public.sort_title': ('العنوان', 'Title', 'Titre'),
    'public.proposed': ('استكمال مقترح', 'Proposed extension', 'Complément proposé'),
    'public.next_programs': ('الانتقال التالي', 'Next programs', 'Programmes suivants'),
}

if __name__ == '__main__':
    root = Path(__file__).resolve().parent.parent
    quote = lambda s: "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"
    for i, locale in enumerate(('ar', 'en', 'fr')):
        path = root / 'lang' / locale / 'public.php'
        source = path.read_text(encoding='utf-8')
        for key, values in KEYS.items():
            name = quote(key.split('.', 1)[1]); entry = f'    {name} => {quote(values[i])},'
            pattern = r'^\s*' + re.escape(name) + r'\s*=>.*,$'
            source = re.sub(pattern, lambda _: entry, source, flags=re.M) if re.search(pattern, source, flags=re.M) else source.rstrip().removesuffix('];').rstrip() + '\n' + entry + '\n];\n'
        path.write_text(source, encoding='utf-8', newline='\n')
    print(f'Backend locales: {len(KEYS)} filled ar/en/fr keys; no frontend files written')
