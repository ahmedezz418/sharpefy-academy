"""One source for ar/en/fr membership labels, prices are server configuration."""
from pathlib import Path
import re

KEYS = {
'eyebrow': ('تعلّم على إيقاعك', 'Learn at your own pace', 'Apprenez à votre rythme'),
'headline': ('معرفة تفتح لك آفاقًا جديدة', 'Open a new chapter of learning', 'Ouvrez un nouveau chapitre'),
'subtitle': ('اختر باقتك، وافتح الدورات المشمولة بها في القرآن والعربية والمعارف الإسلامية.', 'Choose a membership and unlock its included Qur’an, Arabic and Islamic studies courses.', 'Choisissez votre forfait et accédez aux cours inclus de Coran, d’arabe et de sciences islamiques.'),
'starter': ('البداية', 'Essential', 'Essentiel'),
'plus': ('التقدّم', 'Plus', 'Plus'),
'premium': ('التميّز', 'Complete', 'Complet'),
'starter_desc': ('خطوتك الأولى نحو تعلّم منتظم.', 'A focused start to your learning journey.', 'Un premier pas vers un apprentissage régulier.'),
'plus_desc': ('مساحة أوسع للمعرفة والتقدّم.', 'More room to explore and progress.', 'Plus de possibilités pour progresser.'),
'premium_desc': ('كل الدورات المشمولة بالباقات، في مكان واحد.', 'Every membership-included course, in one place.', 'Tous les cours des forfaits, au même endroit.'),
'month': ('شهريًا', 'per month', 'par mois'),
'currency': ('جميع الأسعار باليورو EUR', 'All prices in EUR', 'Tous les prix en EUR'),
'recommended': ('اختيار متوازن', 'A balanced choice', 'Un choix équilibré'),
'choose': ('اشترك في الباقة', 'Choose membership', 'Choisir ce forfait'),
'login': ('سجّل الدخول للاشتراك', 'Sign in to subscribe', 'Connectez-vous pour vous abonner'),
'included': ('الدورات المشمولة', 'Included courses', 'Cours inclus'),
'access': ('محتوى الدورات طوال مدة الاشتراك', 'Course content throughout your membership', 'Contenus des cours pendant votre abonnement'),
'progress': ('متابعة تقدّمك من حسابك', 'Track progress in your account', 'Suivez votre progression'),
'lower': ('تشمل دورات الباقات الأقل أيضًا', 'Includes lower-tier courses too', 'Inclut aussi les cours des forfaits inférieurs'),
'all': ('جميع الدورات المحددة للباقات الثلاث', 'All courses assigned to the three memberships', 'Tous les cours attribués aux trois forfaits'),
'manual': ('شهر واحد من تاريخ تأكيد الدفع، دون خصم تلقائي. يمكنك التجديد بعد انتهاء المدة.', 'One month from payment confirmation, with no automatic charge. Renew after your membership ends.', 'Un mois après confirmation du paiement, sans débit automatique. Renouvelez à l’échéance.'),
'live_note': ('الباقة تفتح محتوى الدورات المشمولة. الحلقات المباشرة وحجز المقاعد لهما تسجيل وخطط منفصلة.', 'Membership unlocks included course content. Live circles and reserved seats have separate enrollment and plans.', 'Le forfait ouvre les contenus inclus. Les cercles en direct et les places réservées ont une inscription distincte.'),
'faq': ('قبل أن تختار باقتك', 'Before you choose', 'Avant de choisir'),
'faq_access': ('متى تُفتح الدورات؟', 'When do courses unlock?', 'Quand les cours sont-ils ouverts ?'),
'faq_answer': ('بعد تأكيد الدفع مباشرة، تُفتح الدورات المشمولة في صفحة تعلّمي. لا يمنح الرجوع من بوابة الدفع وحده صلاحية الوصول.', 'Included courses unlock in My Learning after payment is confirmed. A browser return alone never grants access.', 'Les cours s’ouvrent dans Mon apprentissage après confirmation du paiement. Le retour du navigateur seul ne suffit pas.'),
'account': ('اشتراكي', 'My membership', 'Mon abonnement'),
'active': ('اشتراك نشط', 'Active membership', 'Abonnement actif'),
'access_until': ('الوصول متاح حتى', 'Access until', 'Accès jusqu’au'),
'my_courses': ('انتقل إلى تعلّمي', 'Go to My Learning', 'Mon apprentissage'),
'no_active': ('ليس لديك اشتراك نشط حاليًا.', 'You have no active membership.', 'Vous n’avez pas d’abonnement actif.'),
'compare': ('تصفّح الباقات', 'Compare memberships', 'Comparer les forfaits'),
'pending': ('فاتورة اشتراك بانتظار الدفع', 'Membership awaiting payment', 'Abonnement en attente de paiement'),
'pay': ('استكمل الدفع', 'Continue to payment', 'Continuer le paiement'),
'discard': ('إلغاء الفاتورة غير المدفوعة واختيار باقة أخرى', 'Discard unpaid invoice and choose again', 'Annuler la facture impayée et choisir à nouveau'),
'empty': ('لا توجد دورات متاحة ضمن اشتراكك حاليًا.', 'No courses are currently available for your membership.', 'Aucun cours disponible pour votre abonnement actuellement.'),
'open_course': ('ابدأ التعلّم', 'Start learning', 'Commencer'),
'history': ('سجل الاشتراكات', 'Membership history', 'Historique des abonnements'),
'manage': ('إدارة دورات الباقات', 'Manage membership courses', 'Gérer les cours des forfaits'),
'assignment': ('حدّد أقل باقة مطلوبة لكل دورة. الباقات الأعلى تشملها تلقائيًا. اختيار «غير مشمولة» يبقي الدورة خارج الباقات.', 'Assign the minimum membership for each course. Higher tiers include it automatically. Unassigned courses stay outside memberships.', 'Choisissez le forfait minimum de chaque cours. Les forfaits supérieurs l’incluent automatiquement. Les cours non attribués restent exclus.'),
'not_included': ('غير مشمولة بالباقات', 'Not included in memberships', 'Non inclus dans les forfaits'),
'save': ('حفظ', 'Save', 'Enregistrer'),
'already_active': ('لديك اشتراك نشط بالفعل. يمكنك التجديد بعد انتهاء مدته.', 'You already have an active membership. Renew after it ends.', 'Votre abonnement est déjà actif. Renouvelez après son expiration.'),
'open_invoice': ('لديك فاتورة باقة أخرى لم تُسدّد بعد. راجع صفحة اشتراكي.', 'Another membership invoice is open. Review My membership.', 'Une autre facture est ouverte. Consultez Mon abonnement.'),
'student_only': ('الاشتراك متاح من حساب طالب بالغ.', 'Subscribe using an adult student account.', 'Abonnez-vous depuis un compte élève adulte.'),
'course_plans': ('تبحث عن حلقة مباشرة؟', 'Looking for a live circle?', 'Vous cherchez un cercle en direct ?'),
'course_plans_desc': ('الخطط التالية تخص الحلقات المباشرة، وهي منفصلة عن باقات محتوى الدورات.', 'The following plans are for live circles, separate from course-content memberships.', 'Les plans suivants concernent les cercles en direct, distincts des forfaits de contenus.'),
}

