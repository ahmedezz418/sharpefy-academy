"""010 source table; direct run writes PHP only. A merges Vue JSON with add-locale-keys.py."""
from pathlib import Path

KEYS = {
    'completeness.review_exists': ('سبق إرسال تقييم لهذه الدورة.', 'A review for this course already exists.', 'Un avis existe déjà pour ce cours.'),
    'completeness.owner_required': ('يلزم اعتماد المالك قبل النشر.', 'Owner approval is required before publication.', 'L’accord du propriétaire est requis avant publication.'),
    'completeness.plain_text': ('استخدم نصًا عاديًا دون HTML.', 'Use plain text without HTML.', 'Utilisez du texte simple sans HTML.'),
    'completeness.variables': ('استخدم المتغيرات المسموح بها فقط.', 'Use only the allowed variables.', 'Utilisez uniquement les variables autorisées.'),
    'completeness.base_role': ('لا يمكن تعديل الأدوار الأساسية هنا.', 'Base roles cannot be changed here.', 'Les rôles de base ne peuvent pas être modifiés ici.'),
    'completeness.role_exists': ('اسم الدور مستخدم بالفعل.', 'That role name already exists.', 'Ce nom de rôle existe déjà.'),
    'completeness.csv_header': ('رأس CSV المطلوب: name,email,role,locale', 'Required CSV header: name,email,role,locale', 'En-tête CSV requis : name,email,role,locale'),
    'completeness.csv_limit': ('الحد الأقصى ٢٠٠ مستخدم في الملف.', 'A file can contain at most 200 users.', 'Un fichier peut contenir au plus 200 utilisateurs.'),
    'completeness.csv_empty': ('الملف لا يحتوي على مستخدمين.', 'The file contains no users.', 'Le fichier ne contient aucun utilisateur.'),
    'completeness.csv_invalid': ('راجع تقرير المعاينة وصحح الصفوف قبل الاستيراد.', 'Review the dry-run report and correct the rows before importing.', 'Consultez le rapport de simulation et corrigez les lignes avant l’importation.'),
    'completeness.course_question': ('سؤال جديد في الدورة', 'New course question', 'Nouvelle question sur le cours'),
    'completeness.course_answer': ('وصل رد على سؤالك', 'Your question has an answer', 'Votre question a reçu une réponse'),
}

if __name__ == '__main__':
    root = Path(__file__).resolve().parent.parent
    def quote(value):
        return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"
    for i, locale in enumerate(('ar', 'en', 'fr')):
        entries = [f"    {quote(key.split('.', 1)[1])} => {quote(values[i])}," for key, values in KEYS.items()]
        (root / 'lang' / locale / 'completeness.php').write_text("<?php\n\nreturn [\n" + '\n'.join(entries) + "\n];\n", encoding='utf-8', newline='\n')
    print(f'Backend locales: {len(KEYS)} keys, ar/en/fr; no frontend files written')
