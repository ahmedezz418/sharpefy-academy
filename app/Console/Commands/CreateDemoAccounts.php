<?php

namespace App\Console\Commands;

use App\Models\{User, Program, Department, Lesson};
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateDemoAccounts extends Command
{
    protected $signature = 'afiidah:demo-accounts';
    protected $description = 'Create local-only demo users and membership course examples without overwriting accounts.';

    public function handle(): int
    {
        if (! app()->environment('local')) { $this->error('Local environments only.'); return self::FAILURE; }
        $path = storage_path('app/private/demo-accounts.json');
        if (is_file($path)) { $this->info('Existing demo credentials retained: '.$path); return self::SUCCESS; }
        foreach (['admin', 'student', 'teacher'] as $role) {
            if (User::where('email', $role.'.demo@afiidah.test')->exists()) {
                $this->error('Existing account found. No passwords or users were changed.'); return self::FAILURE;
            }
        }
        $this->callSilent('db:seed', ['--class' => \Database\Seeders\RoleSeeder::class]);
        $this->callSilent('db:seed', ['--class' => \Database\Seeders\DepartmentSeeder::class]);
        $credentials = [];
        \Illuminate\Support\Facades\DB::transaction(function () use (&$credentials) {
            foreach (['admin' => 'مدير تجريبي', 'student' => 'طالب تجريبي', 'teacher' => 'مدرّس تجريبي'] as $role => $name) {
                $password = Str::random(24);
                $user = User::create(['name' => $name, 'email' => $role.'.demo@afiidah.test', 'password' => $password, 'locale' => 'ar', 'timezone' => 'Africa/Cairo']);
                $user->forceFill(['status' => 'approved', 'email_verified_at' => now()])->save();
                $user->assignRole($role);
                $codes = [];
                if ($role !== 'student') {
                    $codes = collect(range(1, 8))->map(fn () => Str::random(10).'-'.Str::random(10))->all();
                    $user->forceFill(['two_factor_secret' => encrypt(app(\Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider::class)->generateSecretKey()),
                        'two_factor_recovery_codes' => encrypt(json_encode($codes)), 'two_factor_confirmed_at' => now()])->save();
                }
                $credentials[$role] = ['email' => $user->email, 'password' => $password, 'recovery_codes' => $codes];
            }
            $teacher = User::where('email', 'teacher.demo@afiidah.test')->firstOrFail();
            foreach ([1 => 'القرآن الكريم', 2 => 'اللغة العربية', 3 => 'المعارف الإسلامية'] as $tier => $title) {
                $program = Program::create(['code' => 'MEM-DEMO-'.$tier, 'slug' => 'membership-demo-'.$tier, 'department_id' => Department::first()->id,
                    'title' => ['ar' => $title.' — دورة تجريبية', 'en' => 'Demo course '.$tier, 'fr' => 'Cours de démonstration '.$tier],
                    'summary' => ['ar' => 'محتوى تجريبي لاختبار فتح الدورات بالباقات.', 'en' => 'Demo membership course content.', 'fr' => 'Contenu de démonstration.'],
                    'sessions_count' => 4, 'minutes_per_session' => 45, 'weeks' => 4]);
                $program->forceFill(['state' => 'registration_open', 'membership_tier' => $tier])->save();
                $program->cohorts()->create(['name' => 'حلقة تجريبية '.$tier, 'teacher_id' => $teacher->id, 'capacity' => 6, 'timezone' => 'Africa/Cairo', 'weekdays' => [1], 'start_time' => '18:00', 'start_date' => now()->addDays(2)->toDateString()]);
                $lesson = Lesson::create(['program_id' => $program->id, 'position' => 1, 'title' => ['ar' => 'درس تجريبي', 'en' => 'Demo lesson', 'fr' => 'Leçon de démonstration'], 'kind' => 'text', 'body' => '<p>هذا محتوى تجريبي لاختبار الوصول بالدفع والاشتراك.</p>']);
                $lesson->forceFill(['status' => 'published'])->save();
            }
        });
        if (! is_dir(dirname($path))) mkdir(dirname($path), 0700, true);
        file_put_contents($path, json_encode($credentials, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        chmod($path, 0600);
        $this->info('Demo users created. Private credentials: '.$path);
        return self::SUCCESS;
    }
}
