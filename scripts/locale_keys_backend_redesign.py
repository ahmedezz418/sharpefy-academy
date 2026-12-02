"""008 backend/UI source table. Run directly to write ONLY lang/*/redesign.php.

Antigravity runs add-locale-keys.py to merge these into its owned Vue JSON files.
"""
from pathlib import Path

KEYS = {
    'redesign.group_overview': ('نظرة عامة', 'Overview', 'Vue d’ensemble'),
    'redesign.group_learning': ('التعلّم', 'Learning', 'Apprentissage'),
    'redesign.group_people': ('الأشخاص', 'People', 'Personnes'),
    'redesign.group_money': ('الماليات', 'Money', 'Finances'),
    'redesign.group_communication': ('التواصل', 'Communication', 'Communication'),
    'redesign.group_system': ('النظام', 'System', 'Système'),
    'redesign.nav_admin_dashboard': ('لوحة الإدارة', 'Admin dashboard', 'Tableau de bord administratif'),
    'redesign.nav_teacher_dashboard': ('لوحة المعلم', 'Teacher dashboard', 'Tableau de bord enseignant'),
    'redesign.nav_student_dashboard': ('لوحة الطالب', 'Student dashboard', 'Tableau de bord élève'),
    'redesign.nav_guardian_dashboard': ('لوحة ولي الأمر', 'Guardian dashboard', 'Tableau de bord du responsable'),
    'redesign.nav_programs': ('البرامج', 'Programs', 'Programmes'),
    'redesign.nav_catalog': ('تصفح البرامج', 'Browse programs', 'Parcourir les programmes'),
    'redesign.nav_my_learning': ('تعلّمي', 'My learning', 'Mon apprentissage'),
    'redesign.nav_content': ('الدورات والمحتوى', 'Courses and content', 'Cours et contenu'),
    'redesign.nav_sessions': ('الحلقات والحصص', 'Circles and sessions', 'Cercles et séances'),
    'redesign.nav_assignments': ('الواجبات والمراجعات', 'Assignments and reviews', 'Devoirs et corrections'),
    'redesign.nav_certificates': ('الشهادات', 'Certificates', 'Certificats'),
    'redesign.nav_people': ('الطلاب والأسر والمعلمون والاعتمادات', 'Students, families, teachers and approvals', 'Élèves, familles, enseignants et validations'),
    'redesign.nav_children': ('الأبناء', 'Children', 'Enfants'),
    'redesign.nav_requests': ('طلباتي', 'My requests', 'Mes demandes'),
    'redesign.nav_payments': ('المدفوعات والفواتير', 'Payments and invoices', 'Paiements et factures'),
    'redesign.nav_coupons': ('رموز الخصم والمقاعد المدعومة', 'Discount codes and supported seats', 'Codes de réduction et places aidées'),
    'redesign.nav_billing': ('الفواتير', 'Billing', 'Facturation'),
    'redesign.nav_forms': ('النماذج والطلبات الواردة', 'Forms and inbox', 'Formulaires et demandes reçues'),
    'redesign.nav_messages': ('الرسائل والإشعارات', 'Messages and notifications', 'Messages et notifications'),
    'redesign.nav_translations': ('مسودات الترجمة', 'Translation drafts', 'Brouillons de traduction'),
    'redesign.nav_security': ('الأمان والتحقق بخطوتين', 'Security and two-factor authentication', 'Sécurité et double authentification'),
    'redesign.nav_privacy': ('خصوصية الحساب', 'Account privacy', 'Confidentialité du compte'),
    'redesign.nav_privacy_requests': ('طلبات الخصوصية', 'Privacy requests', 'Demandes de confidentialité'),
    'redesign.nav_assistant': ('المساعد الشخصي', 'Personal assistant', 'Assistant personnel'),
    'redesign.encouragement': ('تابع من حيث توقفت، بالوتيرة المناسبة لك.', 'Continue where you left off, at your own pace.', 'Reprenez où vous en étiez, à votre rythme.'),
    'redesign.invalid': ('تحقق من البيانات المدخلة.', 'Check the entered data.', 'Vérifiez les données saisies.'),
    'redesign.required': ('أكمل هذا الجزء قبل النشر.', 'Complete this part before publishing.', 'Complétez cette partie avant publication.'),
    'redesign.not_ready': ('الدورة غير جاهزة للنشر. راجع قائمة النواقص.', 'The course is not ready to publish. Review the checklist.', 'Le cours n’est pas prêt à être publié. Consultez la liste.'),
    'redesign.owner_price': ('يلزم سعر وخطة معتمدان من المالك.', 'An owner-approved price and plan are required.', 'Un tarif et une formule approuvés par le propriétaire sont nécessaires.'),
    'redesign.stale': ('توجد نسخة أحدث. أعد تحميل الدورة قبل الحفظ.', 'A newer version exists. Reload the course before saving.', 'Une version plus récente existe. Rechargez le cours avant d’enregistrer.'),
    'redesign.draft_only': ('التعديل متاح في حالة المسودة فقط.', 'Editing is available only in draft state.', 'La modification est possible uniquement à l’état de brouillon.'),
    'redesign.legacy_course': ('هذه الدورة تستخدم محرر المحتوى الحالي للحفاظ على ترتيبها وتقدم الطلاب.', 'This course uses the existing content editor to preserve its order and student progress.', 'Ce cours utilise l’éditeur existant pour préserver son ordre et la progression des élèves.'),
    'redesign.builder_required': ('استخدم منشئ الدورة ورقم المراجعة الحالي لحفظ هذه الدورة.', 'Use the course builder and current revision to save this course.', 'Utilisez le créateur de cours et la révision actuelle pour enregistrer ce cours.'),
    'redesign.course_in_use': ('لهذه الدورة مقاعد محجوزة. انسخها لإعداد نسخة جديدة دون تغيير محتوى الطلاب الحاليين.', 'This course has reserved seats. Duplicate it to prepare a new version while preserving current students’ content.', 'Ce cours a des places réservées. Dupliquez-le pour préparer une nouvelle version en préservant le contenu des élèves actuels.'),
    'redesign.template_blank': ('مسودة فارغة', 'Blank draft', 'Brouillon vide'),
    'redesign.template_guided': ('هيكل أولي فارغ', 'Empty starter structure', 'Structure initiale vide'),
    'redesign.fake_prefix': ('[مساعد تجريبي]', '[Demo assistant]', '[Assistant de démonstration]'),
    'redesign.draft_prefix': ('[مسودة للمراجعة، لا تُنشر تلقائيًا]', '[Draft for review; never published automatically]', '[Brouillon à relire ; jamais publié automatiquement]'),
    'redesign.assistant_off': ('المساعد غير مفعّل. يلزم اختيار المزوّد واعتماد سقف التكلفة.', 'The assistant is off. A provider and cost cap need approval.', 'L’assistant est désactivé. Un fournisseur et un plafond de coût doivent être approuvés.'),
    'redesign.consent_required': ('يلزم قبول استخدام المساعد لهذا الحساب أولًا.', 'Consent for this account is required before using the assistant.', 'Le consentement de ce compte est nécessaire avant d’utiliser l’assistant.'),
    'redesign.cap_reached': ('بلغ المساعد حد التكلفة المتاح.', 'The assistant has reached its available cost limit.', 'L’assistant a atteint son plafond de coût disponible.'),
    'redesign.translation_off': ('صياغة الترجمات غير مفعّلة.', 'Translation drafting is off.', 'La rédaction de traductions est désactivée.'),
    'redesign.conversation_full': ('وصلت المحادثة إلى الحد الأقصى. ابدأ محادثة جديدة.', 'This conversation is full. Start a new conversation.', 'Cette conversation est pleine. Commencez-en une nouvelle.'),
    'redesign.screen_help': ('اختر شاشة من قائمة حسابك لعرض المساعدة.', 'Choose a screen from your account menu for help.', 'Choisissez un écran dans le menu de votre compte pour obtenir de l’aide.'),
}

if __name__ == '__main__':
    root = Path(__file__).resolve().parent.parent
    def quote(value):
        return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"
    for i, locale in enumerate(('ar', 'en', 'fr')):
        entries = [f"    {quote(key.split('.', 1)[1])} => {quote(values[i])}," for key, values in KEYS.items()]
        (root / 'lang' / locale / 'redesign.php').write_text("<?php\n\nreturn [\n" + '\n'.join(entries) + "\n];\n", encoding='utf-8', newline='\n')
    print(f'Backend locales: {len(KEYS)} keys, ar/en/fr; no frontend files written')
