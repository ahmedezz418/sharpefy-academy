<?php

namespace Database\Seeders;

use App\Enums\ProgramState;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Cohort;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\Lesson;
use App\Models\Plan;
use App\Models\Program;
use App\Models\User;
use App\Support\PublicPageCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HtmlDemoCourseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->seedDemoCourse());
        PublicPageCache::flush();
    }

    private function seedDemoCourse(): void
    {
        $dept = Department::where('slug', 'web')->first() ?? Department::first();
        $cat = ($dept ? Category::where('department_id', $dept->id)->where('active', true)->first() : null)
            ?? Category::where('slug', 'web')->first()
            ?? Category::where('active', true)->first();

        if (! $dept || ! $cat) {
            return;
        }

        $teacher = User::role(Role::Teacher->value)->first() ?? User::role(Role::SuperAdmin->value)->first();

        $program = Program::updateOrCreate(
            ['code' => 'WEB-HTM-DEMO1'],
            [
                'slug' => 'html5-fondamentaux-web',
                'department_id' => $dept->id,
                'category_id' => $cat->id,
                'title' => [
                    'fr' => 'HTML5 & Structure Web — Cours Démo Gratuit',
                    'en' => 'HTML5 & Web Structure — Free Demo Course',
                    'ar' => 'أساسيات HTML5 وبنية الويب — دورة تجريبية مجانية',
                ],
                'summary' => [
                    'fr' => 'Découvrez la méthode SHARPEFY gratuitement : maîtrisez les balises sémantiques HTML5, les formulaires et construisez votre première page web complète en 3 Sprints.',
                    'en' => 'Experience the SHARPEFY method for free: master semantic HTML5 tags, modern forms, and build your first complete web page across 3 Sprints.',
                    'ar' => 'جرّب منهجية SHARPEFY مجاناً: أتقن وسوم HTML5 الدلالية والنماذج وابنِ أول صفحة ويب متكاملة في 3 سبرينتات.',
                ],
                'description' => [
                    'fr' => "Ce programme d'initiation gratuit vous montre exactement comment fonctionne un parcours sur SHARPEFY Academy : des Sprints courts, du code concret dès la première minute, des formulaires accessibles et un projet final prêt pour votre Sharpfolio.\n\nAucune expérience préalable requise : vous partez d'un fichier vide et terminez avec une vraie page vitrine structurée selon les standards du web.",
                    'en' => "This free introductory programme shows you the full SHARPEFY Academy learning experience: concise Sprints, hands-on HTML5 code from minute one, accessible forms, and a final project ready for your Sharpfolio.\n\nNo prior experience required: start from a blank file and finish with a real, standards-compliant showcase page.",
                    'ar' => "يمنحك هذا البرنامج التجريبي المجاني تجربة كاملة لشكل الدورات على SHARPEFY Academy: وحدات مركزة، أمثلة عملية مباشرة، ونموذج مشروع حقيقي جاهز لملفك الشخصي.",
                ],
                'level' => 'F',
                'age_range' => 'adult',
                'sessions_count' => 6,
                'minutes_per_session' => 45,
                'weeks' => 3,
                'waitlist_only' => false,
                'prerequisites' => [
                    'fr' => ['Un ordinateur avec un navigateur web moderne', 'Un éditeur de texte (VS Code ou équivalent)'],
                    'en' => ['A computer with a modern web browser', 'A code editor (VS Code or equivalent)'],
                ],
                'extras' => [
                    'audience' => [
                        'fr' => 'Débutants complets, profils marketing/design souhaitant comprendre le code web.',
                        'en' => 'Complete beginners, designers, and marketers who want to understand web markup.',
                    ],
                    'teaching_method' => [
                        'fr' => '3 Sprints progressifs + 2 aperçus gratuits + 1 projet Sharpstone.',
                        'en' => '3 progressive Sprints + 2 free preview lessons + 1 Sharpstone project.',
                    ],
                    'faqs' => [
                        'fr' => [
                            ['question' => 'Ce cours est-il vraiment gratuit ?', 'answer' => 'Oui, 100 % gratuit (0 €) sans carte bancaire, pour vous permettre de tester une formation complète sur SHARPEFY Academy.'],
                            ['question' => 'Faut-il déjà savoir coder ?', 'answer' => 'Non, nous partons de zéro avec des exemples HTML5 expliqués ligne par ligne.'],
                        ],
                        'en' => [
                            ['question' => 'Is this course really free?', 'answer' => 'Yes, 100% free (€0) with no credit card required, so you can experience a complete SHARPEFY Academy course.'],
                            ['question' => 'Do I need prior coding experience?', 'answer' => 'No, we start from scratch with line-by-line HTML5 examples.'],
                        ],
                    ],
                ],
            ]
        );

        $program->forceFill([
            'state' => ProgramState::RegistrationOpen,
            'opening_at' => now()->subDay(),
            'content_approved_at' => now()->subDay(),
            'price_cents' => 0,
            'builder_managed' => true,
            'builder_revision' => 1,
        ])->save();

        Plan::updateOrCreate(
            ['program_id' => $program->id, 'price_cents' => 0, 'currency' => 'EUR'],
            [
                'name' => [
                    'fr' => 'Accès Libre · Gratuit (0 €)',
                    'en' => 'Free Access · €0',
                    'ar' => 'وصول مجاني · 0 €',
                ],
                'sessions_per_month' => 6,
                'group_size' => 1,
                'active' => true,
            ]
        );

        if ($teacher) {
            Cohort::updateOrCreate(
                ['program_id' => $program->id, 'name' => 'Cohorte Découverte HTML5 · 2026'],
                [
                    'teacher_id' => $teacher->id,
                    'capacity' => 500,
                    'timezone' => 'Europe/London',
                    'weekdays' => [1, 3],
                    'start_time' => '18:00',
                    'start_date' => now()->addWeek()->toDateString(),
                    'status' => 'planned',
                ]
            );
        }

        $units = [
            [
                'position' => 0,
                'titles' => [
                    'fr' => 'Sprint 1 · Structure & sémantique HTML5',
                    'en' => 'Sprint 1 · HTML5 Structure & Semantics',
                    'ar' => 'الوحدة 1 · بنية HTML5 والوسوم الدلالية',
                ],
                'lessons' => [
                    [
                        'position' => 0,
                        'free_preview' => true,
                        'duration_minutes' => 35,
                        'title' => [
                            'fr' => 'Anatomie d’une page HTML5 & balises sémantiques',
                            'en' => 'Anatomy of an HTML5 Page & Semantic Tags',
                            'ar' => 'تشريح صفحة HTML5 والوسوم الدلالية',
                        ],
                        'body' => <<<'HTML'
<h3>1. Qu’est-ce que le HTML5 ?</h3>
<p>Le <strong>HTML (HyperText Markup Language)</strong> est le squelette de toute page web. Il décrit le sens et la hiérarchie du contenu grâce à des <em>balises</em>.</p>

<pre><code>&lt;!DOCTYPE html&gt;
&lt;html lang="fr"&gt;
&lt;head&gt;
    &lt;meta charset="UTF-8"&gt;
    &lt;title&gt;Ma première page SHARPEFY&lt;/title&gt;
&lt;/head&gt;
&lt;body&gt;
    &lt;header&gt;
        &lt;h1&gt;Bienvenue sur mon studio&lt;/h1&gt;
    &lt;/header&gt;
    &lt;main&gt;
        &lt;section&gt;
            &lt;h2&gt;À propos&lt;/h2&gt;
            &lt;p&gt;J’apprends le HTML5 en construisant de vrais projets.&lt;/p&gt;
        &lt;/section&gt;
    &lt;/main&gt;
    &lt;footer&gt;© 2026 — Mon Portfolio&lt;/footer&gt;
&lt;/body&gt;
&lt;/html&gt;</code></pre>

<h4>À retenir :</h4>
<ul>
    <li><code>&lt;header&gt;</code> : l’en-tête de la page ou d’une section.</li>
    <li><code>&lt;main&gt;</code> : le contenu principal unique de la page.</li>
    <li><code>&lt;section&gt;</code> et <code>&lt;article&gt;</code> : structurent vos blocs de contenu pour les utilisateurs et Google.</li>
</ul>
HTML,
                    ],
                    [
                        'position' => 1,
                        'free_preview' => true,
                        'duration_minutes' => 40,
                        'title' => [
                            'fr' => 'Titres, listes et navigation claire',
                            'en' => 'Headings, Lists & Clean Navigation',
                            'ar' => 'العناوين والقوائم وشريط التنقل',
                        ],
                        'body' => <<<'HTML'
<h3>Hiérarchie des titres (h1 à h6)</h3>
<p>Une page bien structurée ne contient qu’un seul <code>&lt;h1&gt;</code>, suivi de <code>&lt;h2&gt;</code> pour les grandes sections et <code>&lt;h3&gt;</code> pour les sous-parties.</p>

<pre><code>&lt;nav aria-label="Menu principal"&gt;
    &lt;ul&gt;
        &lt;li&gt;&lt;a href="#services"&gt;Services&lt;/a&gt;&lt;/li&gt;
        &lt;li&gt;&lt;a href="#projets"&gt;Projets&lt;/a&gt;&lt;/li&gt;
        &lt;li&gt;&lt;a href="mailto:bonjour@exemple.com"&gt;Contact&lt;/a&gt;&lt;/li&gt;
    &lt;/ul&gt;
&lt;/nav&gt;</code></pre>

<p><strong>Exercice rapide :</strong> créez un menu à 3 liens à l’intérieur d’une balise <code>&lt;nav&gt;</code> et vérifiez que chaque lien pointe vers une section existante.</p>
HTML,
                    ],
                ],
            ],
            [
                'position' => 1,
                'titles' => [
                    'fr' => 'Sprint 2 · Médias, formulaires & accessibilité',
                    'en' => 'Sprint 2 · Media, Forms & Accessibility',
                    'ar' => 'الوحدة 2 · الوسائط والنماذج وسهولة الوصول',
                ],
                'lessons' => [
                    [
                        'position' => 2,
                        'free_preview' => false,
                        'duration_minutes' => 45,
                        'title' => [
                            'fr' => 'Intégrer des images et légendes accessibles',
                            'en' => 'Accessible Images & Captions',
                            'ar' => 'إدراج الصور بشكل سليم ومتوافق مع الوصول',
                        ],
                        'body' => <<<'HTML'
<h3>L’attribut alt est indispensable</h3>
<p>Chaque image informative doit posséder un attribut <code>alt</code> décrivant fidèlement ce qu’elle montre pour les lecteurs d’écran et le référencement.</p>

<pre><code>&lt;figure&gt;
    &lt;img src="atelier-design.jpg" alt="Équipe travaillant sur une maquette web" width="800" height="500"&gt;
    &lt;figcaption&gt;Session de conception en studio.&lt;/figcaption&gt;
&lt;/figure&gt;</code></pre>
HTML,
                    ],
                    [
                        'position' => 3,
                        'free_preview' => false,
                        'duration_minutes' => 50,
                        'title' => [
                            'fr' => 'Construire un formulaire HTML5 avec validation native',
                            'en' => 'Building an HTML5 Form with Native Validation',
                            'ar' => 'إنشاء نموذج HTML5 مع التحقق التلقائي',
                        ],
                        'body' => <<<'HTML'
<h3>Associer chaque champ à un &lt;label&gt;</h3>
<p>Utilisez toujours <code>for</code> et <code>id</code> pour relier l’étiquette au champ, ainsi que <code>type="email"</code> et <code>required</code> pour une validation immédiate dans le navigateur.</p>

<pre><code>&lt;form action="/contact" method="post"&gt;
    &lt;label for="email"&gt;Votre e-mail&lt;/label&gt;
    &lt;input id="email" name="email" type="email" required placeholder="vous@exemple.com"&gt;

    &lt;label for="message"&gt;Votre projet&lt;/label&gt;
    &lt;textarea id="message" name="message" rows="4" required&gt;&lt;/textarea&gt;

    &lt;button type="submit"&gt;Envoyer la demande&lt;/button&gt;
&lt;/form&gt;</code></pre>
HTML,
                    ],
                ],
            ],
            [
                'position' => 2,
                'titles' => [
                    'fr' => 'Sprint 3 · Projet Sharpstone : Page vitrine complète',
                    'en' => 'Sprint 3 · Sharpstone Project: Complete Showcase Page',
                    'ar' => 'الوحدة 3 · المشروع العملي: صفحة تعريفية متكاملة',
                ],
                'lessons' => [
                    [
                        'position' => 4,
                        'free_preview' => false,
                        'duration_minutes' => 55,
                        'title' => [
                            'fr' => 'Assembler la page vitrine d’un studio créatif',
                            'en' => 'Assembling a Creative Studio Landing Page',
                            'ar' => 'تجميع صفحة هبوط كاملة لاستوديو إبداعي',
                        ],
                        'body' => <<<'HTML'
<h3>Mission Sharpstone</h3>
<p>Assemblez tout ce que vous avez vu dans les Sprints 1 et 2 pour créer la page d’accueil complète d’un studio fictif :</p>
<ol>
    <li>Un <code>&lt;header&gt;</code> avec logo et menu <code>&lt;nav&gt;</code> (3 liens).</li>
    <li>Une section héros avec un <code>&lt;h1&gt;</code> clair et un bouton d’action.</li>
    <li>Une grille de 3 services dans des <code>&lt;article&gt;</code>.</li>
    <li>Un formulaire de contact accessible avec validation HTML5.</li>
    <li>Un <code>&lt;footer&gt;</code> avec les mentions légales.</li>
</ol>
HTML,
                    ],
                    [
                        'position' => 5,
                        'free_preview' => false,
                        'duration_minutes' => 45,
                        'title' => [
                            'fr' => 'Checklist qualité W3C, SEO & publication Sharpfolio',
                            'en' => 'W3C Quality Checklist, SEO & Sharpfolio Delivery',
                            'ar' => 'مراجعة الجودة النهائية ونشر المشروع',
                        ],
                        'body' => <<<'HTML'
<h3>Vérification avant livraison</h3>
<ul>
    <li>Un seul <code>&lt;h1&gt;</code> par page et hiérarchie logique des titres.</li>
    <li>Toutes les balises ouvertes sont correctement fermées.</li>
    <li>Chaque image possède un texte <code>alt</code> pertinent.</li>
    <li>Chaque champ de formulaire est lié à un <code>&lt;label&gt;</code>.</li>
    <li>Votre balise <code>&lt;title&gt;</code> et <code>&lt;meta name="description"&gt;</code> sont remplies.</li>
</ul>
<p>Félicitations ! Vous avez complété votre premier parcours gratuit HTML5 sur <strong>SHARPEFY Academy</strong>.</p>
HTML,
                    ],
                ],
            ],
        ];

        $lessonCounter = 0;
        foreach ($units as $uData) {
            $unit = CourseUnit::updateOrCreate(
                ['program_id' => $program->id, 'position' => $uData['position']],
                ['titles' => $uData['titles']]
            );

            foreach ($uData['lessons'] as $lData) {
                $lessonCounter++;
                $lesson = Lesson::updateOrCreate(
                    ['program_id' => $program->id, 'position' => $lData['position']],
                    [
                        'unit' => $uData['position'] + 1,
                        'course_unit_id' => $unit->id,
                        'title' => $lData['title'],
                        'kind' => 'text',
                        'body' => $lData['body'],
                        'duration_minutes' => $lData['duration_minutes'],
                        'free_preview' => $lData['free_preview'],
                    ]
                );
                $lesson->forceFill(['status' => 'published'])->save();
            }
        }
    }
}
