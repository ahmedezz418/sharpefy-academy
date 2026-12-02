<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Enums\ProgramState;
use App\Models\{User, Category, Department, Program, HomeSection, InstructorProfile, CourseReview, ContentPage, Enrollment};
use App\Services\{EnrollmentService, InstructorProfiles, CourseCommunity, SiteEditor};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Local development accounts only. The password is random and printed once. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->isLocal(), 403, 'DemoSeeder is for local development only.');

        DB::transaction(fn () => $this->fixtures());
    }

    private function fixtures(): void
    {
        $this->call(RoleSeeder::class);
        $sort = 0;
        foreach (DepartmentSeeder::DEPARTMENTS as $ar => [$slug, $en, $fr]) {
            Department::firstOrCreate(['slug' => $slug], ['name' => compact('ar', 'en', 'fr'), 'sort' => ++$sort]);
        }
        $password = Str::password(14, symbols: false);
        $created = 0;

        $make = function (array $key, string $name, string $role, array $extra = [], string $status = 'approved') use ($password, &$created) {
            $user = User::firstOrCreate($key, ['name' => $name, 'password' => $password, 'locale' => 'ar'] + $extra);
            if ($user->wasRecentlyCreated) {
                $created++;
                $user->forceFill(['status' => $status, 'approved_at' => $status === 'approved' ? now() : null])->save();
                $user->syncRoles([$role]);
            }

            return $user;
        };

        $admin = $make(['email' => 'super@afiidah.test'], 'Super Admin', Role::SuperAdmin->value);
        $make(['email' => 'admin@afiidah.test'], 'Admin', Role::Admin->value);
        $teacher = $make(['email' => 'teacher@afiidah.test'], 'Teacher', Role::Teacher->value);
        $pendingTeacher = $make(['email' => 'teacher.pending@afiidah.test'], 'DEMO pending profile teacher', Role::Teacher->value);
        $student = $make(['email' => 'student@afiidah.test'], 'Student', Role::Student->value);
        $guardian = $make(['email' => 'guardian@afiidah.test'], 'Guardian', Role::Guardian->value);
        $make(['username' => 'child.demo'], 'Child Demo', Role::Student->value, ['age_group' => '8-10', 'guardian_id' => $guardian->id]);
        $make(['email' => 'pending@afiidah.test'], 'Pending Student', Role::Student->value, [], UserStatus::Pending->value);

        $categories = [];
        $programs = [];
        $community = app(CourseCommunity::class);
        foreach (Department::orderBy('sort')->limit(3)->get() as $i => $department) {
            $n = $i + 1;
            $category = Category::firstOrCreate(['slug' => 'demo-category-'.$n], ['name' => $this->text('تصنيف تجريبي '.$n, 'DEMO category '.$n, 'Catégorie DÉMO '.$n), 'active' => true, 'show_on_home' => true, 'position' => $n]);
            $categories[] = $category->id;
            $program = Program::firstOrCreate(['code' => 'DEMO-011-'.$n], ['slug' => 'demo-course-'.$n, 'department_id' => $department->id, 'category_id' => $category->id,
                'title' => $this->text('دورة تجريبية '.$n, 'DEMO course '.$n, 'Cours DÉMO '.$n),
                'summary' => $this->text('بيانات تجريبية محلية فقط.', 'Local demo fixture only.', 'Données de démonstration locales uniquement.'),
                'description' => $this->text('هذه بيانات تجريبية وليست محتوى العميل.', 'Demo fixture; client copy is not supplied.', 'Démonstration ; le texte du client reste à fournir.'),
                'sessions_count' => 2, 'minutes_per_session' => 45, 'weeks' => 2]);
            if ($program->wasRecentlyCreated) {
                $program->refresh(); // Load the database's draft default before using the state machine.
                foreach ([ProgramState::InReview, ProgramState::Approved, ProgramState::RegistrationOpen] as $state) $program->transitionTo($state);
            }
            $programs[] = $program->id;
            $cohort = $program->cohorts()->firstOrCreate(['name' => 'DEMO circle '.$n], ['teacher_id' => $teacher->id, 'capacity' => 10, 'timezone' => 'UTC', 'weekdays' => [1], 'start_time' => '18:00', 'start_date' => now()->addWeek()->toDateString()]);
            if (! Enrollment::where('cohort_id', $cohort->id)->where('student_id', $student->id)->exists()) app(EnrollmentService::class)->enroll($cohort, $student, $admin, asAdmin: true);
            if (! CourseReview::where('program_id', $program->id)->where('student_id', $student->id)->exists()) {
                $review = $community->review($student, $program, ['rating' => $n === 2 ? 4 : 5, 'body' => 'DEMO / تجريبي / DÉMO: local review fixture '.$n]);
                if ($n < 3) $community->moderate($admin, $review, 'approved');
            }
            if ($n === 1) $community->save($student, $program, true);
        }

        // Curated bundled city only: never resolve a real geocoding provider from local configuration.
        $profiles = new InstructorProfiles;
        foreach ([$teacher, $pendingTeacher] as $i => $account) {
            if (InstructorProfile::where('user_id', $account->id)->exists()) continue;
            $profile = new InstructorProfile(['user_id' => $account->id, 'slug' => $i === 0 ? 'demo-teacher' : 'demo-pending-teacher', 'display_name' => 'DEMO Teacher '.($i + 1),
                'headline' => $this->text('ملف معلم تجريبي', 'DEMO teacher profile', 'Profil enseignant DÉMO'),
                'bio' => $this->text('بيانات تجريبية محلية وليست سيرة حقيقية.', 'Local fixture, not a real biography.', 'Démonstration locale, aucune biographie réelle.'), 'specialties' => $categories, 'languages' => ['ar', 'en', 'fr']]);
            $city = app(\App\Geocoding\BundledGeocoder::class)->city('cairo');
            $profile->city = $city['id']; $profile->country = $city['country']; $profile->lat = $city['lat']; $profile->lng = $city['lng'];
            $profile->public_consent = true; $profile->consented_at = now(); $profile->save();
            if ($i === 0) $profiles->moderate($admin, $profile, 'approve');
        }

        $editor = app(SiteEditor::class);
        if (! HomeSection::exists()) {
            $sections = [];
            foreach (SiteEditor::KINDS as $kind) {
                $selection = match ($kind) { 'categories' => $categories, 'featured_courses' => $programs, 'featured_instructors' => InstructorProfile::publiclyVisible()->where('user_id', $teacher->id)->pluck('id')->all(), default => [] };
                $sections[] = ['kind' => $kind, 'enabled' => true, 'copy_approved' => false, 'selection' => $selection,
                    'content' => collect($this->text('قسم تجريبي: '.$kind, 'DEMO section: '.$kind, 'Section DÉMO : '.$kind))->map(fn ($title) => ['title' => $title])->all()];
            }
            $editor->home($admin, $sections);
        }
        if (! ContentPage::where('slug', 'about')->exists()) {
            $page = $editor->draft($admin, 'about', ['titles' => $this->text('صفحة تجريبية', 'DEMO page', 'Page DÉMO'), 'bodies' => $this->text('هذه صفحة تجريبية محلية. نص العميل مطلوب قبل النشر الفعلي.', 'Local demo page. Client copy is required before actual publication.', 'Page de démonstration locale. Le texte du client est requis avant publication réelle.')]);
            $editor->publish($admin, $page, false);
        }
        if ($created) $this->command?->info("Password for {$created} newly created demo accounts: {$password}");
        else $this->command?->info('Demo fixtures already exist; account passwords preserved.');
    }

    private function text(string $ar, string $en, string $fr): array
    {
        return compact('ar', 'en', 'fr');
    }
}
