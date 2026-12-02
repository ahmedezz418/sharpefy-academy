<?php

namespace Database\Seeders;

use App\Enums\ProgramState;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\{Category, ContentPage, CourseReview, Department, Enrollment, HomeSection, InstructorProfile, Program, User};
use App\Services\{CourseCommunity, EnrollmentService, InstructorProfiles, SiteEditor};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Local development fixtures for Sharpefy Academy. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->isLocal(), 403, 'DemoSeeder is for local development only.');

        DB::transaction(fn () => $this->fixtures());
    }

    private function fixtures(): void
    {
        $this->call([RoleSeeder::class, DepartmentSeeder::class, FormSeeder::class]);
        $password = Str::password(14, symbols: false);
        $created = 0;

        $make = function (array $key, string $name, string $role, array $extra = [], string $status = 'approved') use ($password, &$created) {
            $user = User::firstOrCreate($key, ['name' => $name, 'password' => $password, 'locale' => 'en'] + $extra);
            if ($user->wasRecentlyCreated) {
                $created++;
                $user->forceFill(['status' => $status, 'approved_at' => $status === 'approved' ? now() : null, 'email_verified_at' => now()])->save();
                $user->syncRoles([$role]);
            }

            return $user;
        };

        $admin = $make(['email' => 'admin@sharpefy.com'], 'Sharpefy Admin', Role::SuperAdmin->value);
        $teacher = $make(['email' => 'instructor@sharpefy.com'], 'Dr. Emily Roberts', Role::Teacher->value);
        $student = $make(['email' => 'learner@sharpefy.com'], 'Sarah Jenkins', Role::Student->value);

        $sampleCourses = [
            [
                'code' => 'SHP-FS-101',
                'slug' => 'ai-full-stack-engineering',
                'dept' => 'software-engineering',
                'title' => $this->text('هندسة البرمجيات والذكاء الاصطناعي المتكامل', 'AI & Full-Stack Engineering Mastery', 'Maîtrise Ingénierie IA & Full-Stack'),
                'summary' => $this->text('ابنِ تطبيقات ويب وأنظمة ذكاء اصطناعي جاهزة للإنتاج في 12 أسبوعاً.', 'Build production-grade web apps and applied AI systems in 12 weeks.', 'Créez des applications web et systèmes IA prêts pour la production en 12 semaines.'),
                'description' => $this->text('مسار عملي مكثف يجمع بين هندسة الواجهات والخوادم وتكامل نماذج الذكاء الاصطناعي مع مراجعات أسبوعية ومشروع تخرج معتمد.', 'An intensive UK-accredited cohort combining modern full-stack architecture, API engineering, and applied AI with weekly mentor code reviews.', 'Une cohorte accréditée UK combinant architecture full-stack moderne, APIs et IA appliquée avec revues de code hebdomadaires.'),
            ],
            [
                'code' => 'SHP-AI-201',
                'slug' => 'applied-data-science-ai',
                'dept' => 'ai-data-science',
                'title' => $this->text('علوم البيانات وتعلم الآلة التطبيقي', 'Applied Data Science & Machine Learning', 'Data Science & Machine Learning Appliqué'),
                'summary' => $this->text('أتقن تحليل البيانات وبناء نماذج التنبؤ باستخدام Python وأحدث أدوات الذكاء الاصطناعي.', 'Master Python analytics, predictive modeling, and modern AI pipelines.', 'Maîtrisez Python, la modélisation prédictive et les pipelines IA modernes.'),
                'description' => $this->text('برنامج تطبيقي من الصفر حتى نشر النماذج الذكية، يشمل مشاريع حقيقية وتوجيه مباشر من خبراء البيانات.', 'Hands-on program from data foundations to deploying ML models in production with direct feedback from senior data scientists.', 'Programme pratique des fondamentaux data jusqu’au déploiement de modèles ML en production.'),
            ],
            [
                'code' => 'SHP-UX-105',
                'slug' => 'product-design-systems-ux',
                'dept' => 'product-design',
                'title' => $this->text('أنظمة التصميم وتجربة المستخدم الاحترافية', 'Product Design Systems & Modern UX', 'Design Systems & UX Produit Moderne'),
                'summary' => $this->text('صمّم منتجات رقمية عالمية وأنظمة تصميم متكاملة باستخدام Figma.', 'Craft world-class digital products and scalable design systems in Figma.', 'Concevez des produits numériques et des design systems évolutifs sur Figma.'),
                'description' => $this->text('تعلم البحث التصميمي وبناء مكتبات المكونات والنماذج التفاعلية مع نقد تصميمي مباشر لبناء معرض أعمال قوي.', 'Learn UX research, design tokens, interactive prototyping, and live design critiques to graduate with a standout portfolio.', 'Apprenez la recherche UX, les design tokens et le prototypage interactif avec critiques en direct.'),
            ],
        ];

        $categories = Category::orderBy('position')->pluck('id')->all();
        $programs = [];
        $community = app(CourseCommunity::class);

        foreach ($sampleCourses as $i => $c) {
            $dept = Department::where('slug', $c['dept'])->first();
            $cat = $dept ? Category::where('department_id', $dept->id)->first() : null;
            if (! $dept || ! $cat) continue;

            $program = Program::firstOrCreate(
                ['code' => $c['code']],
                [
                    'slug' => $c['slug'],
                    'department_id' => $dept->id,
                    'category_id' => $cat->id,
                    'title' => $c['title'],
                    'summary' => $c['summary'],
                    'description' => $c['description'],
                    'sessions_count' => 12,
                    'minutes_per_session' => 90,
                    'weeks' => 12,
                ]
            );
            if ($program->wasRecentlyCreated) {
                $program->refresh();
                foreach ([ProgramState::InReview, ProgramState::Approved, ProgramState::RegistrationOpen] as $state) {
                    $program->transitionTo($state);
                }
            }
            $programs[] = $program->id;

            $cohort = $program->cohorts()->firstOrCreate(
                ['name' => 'Cohort '.($i + 1).' — 2026'],
                ['teacher_id' => $teacher->id, 'capacity' => 25, 'timezone' => 'Europe/London', 'weekdays' => [2, 4], 'start_time' => '18:00', 'start_date' => now()->addWeeks(2)->toDateString()]
            );

            if (! Enrollment::where('cohort_id', $cohort->id)->where('student_id', $student->id)->exists()) {
                app(EnrollmentService::class)->enroll($cohort, $student, $admin, asAdmin: true);
            }
        }

        $profiles = new InstructorProfiles;
        if (! InstructorProfile::where('user_id', $teacher->id)->exists()) {
            $profile = new InstructorProfile([
                'user_id' => $teacher->id,
                'slug' => 'dr-emily-roberts',
                'display_name' => 'Dr. Emily Roberts',
                'headline' => $this->text('خبيرة علوم البيانات والذكاء الاصطناعي', 'Lead AI & Data Science Instructor', 'Formatrice Principale IA & Data Science'),
                'bio' => $this->text('أكثر من 12 عاماً في بناء الأنظمة الذكية وتدريب المهندسين حول العالم.', 'Over 12 years architecting production AI systems and mentoring engineers globally.', 'Plus de 12 ans d’expérience en architecture IA et mentorat international.'),
                'specialties' => array_slice($categories, 0, 3),
                'languages' => ['en', 'ar', 'fr'],
            ]);
            $profile->city = 'london';
            $profile->country = 'GB';
            $profile->lat = 51.5072;
            $profile->lng = -0.1276;
            $profile->public_consent = true;
            $profile->consented_at = now();
            $profile->save();
            $profiles->moderate($admin, $profile, 'approve');
        }

        if ($created) {
            $this->command?->info("Created {$created} Sharpefy demo accounts. Password: {$password}");
        }
    }

    private function text(string $ar, string $en, string $fr): array
    {
        return compact('ar', 'en', 'fr');
    }
}
