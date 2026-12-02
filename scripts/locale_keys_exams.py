"""Add exam/certificate UI copy without changing existing translations."""
import json
from pathlib import Path

rows = {
 'title': ('الاختبارات والنتائج','Exams and results','Examens et résultats'),
 'manage_intro': ('جهز أسئلة الحلقة، ثم افتح الامتحان للطلاب عندما يحين موعده.','Prepare your group exam, then open it when students should take it.','Préparez les questions du groupe, puis ouvrez l’examen au moment voulu.'),
 'learner_intro': ('الاختبارات المتاحة ونتائج المحاولات المسلّمة.','Available exams and submitted results.','Examens disponibles et résultats remis.'),
 'create': ('إنشاء امتحان','Create exam','Créer un examen'),
 'edit': ('تعديل المسودة','Edit draft','Modifier le brouillon'),
 'empty': ('لا توجد اختبارات معروضة حاليًا','No exams to display','Aucun examen à afficher'),
 'empty_manage': ('ابدأ بإنشاء امتحان لحلقة تشرف عليها.','Create an exam for a group you manage.','Créez un examen pour un groupe que vous gérez.'),
 'empty_learner': ('تظهر الاختبارات عندما يفتحها المدرس، وتظل النتائج متاحة بعد التسليم.','Exams appear when the teacher opens them. Submitted results remain available.','Les examens apparaissent à leur ouverture. Les résultats restent disponibles après remise.'),
 'draft': ('مسودة','Draft','Brouillon'), 'open': ('مفتوح للطلاب','Open to students','Ouvert aux élèves'), 'closed': ('مغلق','Closed','Fermé'),
 'questions_count': ('{count} سؤال','{count} questions','{count} questions'),
 'total_points': ('{count} درجة','{count} points','{count} points'),
 'attempts_count': ('{count} محاولة مسلّمة','{count} submissions','{count} remises'),
 'open_exam': ('فتح الامتحان والنتائج','Open exam and results','Ouvrir l’examen et les résultats'),
 'view_result': ('عرض النتيجة','View result','Voir le résultat'),
 'draft_note': ('حدد الإجابة الصحيحة ودرجة كل سؤال. يظل الامتحان مسودة حتى تقرر فتحه.','Choose the correct option and points for every question. The exam stays a draft until opened.','Choisissez la bonne réponse et les points de chaque question. L’examen reste un brouillon jusqu’à son ouverture.'),
 'no_cohorts': ('تحتاج إلى حلقة مرتبطة بك قبل إنشاء امتحان.','You need an assigned group before creating an exam.','Un groupe doit vous être attribué avant de créer un examen.'),
 'cohort': ('الحلقة والدورة','Group and course','Groupe et cours'),
 'exam_title': ('عنوان الامتحان','Exam title','Titre de l’examen'),
 'instructions': ('تعليمات للطالب','Student instructions','Consignes pour l’élève'),
 'question_number': ('السؤال {number}','Question {number}','Question {number}'),
 'option_number': ('الاختيار {number}','Option {number}','Choix {number}'),
 'remove_question': ('حذف السؤال','Remove question','Supprimer la question'),
 'remove_option': ('حذف الاختيار','Remove option','Supprimer le choix'),
 'prompt': ('نص السؤال','Question text','Texte de la question'),
 'points': ('درجة السؤال','Question points','Points de la question'),
 'choose_correct': ('الاختيارات والإجابة الصحيحة','Options and correct answer','Choix et bonne réponse'),
 'correct_answer': ('الإجابة الصحيحة','Correct answer','Bonne réponse'),
 'add_option': ('إضافة اختيار','Add option','Ajouter un choix'),
 'add_question': ('إضافة سؤال','Add question','Ajouter une question'),
 'save_draft': ('حفظ مسودة الامتحان','Save exam draft','Enregistrer le brouillon'),
 'back': ('العودة للاختبارات','Back to exams','Retour aux examens'),
 'open_students': ('فتح الامتحان للطلاب','Open exam to students','Ouvrir l’examen aux élèves'),
 'close_exam': ('إغلاق الامتحان','Close exam','Fermer l’examen'),
 'frozen': ('بعد الفتح تبقى الأسئلة والدرجات ثابتة لحماية نتائج الطلاب. يمكنك إغلاق الامتحان أو إعادة فتحه.','Questions and points are frozen after opening to preserve grades. You can close or reopen the exam.','Les questions et points restent figés après ouverture pour préserver les notes. Vous pouvez fermer ou rouvrir l’examen.'),
 'one_attempt': ('لديك محاولة واحدة. بعد تسليم الإجابات لا يمكن تعديلها.','One attempt is allowed. Submitted answers cannot be changed.','Une seule tentative est autorisée. Les réponses remises ne peuvent plus être modifiées.'),
 'answered': ('أجبت عن {done} من {total} سؤال','Answered {done} of {total} questions','{done} réponses sur {total} questions'),
 'submit': ('تسليم وتصحيح الامتحان','Submit and grade exam','Remettre et corriger l’examen'),
 'confirm_submit': ('تأكيد تسليم الإجابات؟','Submit these answers?','Remettre ces réponses ?'),
 'results': ('نتائج الطلاب','Student results','Résultats des élèves'),
 'no_results': ('لم يسلّم أي طالب الامتحان بعد.','No students have submitted yet.','Aucun élève n’a encore remis l’examen.'),
 'result_title': ('نتيجة الامتحان','Exam result','Résultat de l’examen'),
 'score': ('الدرجة النهائية','Final score','Note finale'),
 'submitted_at': ('وقت التسليم','Submitted at','Date de remise'),
 'result_note': ('الدرجة محسوبة تلقائيًا من إجابات الطالب والدرجات المحددة وقت فتح الامتحان.','The score is calculated from the submitted answers and the points set when the exam opened.','La note est calculée à partir des réponses remises et des points fixés à l’ouverture.'),
 'your_answer': ('إجابة الطالب','Student answer','Réponse de l’élève'),
 'correct_required': ('حدد اختيارًا صحيحًا من الاختيارات الموجودة.','Select a valid correct option.','Sélectionnez une bonne réponse valide.'),
 'answer_all': ('أجب عن كل الأسئلة قبل التسليم.','Answer every question before submitting.','Répondez à toutes les questions avant la remise.'),
 'invalid_option': ('أحد الاختيارات غير صالح لهذا السؤال.','An option does not belong to its question.','Un choix n’appartient pas à sa question.'),
 'same_cohort': ('لا يمكن نقل الامتحان إلى حلقة مختلفة بعد إنشائه.','An existing exam cannot be moved to another group.','Un examen existant ne peut pas changer de groupe.'),
 'open_first': ('الامتحان ما زال مسودة؛ افتحه أولًا عندما يصبح جاهزًا.','The exam is still a draft. Open it when ready.','L’examen est encore un brouillon. Ouvrez-le lorsqu’il est prêt.'),
}
certs = {
 'preview': ('معاينة القالب','Template preview','Aperçu du modèle'),
 'academy': ('أكاديمية أفئدة','Afiidah Academy','Académie Afiidah'),
 'awarded_to': ('تُمنح هذه الشهادة إلى','This certificate is awarded to','Ce certificat est attribué à'),
 'for_course': ('عن الدورة','For the course','Pour le cours'),
 'default_student': ('اسم الطالب','Student name','Nom de l’élève'),
 'default_course': ('اسم الدورة','Course name','Nom du cours'),
 'preview_note': ('معاينة فقط؛ يتولد ملف PDF بعد الاعتماد.','Preview only. The PDF is generated after approval.','Aperçu uniquement. Le PDF est généré après validation.'),
 'subtitle': ('قالب PDF جاهز يصل إلى حساب الطالب بعد إصداره من الإدارة.','A ready PDF template delivered to the student account when issued by an admin.','Un modèle PDF prêt, disponible dans le compte de l’élève après émission par l’administration.'),
 'download_pdf': ('تحميل الشهادة PDF','Download certificate PDF','Télécharger le certificat PDF'),
 'course_not_finished': ('شهادة الإتمام متاحة بعد إنهاء تسجيل الطالب أو إغلاق الدورة.','Completion certificates require a completed enrollment or a closed course.','Le certificat de fin exige une inscription terminée ou un cours clôturé.'),
 'student_name_print': ('اسم الطالب على الشهادة (اختياري)','Printed student name (optional)','Nom imprimé de l’élève (facultatif)'),
 'course_name_print': ('اسم الدورة على الشهادة (اختياري)','Printed course name (optional)','Nom imprimé du cours (facultatif)'),
 'default_name': ('اتركه فارغًا لاستخدام الاسم المحفوظ في المنصة.','Leave blank to use the saved platform name.','Laissez vide pour utiliser le nom enregistré.'),
 'issue_help': ('اختر الطالب والدورة. تُطبع الأسماء المحفوظة تلقائيًا، ويمكن تصحيح صياغتها من الحقول الاختيارية.','Choose the student and course. Saved names are printed automatically; optional fields allow spelling corrections.','Choisissez l’élève et le cours. Les noms enregistrés sont imprimés automatiquement ; les champs facultatifs permettent de corriger leur orthographe.'),
 'issue_confirm': ('اعتماد وإصدار الشهادة','Approve and issue certificate','Valider et émettre le certificat'),
 'ready_in_account': ('تظهر الشهادة في حساب الطالب وولي أمره، مع رابط تحميل PDF خاص.','The certificate appears in the student and guardian accounts with a private PDF download.','Le certificat apparaît dans les comptes de l’élève et de son responsable avec un téléchargement PDF privé.'),
 'other_types': ('أنواع الوثائق الأخرى','Other document types','Autres types de documents'),
}

