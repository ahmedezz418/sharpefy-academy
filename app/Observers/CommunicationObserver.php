<?php

namespace App\Observers;

use App\Enums\PaymentStatus;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\CommunicationService;
use Illuminate\Support\Str;

class CommunicationObserver
{
    public function created($model): void
    {
        $s = app(CommunicationService::class);
        if ($model instanceof Invoice) {
            $s->send(User::findOrFail($model->user_id), 'invoice_due', '/billing/'.$model->id, 'invoice:'.$model->id);
        }
        if ($model instanceof Enrollment && $model->status === 'pending') {
            $s->send(User::findOrFail($model->student_id), 'seat_held', '/programs', 'seat:'.$model->id);
        }
    }

    public function updated($model): void
    {
        if (! $model->wasChanged('status')) {
            return;
        }
        $s = app(CommunicationService::class);
        if ($model instanceof User && in_array($model->status, ['approved', 'rejected'], true)) {
            $s->send($model, $model->status, '/dashboard', 'approval:'.$model->id.':'.Str::uuid());
        }
        if ($model instanceof Payment && $model->status === PaymentStatus::Confirmed) {
            $s->send(User::findOrFail($model->invoice->user_id), 'payment_received', '/billing/'.$model->invoice_id, 'payment:'.$model->id);
        }
        if ($model instanceof Enrollment && $model->status === 'pending') {
            $s->send(User::findOrFail($model->student_id), 'seat_held', '/programs', 'seat:'.$model->id);
        }
    }
}