if __name__ == '__main__':
    root = Path(__file__).resolve().parent.parent
    for index, locale in enumerate(('ar', 'en', 'fr')):
        quote = lambda s: "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"
        entries = [f'    {quote(k)} => {quote(v[index])},' for k, v in KEYS.items()]
        (root / 'lang' / locale / 'membership.php').write_text('<?php\n\nreturn [\n' + '\n'.join(entries) + '\n];\n')

    import json
    navigation = {'memberships': KEYS['account'], 'manage_memberships': KEYS['manage']}
    for index, locale in enumerate(('ar', 'en', 'fr')):
        p = root / 'lang' / locale / 'redesign.php'
        source = p.read_text()
        j = root / 'resources/js/locales' / (locale + '.json')
        data = json.loads(j.read_text())
        for key, values in navigation.items():
            name = 'nav_' + key
            entry = f'    {quote(name)} => {quote(values[index])},'
            pattern = r'^\s*' + re.escape(quote(name)) + r'\s*=>.*,$'
            if re.search(pattern, source, flags=re.M):
                source = re.sub(pattern, lambda _: entry, source, flags=re.M)
            else:
                source = source.rstrip().removesuffix('];').rstrip() + '\n' + entry + '\n];\n'
            data.setdefault('redesign', {})[name] = values[index]
        p.write_text(source)
        j.write_text(json.dumps(data, ensure_ascii=False, indent=2) + '\n')
