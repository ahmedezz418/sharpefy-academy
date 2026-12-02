"""Merge new UI keys into the three locale files from one table, so ar/en/fr can never drift.

Usage: python scripts/add-locale-keys.py   (idempotent; existing keys are overwritten with the values below)
"""
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent / "resources" / "js" / "locales"

# key -> (ar, en, fr)
KEYS = {
    "nav.programs": ("البرامج", "Programs", "Programmes"),

    "state.draft": ("مسودة", "Draft", "Brouillon"),
    "state.in_review": ("قيد المراجعة", "In review", "En révision"),
    "state.approved": ("معتمد", "Approved", "Approuvé"),
    "state.registration_open": ("التسجيل مفتوح", "Registration open", "Inscriptions ouvertes"),
    "state.full": ("مكتمل العدد", "Full", "Complet"),
    "state.started": ("بدأ", "Started", "Commencé"),
    "state.closed": ("مغلق", "Closed", "Clos"),
    "state.archived": ("مؤرشف", "Archived", "Archivé"),

    "enrol.pending": ("بانتظار التأكيد", "Awaiting confirmation", "En attente de confirmation"),
    "enrol.active": ("نشط", "Active", "Actif"),
    "enrol.waitlisted": ("قائمة الانتظار", "Waitlist", "Liste d’attente"),
    "enrol.paused": ("متوقف مؤقتًا", "Paused", "En pause"),
    "enrol.completed": ("مكتمل", "Completed", "Terminé"),
    "enrol.cancelled": ("ملغى", "Cancelled", "Annulé"),

    "weekday.1": ("الاثنين", "Monday", "Lundi"),
    "weekday.2": ("الثلاثاء", "Tuesday", "Mardi"),
    "weekday.3": ("الأربعاء", "Wednesday", "Mercredi"),
    "weekday.4": ("الخميس", "Thursday", "Jeudi"),
    "weekday.5": ("الجمعة", "Friday", "Vendredi"),
    "weekday.6": ("السبت", "Saturday", "Samedi"),
    "weekday.7": ("الأحد", "Sunday", "Dimanche"),

    "flash.waitlisted": ("لا توجد مقاعد شاغرة الآن، فأُضيف الطالب إلى قائمة الانتظار. القائمة لا تحجز مقعدًا مضمونًا.",
                         "No seat is free right now, so the student was added to the waitlist. The waitlist does not guarantee a seat.",
                         "Aucune place n’est libre pour le moment : l’élève a été ajouté à la liste d’attente. Elle ne garantit pas une place."),
    "flash.enrolled": ("وصلنا طلب التسجيل. سنؤكد المقعد بعد اكتمال الخطوات المطلوبة.",
                       "We received the registration request. The seat is confirmed once the remaining steps are done.",
                       "Demande d’inscription reçue. La place sera confirmée une fois les étapes restantes terminées."),
    "flash.waitlist_noted": ("سنبلغك عند فتح التسجيل. هذا لا يحجز مقعدًا مضمونًا.",
                             "We will tell you when registration opens. This does not reserve a seat.",
                             "Nous vous préviendrons à l’ouverture des inscriptions. Cela ne réserve pas de place."),

    "programs.title": ("البرامج", "Programs", "Programmes"),
    "programs.subtitle": ("كل برامج الأكاديمية وحالتها وحلقاتها.", "Every academy program, its state and its circles.", "Tous les programmes de l’académie, leur état et leurs cercles."),
    "programs.search": ("ابحث بالرمز أو العنوان", "Search by code or title", "Rechercher par code ou titre"),
    "programs.department": ("القسم", "Department", "Département"),
    "programs.level": ("المستوى", "Level", "Niveau"),
    "programs.age": ("الفئة العمرية", "Age", "Âge"),
    "programs.sessions": ("الحصص", "Sessions", "Séances"),
    "programs.cohorts": ("الحلقات", "Circles", "Cercles"),
    "programs.code": ("الرمز", "Code", "Code"),
    "programs.open": ("فتح", "Open", "Ouvrir"),
    "programs.details": ("بيانات البرنامج", "Program details", "Détails du programme"),
    "programs.title_field": ("العنوان", "Title", "Titre"),
    "programs.title_note": ("العنوان العربي هو الأصل. اترك الإنجليزي والفرنسي فارغين حتى يُراجَعا.",
                            "The Arabic title is the source. Leave English and French empty until they are reviewed.",
                            "Le titre arabe est la référence. Laissez l’anglais et le français vides tant qu’ils ne sont pas relus."),
    "programs.description": ("الوصف", "Description", "Description"),
    "programs.waitlist_only": ("قائمة انتظار فقط", "Waitlist only", "Liste d’attente uniquement"),
    "programs.waitlist_only_help": ("لا يحجز أي طالب مقعدًا حتى تُعتمد الحلقة والمعلّم. يظهر الزر «أبلغني عند فتح التسجيل».",
                                    "No student can take a seat until the circle and teacher are approved. The button reads “Notify me when registration opens”.",
                                    "Aucun élève ne prend de place avant l’approbation du cercle et de l’enseignant. Le bouton affiche « Me prévenir à l’ouverture »."),
    "programs.state": ("حالة البرنامج", "Program state", "État du programme"),
    "programs.move_to": ("نقل إلى: {state}", "Move to: {state}", "Passer à : {state}"),
    "programs.no_moves": ("لا توجد حالة تالية.", "There is no next state.", "Il n’y a pas d’état suivant."),
    "programs.units": ("الوحدات", "Units", "Unités"),
    "programs.prereq": ("المتطلب السابق", "Prerequisites", "Prérequis"),
    "programs.cohorts_title": ("الحلقات", "Circles", "Cercles"),
    "programs.cohorts_empty": ("لا توجد حلقات لهذا البرنامج بعد.", "This program has no circles yet.", "Ce programme n’a pas encore de cercle."),
    "programs.add_cohort": ("إضافة حلقة", "Add a circle", "Ajouter un cercle"),
    "programs.cohort_name": ("اسم الحلقة", "Circle name", "Nom du cercle"),
    "programs.teacher": ("المعلّم", "Teacher", "Enseignant"),
    "programs.no_teacher": ("بلا معلّم بعد", "No teacher yet", "Pas encore d’enseignant"),
    "programs.capacity": ("عدد المقاعد", "Seats", "Places"),
    "programs.timezone": ("المنطقة الزمنية", "Time zone", "Fuseau horaire"),
    "programs.weekdays": ("أيام الحصص", "Session days", "Jours des séances"),
    "programs.start_time": ("وقت الحصة", "Session time", "Heure de la séance"),
    "programs.start_date": ("تاريخ البدء", "Start date", "Date de début"),
    "programs.cohort_help": ("يُنشأ جدول الحصص تلقائيًا بعدد حصص البرنامج. الوقت بتوقيت المنطقة المختارة، ولا يتغير بتغيّر التوقيت الصيفي.",
                             "The session schedule is generated for the program’s number of sessions. The time is in the chosen zone and does not shift with daylight saving.",
                             "Le calendrier est généré selon le nombre de séances du programme. L’heure est celle du fuseau choisi et ne bouge pas avec l’heure d’été."),
    "programs.seats": ("المقاعد", "Seats", "Places"),
    "programs.seats_of": ("{taken} من {capacity}", "{taken} of {capacity}", "{taken} sur {capacity}"),
    "programs.sessions_title": ("جدول الحصص", "Session schedule", "Calendrier des séances"),
    "programs.session_n": ("الحصة {n}", "Session {n}", "Séance {n}"),
    "programs.enrollments_title": ("المسجَّلون", "Enrolled students", "Élèves inscrits"),
    "programs.enrollments_empty": ("لا أحد مسجَّل بعد.", "Nobody is enrolled yet.", "Personne n’est encore inscrit."),
    "programs.enroll_student": ("تسجيل طالب", "Enrol a student", "Inscrire un élève"),
    "programs.student": ("الطالب", "Student", "Élève"),
    "programs.back": ("العودة إلى البرنامج", "Back to the program", "Retour au programme"),

    "learner.title": ("البرامج المتاحة", "Available programs", "Programmes disponibles"),
    "learner.subtitle": ("اختر الحلقة المناسبة لموعدك. المقعد يُؤكَّد بعد اكتمال الخطوات.", "Pick the circle that fits your schedule. The seat is confirmed once the steps are complete.", "Choisissez le cercle qui convient à votre emploi du temps. La place est confirmée une fois les étapes terminées."),
    "learner.empty": ("لا توجد برامج مفتوحة للتسجيل الآن. سنظهرها هنا عند فتحها.", "No program is open for registration right now. They will appear here when they open.", "Aucun programme n’est ouvert aux inscriptions pour le moment. Ils apparaîtront ici à l’ouverture."),
    "learner.for_student": ("التسجيل لـ", "Enrolling", "Inscrire"),
    "learner.join": ("طلب التسجيل", "Request a seat", "Demander une place"),
    "learner.join_waitlist": ("الانضمام إلى قائمة الانتظار", "Join the waitlist", "Rejoindre la liste d’attente"),
    "learner.notify": ("أبلغني عند فتح التسجيل", "Notify me when registration opens", "Me prévenir à l’ouverture"),
    "learner.notify_done": ("سنبلغك عند فتح التسجيل", "We will notify you", "Nous vous préviendrons"),
    "learner.notify_note": ("لا يحجز هذا الزر مقعدًا مضمونًا.", "This does not reserve a seat.", "Cela ne réserve pas de place."),
    "learner.already": ("مسجَّل", "Enrolled", "Inscrit"),
    "learner.seats_left": ("المقاعد المتبقية: {n}", "Seats left: {n}", "Places restantes : {n}"),
    "learner.circle_full": ("اكتمل هذا الموعد. يمكنك الانضمام إلى قائمة الانتظار.", "This slot is full. You can join the waitlist.", "Ce créneau est complet. Vous pouvez rejoindre la liste d’attente."),
    "learner.starts": ("يبدأ {date}", "Starts {date}", "Début le {date}"),
    "learner.no_cohorts": ("لا توجد مواعيد معلنة بعد لهذا البرنامج.", "No schedule has been announced for this program yet.", "Aucun horaire n’a encore été annoncé pour ce programme."),
    "learner.meta": ("{sessions} حصة × {minutes} دقيقة", "{sessions} sessions × {minutes} min", "{sessions} séances × {minutes} min"),

    "session.when": ("الموعد", "When", "Quand"),
    "session.zone": ("بتوقيت جهازك: {zone}", "In your device’s time zone: {zone}", "Dans le fuseau de votre appareil : {zone}"),
    "session.join": ("دخول الحصة", "Join the session", "Rejoindre la séance"),
    "session.not_started": ("سيفتح الرابط في الموعد الموضح. إذا واجهتك مشكلة، تواصل مع الدعم.",
                            "The link opens at the time shown. If you run into a problem, contact support.",
                            "Le lien s’ouvrira à l’heure indiquée. En cas de problème, contactez le support."),
    "session.number": ("الحصة {n}", "Session {n}", "Séance {n}"),
    "dashboard.my_enrollments": ("تسجيلاتي", "My enrolments", "Mes inscriptions"),
    "dashboard.children_enrollments": ("تسجيلات الأبناء", "Children’s enrolments", "Inscriptions des enfants"),
    "dashboard.browse": ("تصفّح البرامج", "Browse programs", "Parcourir les programmes"),
    "dashboard.teacher_cohorts": ("حلقاتك", "Your circles", "Vos cercles"),
}


