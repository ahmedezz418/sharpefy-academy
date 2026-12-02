"""013 marketing drafts, pending owner approval; never programme/religious copy.

Sorted after locale_keys_public.py by the shared generator. Direct execution
merges PHP only; scripts/add-locale-keys.py merges both PHP and Vue locales.
"""
from pathlib import Path
import re

KEYS = {
    'public.theme_toggle': ('تبديل المظهر الفاتح والداكن', 'Switch light and dark theme', 'Changer le thème clair ou sombre'),
    'public.tagline': ('قرآن وعربية ومعارف إسلامية', 'Qur’an, Arabic, Islamic studies', 'Coran, arabe, études islamiques'),
    'public.nav_vision': ('عن أفئدة', 'About Afiidah', 'À propos'),
    'public.nav_programs': ('البرامج', 'Programs', 'Programmes'),
    'public.nav_teachers': ('المعلّمون', 'Teachers', 'Enseignants'),
    'public.login': ('تسجيل الدخول', 'Sign in', 'Connexion'),
    'public.start_action': ('تصفّح البرامج', 'Browse programs', 'Voir les programmes'),
    'public.menu_open': ('فتح القائمة', 'Open menu', 'Ouvrir le menu'),
    'public.menu_close': ('إغلاق القائمة', 'Close menu', 'Fermer le menu'),
    'public.admin_area': ('لوحة الإدارة', 'Administration', 'Administration'),
    'public.teacher_area': ('لوحة المعلّم', 'Teacher area', 'Espace enseignant'),
    'public.learning_area': ('منطقة التعلّم', 'Learning area', 'Espace élève'),
    'public.hero_eyebrow': ('أفئدة للتعلّم', 'Learn with Afiidah', 'Apprendre avec Afiidah'),
    'public.hero_title': ('ابدأ من مستواك، وتعلّم على مراحل', 'Start at your level. Learn in stages.', 'Partez de votre niveau. Avancez par étapes.'),
    'public.hero_body': ('برامج في القرآن الكريم والعربية والمعارف الإسلامية، بوحدات واضحة وتعلّم مع المعلّم وتقييم للتقدّم. اطّلع على متطلبات كل برنامج قبل اختيار البداية.', 'Explore Qur’an, Arabic and Islamic studies through defined units, teacher-led learning and assessment. Read each program’s requirements before choosing where to start.', 'Découvrez le Coran, l’arabe et les études islamiques : unités définies, apprentissage avec un enseignant et évaluations. Consultez les prérequis avant de choisir votre point de départ.'),
    'public.hero_secondary': ('كيف نتعلّم', 'How learning works', 'Comment apprendre'),
    'public.highlight_units': ('وحدات واضحة', 'Defined units', 'Unités définies'),
    'public.highlight_units_body': ('موضوعات ومتطلبات قبل التسجيل', 'Topics and requirements before enrolment', 'Contenu et prérequis avant inscription'),
    'public.highlight_teacher': ('مع المعلّم', 'With a teacher', 'Avec un enseignant'),
    'public.highlight_teacher_body': ('تلقّي وتطبيق ومراجعة', 'Learn, practise and review', 'Apprendre, pratiquer, réviser'),
    'public.highlight_progress': ('تقييم التقدّم', 'Assess progress', 'Évaluer les progrès'),
    'public.highlight_progress_body': ('الانتقال بحسب متطلبات البرنامج', 'Progression follows program requirements', 'Progression selon les exigences du programme'),
    'public.home_about_eyebrow': ('عن أفئدة', 'About Afiidah', 'À propos d’Afiidah'),
    'public.home_about_title': ('تعرّف إلى ما ستتعلّمه', 'Know what you will study', 'Sachez ce que vous allez étudier'),
    # Masterplan §4 definition: verbatim Arabic, no editorial rewrite.
    'public.home_about_body': ('أفئدة أكاديمية لتعليم القرآن الكريم واللغة العربية والمعارف الإسلامية، عبر مسارات متدرجة تراعي عمر المتعلم ومستواه، وتجمع بين التلقي المنضبط، والتطبيق، والمتابعة القريبة.', 'Afiidah is an academy for Qur’an, Arabic and Islamic studies. Its staged pathways consider the learner’s age and level, bringing together guided learning, practice and follow-up.', 'Afiidah est une académie du Coran, de la langue arabe et des études islamiques. Ses parcours progressifs tiennent compte de l’âge et du niveau, associant apprentissage guidé, pratique et suivi.'),
    'public.home_reading_label': ('القرآن الكريم', 'Qur’an', 'Coran'),
    'public.home_reading_title': ('قراءة وحفظ ومراجعة', 'Reading, memorisation and review', 'Lecture, mémorisation et révision'),
    'public.home_reading_body': ('اقرأ موضوعات البرنامج ومستواه وطريقة التقييم لتختار ما يناسب حاجتك.', 'Compare the topics, level and assessment method with what you need to learn.', 'Comparez les sujets, le niveau et le mode d’évaluation à vos besoins.'),
    'public.home_family_label': ('للأسرة', 'For families', 'Pour les familles'),
    'public.home_family_title': ('وليّ الأمر شريك في المتابعة', 'Guardians take part in follow-up', 'Les responsables participent au suivi'),
    'public.home_family_body': ('يتابع وليّ الأمر تسجيل طفله وخطوات تعلّمه من حساب الأسرة، وفق الصلاحيات المعتمدة.', 'Guardians follow their child’s enrolment and learning through the family account, within the approved permissions.', 'Les responsables suivent l’inscription et l’apprentissage de leur enfant depuis le compte familial, selon les autorisations prévues.'),
    'public.home_beginning_label': ('اختيار البداية', 'Choose a starting point', 'Choisir son point de départ'),
    'public.home_beginning_title': ('المستوى قبل سرعة الإنجاز', 'Level before pace', 'Le niveau avant le rythme'),
    'public.home_beginning_body': ('راجع الجمهور والمتطلبات والوقت المرجعي. انتهاء المدة وحده لا يعني استيفاء متطلبات الانتقال.', 'Check the audience, prerequisites and reference duration. Time spent alone does not satisfy progression requirements.', 'Consultez le public, les prérequis et la durée indicative. Le temps écoulé ne suffit pas à remplir les conditions de passage.'),
    'public.categories_title': ('تصفّح التصنيفات', 'Browse categories', 'Parcourir les catégories'),
    'public.categories_lead': ('اختر مجالًا، ثم قارن موضوعات البرامج ومتطلباتها.', 'Choose a subject, then compare program topics and requirements.', 'Choisissez un domaine, puis comparez les contenus et les prérequis.'),
    'public.categories_slider_title': ('ماذا تريد أن تتعلّم؟', 'What would you like to study?', 'Que souhaitez-vous étudier ?'),
    'public.featured_courses_title': ('برامج للاطّلاع', 'Programs to explore', 'Programmes à découvrir'),
    'public.latest_courses_title': ('أُضيفت إلى دليل البرامج', 'Recently added to the catalogue', 'Ajouts récents au catalogue'),
    'public.explore_track': ('تصفّح التصنيف', 'Browse category', 'Voir la catégorie'),
    'public.view_course': ('تفاصيل البرنامج', 'Program details', 'Détails du programme'),
    'public.all_categories': ('كل التصنيفات', 'All categories', 'Toutes les catégories'),
    'public.all_courses': ('كل البرامج', 'All programs', 'Tous les programmes'),
    'public.notify_me_desc': ('سجّل اهتمامك بهذا البرنامج. لا يحجز ذلك مقعدًا ولا يؤكّد موعدًا لفتح التسجيل.', 'Register your interest in this program. This reserves no seat and confirms no opening date.', 'Signalez votre intérêt. Cela ne réserve aucune place et ne confirme aucune date d’ouverture.'),
    'public.notify_success': ('سُجّل اهتمامك بالبرنامج، دون حجز مقعد.', 'Your interest has been recorded. No seat has been reserved.', 'Votre intérêt a été enregistré, sans réservation de place.'),
    'public.home_method_eyebrow': ('طريقة التعلّم', 'Learning approach', 'Méthode d’apprentissage'),
    'public.home_method_title': ('تلقّي، ثم تطبيق، ثم مراجعة', 'Learn, practise, review', 'Apprendre, pratiquer, réviser'),
    'public.home_method_body': ('تعرّف إلى وحدات البرنامج، وطريقة التعلّم مع المعلّم، وما يُطلب منك لإتمامه.', 'Read the program’s units, how you will learn with a teacher and what completion requires.', 'Découvrez les unités, le travail avec l’enseignant et les conditions d’achèvement.'),
    'public.home_transmission_title': ('التلقّي والسند', 'Transmission and sanad', 'Transmission et sanad'),
    'public.home_transmission_body': ('تُذكر متطلبات الإجازة والسند في البرنامج المعني بعد اعتمادها؛ ولا تعني دراسة أي برنامج الحصول على إجازة.', 'Ijazah and sanad requirements belong to the relevant program and need approval. Studying a program does not itself grant an ijazah.', 'Les conditions d’ijazah et de sanad relèvent du programme concerné et doivent être approuvées. Suivre un programme ne confère pas en soi une ijazah.'),
    'public.home_units_title': ('برامج بوحدات', 'Programs in units', 'Programmes par unités'),
    'public.home_units_body': ('لكل وحدة عنوان وموضوعات يمكنك الاطّلاع عليها قبل طلب التسجيل.', 'Read each unit’s title and topics before requesting enrolment.', 'Consultez le titre et les sujets de chaque unité avant de demander une inscription.'),
    'public.home_assessment_title': ('تقييم وفق المتطلبات', 'Assessment against requirements', 'Évaluation selon les exigences'),
    'public.home_assessment_body': ('التطبيق والتقييم يحدّدان ما يحتاج إلى مراجعة قبل الخطوة التالية.', 'Practice and assessment identify what needs review before the next step.', 'La pratique et l’évaluation indiquent ce qui doit être revu avant l’étape suivante.'),
    'public.home_circle_title': ('حلقات مع المعلّم', 'Teacher-led circles', 'Cercles avec un enseignant'),
    'public.home_circle_body': ('تظهر المواعيد المتاحة في صفحة البرنامج عند إعلانها؛ اختر ما يناسب وقتك.', 'Available times appear on the program page when announced. Choose one that fits your schedule.', 'Les horaires figurent sur la page du programme dès leur annonce. Choisissez selon vos disponibilités.'),
    'public.home_journey_eyebrow': ('قبل الانضمام', 'Before you join', 'Avant de vous inscrire'),
    'public.home_journey_title': ('من اختيار البرنامج إلى متابعة التقدّم', 'From choosing a program to following progress', 'Du choix du programme au suivi des progrès'),
    'public.home_step_1_title': ('تصفّح البرامج', 'Explore programs', 'Découvrez les programmes'),
    'public.home_step_1_body': ('قارن الموضوعات والمستوى والجمهور والمتطلبات.', 'Compare topics, level, audience and prerequisites.', 'Comparez les sujets, le niveau, le public et les prérequis.'),
    'public.home_step_2_title': ('راجع شروط الانضمام', 'Check entry requirements', 'Vérifiez les conditions d’accès'),
    'public.home_step_2_body': ('تحقّق من حالة التسجيل وأي تقييم مطلوب. يدير وليّ الأمر طلب طفله.', 'Check registration status and any required assessment. Guardians manage their child’s request.', 'Vérifiez l’état des inscriptions et les évaluations requises. Le responsable gère la demande de son enfant.'),
    'public.home_step_3_title': ('تعلّم وطبّق', 'Learn and practise', 'Apprenez et pratiquez'),
    'public.home_step_3_body': ('بعد تأكيد التسجيل، تابع وحداتك ومواعيدك والمهام المتاحة في منطقة التعلّم.', 'After enrolment is confirmed, follow your units, schedule and available assignments in the learning area.', 'Après confirmation de l’inscription, retrouvez vos unités, horaires et travaux dans l’espace élève.'),
    'public.home_step_4_title': ('راجع تقدّمك', 'Review your progress', 'Faites le point'),
    'public.home_step_4_body': ('اطّلع على ملاحظات المعلّم ونتائج التقييم ومتطلبات الخطوة التالية.', 'Read teacher feedback, assessment results and the requirements for your next step.', 'Consultez les retours de l’enseignant, les évaluations et les exigences de l’étape suivante.'),
    'public.instructors_title': ('تعرّف إلى المعلّمين', 'Meet the teachers', 'Découvrez les enseignants'),
    'public.instructors_lead': ('اطّلع على التعريفات المهنية المعتمدة للنشر. تُعرض المؤهلات عند توثيقها والموافقة على نشرها.', 'Read profiles approved for publication. Qualifications are shown when documented and cleared for publication.', 'Consultez les profils approuvés. Les qualifications sont affichées après vérification et autorisation de publication.'),
    'public.home_closing_body': ('راجع تفاصيل البرنامج وحالة التسجيل. يمكنك تسجيل اهتمامك بالبرامج التي لم يُفتح التسجيل فيها بعد.', 'Read the program details and registration status. You can register interest in programs that are not yet open.', 'Consultez les détails et l’état des inscriptions. Vous pouvez signaler votre intérêt pour les programmes qui ne sont pas encore ouverts.'),
    'public.slider_prev': ('السابق', 'Previous', 'Précédent'),
    'public.slider_next': ('التالي', 'Next', 'Suivant'),
}


def merge_php(root):
    """Preserve unrelated strings; never write resources, public or design."""
    def quote(value):
        return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"

    for index, locale in enumerate(('ar', 'en', 'fr')):
        path = root / 'lang' / locale / 'public.php'
        source = path.read_text(encoding='utf-8')
        for key, values in KEYS.items():
            name = quote(key.split('.', 1)[1])
            entry = f'    {name} => {quote(values[index])},'
            pattern = r'^\s*' + re.escape(name) + r'\s*=>.*,$'
            if re.search(pattern, source, flags=re.M):
                source = re.sub(pattern, lambda _: entry, source, flags=re.M)
            else:
                source = source.rstrip().removesuffix('];').rstrip() + '\n' + entry + '\n];\n'
        path.write_text(source, encoding='utf-8', newline='\n')


if __name__ == '__main__':
    merge_php(Path(__file__).resolve().parent.parent)
    print(f'013: {len(KEYS)} ar/en/fr marketing/UI drafts merged into PHP only; owner approval pending')
