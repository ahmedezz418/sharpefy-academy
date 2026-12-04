<?php

use App\Services\BackupService;
use App\Services\OperationsHealth;
use App\Services\PrivacyService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('afiidah:explain-hot-queries', function () {
    if (config('database.default') !== 'mysql') {
        $this->error('EXPLAIN requires MySQL');

        return 1;
    }
    $queries = [
        'programs' => ['SELECT id FROM programs WHERE state = ? ORDER BY id DESC LIMIT 20', ['registration_open']],
        'payments' => ['SELECT id FROM payments WHERE status = ? ORDER BY id DESC LIMIT 20', ['processing']],
        'seats' => ['SELECT COUNT(*) FROM enrollments WHERE cohort_id = ? AND status IN (?, ?)', [1, 'pending', 'active']],
        'billing' => ['SELECT id FROM invoices WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT 20', [1, 'open']],
    ];
    foreach ($queries as $label => [$sql, $bindings]) {
        $this->line($label.': '.json_encode(DB::select('EXPLAIN '.$sql, $bindings), JSON_THROW_ON_ERROR));
    }

    return 0;
});

Artisan::command('afiidah:health', function () {
    $problems = app(OperationsHealth::class)->problems();
    if ($problems) {
        Log::error('operations.unhealthy', ['checks' => $problems]);
        $this->error(implode(', ', $problems));

        return 1;
    }
    $this->info('Operational health OK');

    return 0;
});

Artisan::command('afiidah:backup', function () {
    $this->info('Backup created: '.app(BackupService::class)->create());
});
Artisan::command('afiidah:restore-backup {archive} {target}', function () {
    app(BackupService::class)->restore($this->argument('archive'), $this->argument('target'));
    $this->info('Checksums verified; files restored. SQL import is a separate operator step.');
});
Schedule::command('afiidah:backup')->dailyAt('02:10')->withoutOverlapping()->when(fn () => config('operations.backups_enabled'));
Artisan::command('afiidah:heartbeat', function () {
    Cache::put('operations.scheduler_heartbeat', now()->timestamp, now()->addDay());
});
Schedule::command('afiidah:heartbeat')->everyMinute();
Schedule::command('academy:tick')->everyMinute()->withoutOverlapping();

// On the 20th, invoice every active subscription for the coming month (masterplan §1.2: manual monthly payment).
Schedule::command('afiidah:bill-subscriptions')->monthlyOn(20, '06:00');

Schedule::command('afiidah:session-reminders')->everyFiveMinutes()->withoutOverlapping();
Artisan::command('afiidah:purge-exports', function () {
    $this->info(app(PrivacyService::class)->purgeExpired().' expired exports removed');
});
Schedule::command('afiidah:purge-exports')->hourly()->withoutOverlapping();

// Shared hosting: one schedule:run cron drains the database queue in bounded batches.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command('afiidah:academic-warnings', function () { $this->info('Warnings created: '.app(\App\Services\AcademicWarnings::class)->scan()); });
\Illuminate\Support\Facades\Schedule::command('afiidah:academic-warnings')->dailyAt('06:00')->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command('afiidah:grade-expired-exams', function () {
    \App\Models\ExamSitting::whereNull('exam_attempt_id')->where('expires_at','<=',now())->whereHas('student',fn($q)=>$q->where('status','approved'))->chunkById(100,function($rows){
        foreach($rows as $s){$exam=\App\Models\Exam::find($s->exam_id);$student=\App\Models\User::find($s->student_id);
            if($exam?->status==='open' && app(\App\Services\LearningAccess::class)->seats($student)->where('cohort_id',$exam->cohort_id)->exists()) app(\App\Services\ExamService::class)->submit($exam,$student,[],$s->id);
        }
    });
});
\Illuminate\Support\Facades\Schedule::command('afiidah:grade-expired-exams')->everyMinute()->withoutOverlapping();
