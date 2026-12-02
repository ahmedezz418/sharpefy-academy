<?php

use App\Models\Cohort;
use App\Models\Invoice;
use App\Models\User;
use App\Payments\GatewayEvent;
use App\Services\EnrollmentService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require __DIR__.'/safety.php';
concurrencySafety();
config(['payments.gateways.fake.enabled' => true, 'communication.channels.mail.enabled' => false, 'payments.gateways.bank_transfer.enabled' => true,
    'payments.gateways.bank_transfer.iban' => 'TEST-IBAN', 'payments.gateways.bank_transfer.account_name' => 'Test fixture']);
[$script, $dir, $role] = $argv;
$task = json_decode(file_get_contents($dir.'/task.json'), true, flags: JSON_THROW_ON_ERROR);
try {
    if ($role === 'leader') {
        $held = false;
        DB::listen(function ($query) use ($dir, $task, &$held) {
            $matches = $task['action'] === 'event'
                ? str_starts_with($query->sql, 'insert into '.chr(96).'webhook_events'.chr(96))
                : (str_contains($query->sql, 'from '.chr(96).$task['lock_table'].chr(96)) && str_contains($query->sql, 'for update'));
            if ($held || ! $matches) {
                return;
            }
            $held = true;
            file_put_contents($dir.'/locked', '1');
            $until = microtime(true) + 10;
            while (! file_exists($dir.'/release')) {
                if (microtime(true) > $until) {
                    throw new RuntimeException('Barrier timeout');
                }
                usleep(10000);
            }
        });
    }
    file_put_contents($dir.'/'.$role.'.started', '1');
    $args = $task[$role];
    $result = match ($task['action']) {
        'seat' => app(EnrollmentService::class)->enroll(Cohort::findOrFail($args['cohort']), User::findOrFail($args['user']))->status,
        'payment' => app(PaymentService::class)->start(Invoice::findOrFail($args['invoice']), $args['gateway'] ?? 'fake', ['success' => 'http://localhost/s', 'cancel' => 'http://localhost/c', 'webhook' => 'http://localhost/w'])->id,
        'coupon' => app(InvoiceService::class)->applyCoupon(Invoice::findOrFail($args['invoice']), 'ONEUSE', User::findOrFail($args['user']))->id,
        'event' => app(PaymentService::class)->handleEvent('fake', new GatewayEvent('race-event', 'confirmed', $args['payment'], $args['amount'], 'fake_'.$args['payment'])),
    };
    file_put_contents($dir.'/'.$role.'.done', json_encode(['ok' => $result], JSON_THROW_ON_ERROR));
} catch (ValidationException $e) {
    if (DB::transactionLevel()) {
        DB::rollBack();
    }
    file_put_contents($dir.'/'.$role.'.done', json_encode(['validation' => array_keys($e->errors())]));
} catch (Throwable $e) {
    file_put_contents($dir.'/'.$role.'.done', json_encode(['error' => get_class($e), 'detail' => $e->getMessage()]));
    exit(1);
}
