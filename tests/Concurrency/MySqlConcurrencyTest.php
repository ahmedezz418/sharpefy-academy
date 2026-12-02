<?php

namespace Tests\Concurrency;

use App\Enums\ProgramState;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Program;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\PaymentService;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MySqlConcurrencyTest extends TestCase
{
    private $cohort;

    private $students;

    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__.'/safety.php';
        concurrencySafety();
        Artisan::call('migrate:fresh', ['--force' => true]);
        $this->seed([RoleSeeder::class, DepartmentSeeder::class]);
        config(['payments.gateways.fake.enabled' => true, 'communication.channels.mail.enabled' => false]);
        $this->students = collect([1, 2])->map(function () {
            $user = User::factory()->create();
            $user->forceFill(['status' => 'approved'])->save();
            $user->assignRole('student');

            return $user;
        });
        $program = Program::create(['code' => 'RACE', 'slug' => 'race', 'department_id' => Department::first()->id,
            'title' => ['ar' => 'اختبار'], 'sessions_count' => 2, 'minutes_per_session' => 30, 'weeks' => 2]);
        $program->forceFill(['state' => ProgramState::RegistrationOpen])->save();
        $plan = $program->plans()->create(['name' => ['ar' => 'اختبار'], 'price_cents' => 1000, 'sessions_per_month' => 4, 'group_size' => 2]);
        $this->cohort = $program->cohorts()->create(['name' => 'Test', 'capacity' => 1, 'timezone' => 'UTC', 'weekdays' => [1],
            'start_time' => '18:00', 'start_date' => now()->addWeek()->toDateString(), 'plan_id' => $plan->id]);
    }

    private function race(string $action, string $lockTable, int $lockId, array $leaderArgs, array $followerArgs): array
    {
        $dir = storage_path('framework/testing/concurrency/'.Str::uuid());
        mkdir($dir, 0700, true);
        file_put_contents($dir.'/task.json', json_encode(['action' => $action, 'lock_table' => $lockTable, 'lock_id' => $lockId,
            'leader' => $leaderArgs, 'follower' => $followerArgs]));
        $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'afiidah_007_concurrency_test', 'DB_HOST' => '127.0.0.1', 'DB_URL' => '',
            'DB_USERNAME' => config('database.connections.mysql.username'), 'DB_PASSWORD' => config('database.connections.mysql.password'),
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array', 'AFIIDAH_MYSQL_TESTS' => '1'];
        $leader = new Process([PHP_BINARY, __DIR__.'/worker.php', $dir, 'leader'], base_path(), $env, timeout: 15);
        $follower = new Process([PHP_BINARY, __DIR__.'/worker.php', $dir, 'follower'], base_path(), $env, timeout: 15);
        try {
            $leader->start();
            $this->until(fn () => file_exists($dir.'/locked'));
            $follower->start();
            $this->until(fn () => file_exists($dir.'/follower.started'));
            usleep(300000);
            $this->assertTrue($follower->isRunning(), 'Second connection must wait for the held row lock');
            $this->assertFileDoesNotExist($dir.'/follower.done');
            file_put_contents($dir.'/release', '1');
            $leader->wait();
            $follower->wait();
            $this->assertSame(0, $leader->getExitCode(), $leader->getErrorOutput().@file_get_contents($dir.'/leader.done'));
            $this->assertSame(0, $follower->getExitCode(), $follower->getErrorOutput().@file_get_contents($dir.'/follower.done'));

            return [json_decode(file_get_contents($dir.'/leader.done'), true), json_decode(file_get_contents($dir.'/follower.done'), true)];
        } finally {
            $leader->stop();
            $follower->stop();
            foreach (glob($dir.'/*') as $file) {
                unlink($file);
            }
            rmdir($dir);
        }
    }

    private function until(callable $condition): void
    {
        $until = microtime(true) + 10;
        while (! $condition()) {
            if (microtime(true) > $until) {
                $this->fail('Concurrency barrier timed out');
            }
            usleep(10000);
        }
    }

    private function invoice(User $student): Invoice
    {
        app(EnrollmentService::class)->enroll($this->cohort, $student);

        return Invoice::where('student_id', $student->id)->firstOrFail();
    }

    public function test_two_connections_cannot_take_the_last_seat(): void
    {
        $results = $this->race('seat', 'cohorts', $this->cohort->id,
            ['cohort' => $this->cohort->id, 'user' => $this->students[0]->id], ['cohort' => $this->cohort->id, 'user' => $this->students[1]->id]);
        $this->assertSame(['pending', 'waitlisted'], array_column($results, 'ok'));
        $this->assertSame(1, $this->cohort->fresh()->seatsTaken());
        $this->assertSame(1, Invoice::count());
    }

    public function test_two_connections_resume_one_payment_attempt(): void
    {
        $invoice = $this->invoice($this->students[0]);
        $args = ['invoice' => $invoice->id];
        $results = $this->race('payment', 'invoices', $invoice->id, $args, $args);
        $this->assertSame($results[0]['ok'], $results[1]['ok']);
        $this->assertSame(1, Payment::count());
    }

    public function test_two_connections_cannot_open_different_gateways_on_one_invoice(): void
    {
        $invoice = $this->invoice($this->students[0]);
        $results = $this->race('payment', 'invoices', $invoice->id, ['invoice' => $invoice->id, 'gateway' => 'fake'], ['invoice' => $invoice->id, 'gateway' => 'bank_transfer']);
        $this->assertArrayHasKey('ok', $results[0]);
        $this->assertArrayHasKey('validation', $results[1]);
        $this->assertSame(1, Payment::count());
    }

    public function test_two_connections_consume_a_coupon_once(): void
    {
        $this->cohort->update(['capacity' => 2]);
        $invoices = $this->students->map(fn ($s) => $this->invoice($s));
        $coupon = Coupon::create(['code' => 'ONEUSE', 'kind' => 'discount', 'percent_off' => 50, 'max_redemptions' => 1]);
        $results = $this->race('coupon', 'coupons', $coupon->id,
            ['invoice' => $invoices[0]->id, 'user' => $this->students[0]->id], ['invoice' => $invoices[1]->id, 'user' => $this->students[1]->id]);
        $this->assertArrayHasKey('ok', $results[0]);
        $this->assertArrayHasKey('validation', $results[1]);
        $this->assertSame(1, $coupon->fresh()->redeemed_count);
        $this->assertSame(1, Invoice::where('coupon_id', $coupon->id)->count());
    }

    public function test_concurrent_webhook_replays_apply_once(): void
    {
        $invoice = $this->invoice($this->students[0]);
        $p = app(PaymentService::class)->start($invoice, 'fake', ['success' => 'http://localhost/s', 'cancel' => 'http://localhost/c', 'webhook' => 'http://localhost/w']);
        $args = ['payment' => $p->id, 'amount' => $p->amount_cents];
        $results = $this->race('event', 'payments', $p->id, $args, $args);
        $this->assertSame(['processed', 'duplicate'], array_column($results, 'ok'));
        $this->assertSame(1, DB::table('webhook_events')->count());
        $this->assertSame(1, DB::table('subscriptions')->count());
        $this->assertSame('paid', $invoice->fresh()->status);
    }
}