# More tables live beside this one; they are merged the same way.
import sys
sys.path.insert(0, str(Path(__file__).resolve().parent))
from locale_keys_billing import KEYS as _BILLING  # noqa: E402

KEYS.update(_BILLING)
from locale_keys_learning import KEYS as _LEARNING
KEYS.update(_LEARNING)
from locale_keys_communication import KEYS as _COMMUNICATION
KEYS.update(_COMMUNICATION)
from locale_keys_public import KEYS as _PUBLIC
KEYS.update(_PUBLIC)
from locale_keys_hardening import KEYS as _HARDENING
KEYS.update(_HARDENING)


# Any other scripts/locale_keys_*.py table is merged automatically too, so people (or agents) can add keys
# in their own file without editing this one.
import importlib.util as _ilu

for _file in sorted(Path(__file__).resolve().parent.glob("locale_keys_*.py")):
    _spec = _ilu.spec_from_file_location(_file.stem, _file)
    _mod = _ilu.module_from_spec(_spec)
    _spec.loader.exec_module(_mod)
    KEYS.update(_mod.KEYS)


def set_deep(d, dotted, value):
    parts = dotted.split(".")
    for p in parts[:-1]:
        d = d.setdefault(p, {})
    d[parts[-1]] = value


for idx, lang in enumerate(["ar", "en", "fr"]):
    path = ROOT / f"{lang}.json"
    data = json.loads(path.read_text(encoding="utf-8"))
    for key, triple in KEYS.items():
        set_deep(data, key, triple[idx])
    path.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n", encoding="utf-8", newline="\n")

    # Server validation uses the same source table as the teaching UI.
    php_root = ROOT.parents[2] / 'lang' / lang
    php_root.mkdir(parents=True, exist_ok=True)
    def php_quote(value):
        return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"
    entries = [f"    {php_quote(key.split('.', 1)[1])} => {php_quote(triple[idx])}," for key, triple in _LEARNING.items() if key.startswith('learning.')]
    (php_root / 'learning.php').write_text("<?php\n\nreturn [\n" + '\n'.join(entries) + "\n];\n", encoding='utf-8', newline='\n')

    for group in ['communication', 'forms', 'certificates', 'translation', 'public', 'state', 'weekday', 'programs', 'hardening']:
        entries = [f"    {php_quote(key.split('.', 1)[1])} => {php_quote(triple[idx])}," for key, triple in KEYS.items() if key.startswith(group + '.')]
        (php_root / (group + '.php')).write_text("<?php\n\nreturn [\n" + '\n'.join(entries) + "\n];\n", encoding='utf-8', newline='\n')

print(f"merged {len(KEYS)} keys into ar, en, fr")
