"""011 shared source table. Direct execution merges PHP only; A merges Vue via add-locale-keys.py."""
from pathlib import Path
import re

KEYS = {
    'redesign.group_insights': ('الإحصاءات', 'Insights', 'Statistiques'),
    'redesign.nav_categories': ('التصنيفات', 'Categories', 'Catégories'),
    'redesign.nav_home_sections': ('أقسام الصفحة الرئيسية', 'Home sections', 'Sections de l’accueil'),
    'redesign.nav_reports': ('التقارير', 'Reports', 'Rapports'),
    'redesign.nav_settings': ('إعدادات الموقع', 'Site settings', 'Paramètres du site'),
    'redesign.nav_roles': ('الأدوار والصلاحيات', 'Roles and permissions', 'Rôles et permissions'),
    'redesign.nav_notification_templates': ('قوالب الإشعارات', 'Notification templates', 'Modèles de notification'),
    'redesign.nav_pages': ('تحرير الصفحات', 'Pages editor', 'Éditeur de pages'),
    'redesign.nav_audit': ('سجل التدقيق', 'Audit log', 'Journal d’audit'),
    'redesign.nav_reviews': ('مراجعة التقييمات', 'Reviews moderation', 'Modération des avis'),
    'redesign.nav_instructor_profiles': ('مراجعة ملفات المعلمين', 'Instructor profiles moderation', 'Modération des profils enseignants'),
    'redesign.nav_users_import': ('استيراد وتصدير المستخدمين', 'Users import and export', 'Import et export des utilisateurs'),
    'public.teachers_lead': ('بانتظار النص المعتمد من المالك.', 'Owner-approved copy is required before publication.', 'Un texte approuvé par le propriétaire est requis avant publication.'),
    'public.programs_lead': ('بانتظار النص المعتمد من المالك.', 'Owner-approved copy is required before publication.', 'Un texte approuvé par le propriétaire est requis avant publication.'),
}

if __name__ == '__main__':
    root = Path(__file__).resolve().parent.parent
    def quote(value):
        return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"
    for i, locale in enumerate(('ar', 'en', 'fr')):
        for group in sorted({key.split('.')[0] for key in KEYS}):
            path = root / 'lang' / locale / (group + '.php')
            source = path.read_text(encoding='utf-8')
            for key, values in KEYS.items():
                if not key.startswith(group + '.'):
                    continue
                name = quote(key.split('.', 1)[1])
                entry = f'    {name} => {quote(values[i])},'
                pattern = r'^\s*' + re.escape(name) + r'\s*=>.*,$'
                if re.search(pattern, source, flags=re.M):
                    source = re.sub(pattern, lambda _: entry, source, flags=re.M)
                else:
                    source = source.rstrip().removesuffix('];').rstrip() + '\n' + entry + '\n];\n'
            path.write_text(source, encoding='utf-8', newline='\n')
    print(f'Backend locales: {len(KEYS)} keys, ar/en/fr; no frontend files written')