def php_string(value):
    return "'"+value.replace('\\','\\\\').replace("'","\\'")+"'"

for index,locale in enumerate(['ar','en','fr']):
    file=Path(f'resources/js/locales/{locale}.json')
    obj=json.loads(file.read_text(encoding='utf-8'))
    obj['exams']={k:v[index] for k,v in rows.items()}
    obj['nav']['exams']=rows['title'][index]
    obj['redesign']['nav_exams']=rows['title'][index]
    obj['certificates'].update({k:v[index] for k,v in certs.items()})
    file.write_text(json.dumps(obj,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    server=Path(f'lang/{locale}/exams.php')
    server.write_text('<?php\n\nreturn [\n'+''.join('    '+php_string(k)+' => '+php_string(v[index])+',\n' for k,v in rows.items())+'];\n',encoding='utf-8')
    nav=Path(f'lang/{locale}/redesign.php');navtext=nav.read_text(encoding='utf-8')
    if "'nav_exams'" not in navtext:
        end=navtext.rfind('];');nav.write_text(navtext[:end]+"    'nav_exams' => "+php_string(rows['title'][index])+',\n'+navtext[end:],encoding='utf-8')
    file=Path(f'lang/{locale}/certificates.php');text=file.read_text(encoding='utf-8');pos=text.rfind('];')
    extra=''.join('    '+php_string(k)+' => '+php_string(v[index])+',\n' for k,v in certs.items() if php_string(k)+' =>' not in text)
    file.write_text(text[:pos]+extra+text[pos:],encoding='utf-8')
print('Exam and certificate copy added in ar/en/fr.')
