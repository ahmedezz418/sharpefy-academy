<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Payments\GatewayEvent;
use App\Payments\PaymentException;
use App\Payments\PaymentManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The only place a payment changes state.
 *
 * Success is decided by a verified gateway message or by an admin confirming a bank transfer.
 * It is never decided by the customer's browser coming back from the gateway.
 */
class PaymentService
{
    public function __construct(private PaymentManager $gateways) {}

    /**
     * Starts (or resumes) a payment attempt for an open invoice.
     *
     * @param  array{success: string, cancel: string, webhook: string}  $urls
     *
     * @throws ValidationException
     */
    public function start(Invoice $invoice, string $gatewayKey, array $urls): Payment
    {
        $this->guard($invoice->status !== 'open', 'invoice_not_open');
        $this->guard($invoice->amount_cents < 1, 'nothing_to_pay');
        $gateway = $this->gateways->get($gatewayKey);
        $this->guard(! $gateway->isAvailable(), 'gateway_unavailable');

        $payment = DB::transaction(function () use ($invoice, $gateway, $gatewayKey, $urls) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->guard($invoice->status !== 'open', 'invoice_not_open');
            $this->guard($invoice->amount_cents < 1, 'nothing_to_pay');

            // A second click, or a reload, resumes the same attempt instead of starting another.
            $existing = $invoice->payments()->where('status', PaymentStatus::Processing->value)->first();
            if ($existing) {
                $this->guard($existing->gateway !== $gatewayKey, 'payment_in_progress');

                return $existing;
            }

            $payment = Payment::create([
                'invoice_id' => $invoice->id, 'gateway' => $gatewayKey, 'amount_cents' => $invoice->amount_cents,
                'currency' => $invoice->currency, 'idempotency_key' => (string) Str::uuid(),
            ]);
            $payment->forceFill(['status' => PaymentStatus::Processing])->save();

            try {
                $result = $gateway->createCheckout($payment, $invoice, $urls);
            } catch (PaymentException $e) {
                Log::warning('Checkout could not be created', ['gateway' => $gatewayKey, 'payment' => $payment->id, 'error' => $e->getMessage()]);
                $payment->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => 'checkout_error'])->save();

                return $payment;
            }

            $payment->forceFill([
                'external_id' => $result->externalId,
                'checkout_url' => $result->redirectUrl,
                'meta' => $result->instructions ? ['instructions' => $result->instructions] : null,
            ])->save();

            return $payment;
        });

        // Thrown after the transaction closes, so the failed attempt is kept on record.
        $this->guard($payment->status === PaymentStatus::Failed && $payment->failure_reason === 'checkout_error', 'gateway_error');

        return $payment;
    }

    /** A discount that brings the total to zero needs no gateway. */
    public function settleFree(Invoice $invoice): Payment
    {
        $this->guard($invoice->amount_cents > 0, 'not_free');

        return DB::transaction(function () use ($invoice) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->guard($invoice->amount_cents > 0, 'not_free');
            if ($invoice->status === 'paid') {
                return $invoice->payments()->where('gateway', 'coupon')->where('status', PaymentStatus::Confirmed->value)->firstOrFail();
            }
            $this->guard($invoice->status !== 'open', 'invoice_not_open');
            $payment = Payment::create([
                'invoice_id' => $invoice->id, 'gateway' => 'coupon', 'amount_cents' => 0,
                'currency' => $invoice->currency, 'idempotency_key' => (string) Str::uuid(),
            ]);
            $payment->forceFill(['status' => PaymentStatus::Processing])->save();
            $this->confirm($payment, 0, null);

            return $payment->refresh();
        });
    }

    /**
     * Applies one verified gateway message. Safe to call any number of times with the same message.
     *
     * @return string processed | duplicate | ignored
     */
    public function handleEvent(string $gatewayKey, GatewayEvent $event): string
    {
        // The delivery record and the work share one transaction: if the work fails, the record is rolled
        // back too, so the gateway's retry is processed instead of being thrown away as a duplicate.
        return DB::transaction(function () use ($gatewayKey, $event) {
            try {
                $record = WebhookEvent::create(['gateway' => $gatewayKey, 'event_id' => $event->id, 'type' => $event->type]);
            } catch (UniqueConstraintViolationException) {
                return 'duplicate';
            }

            $payment = Payment::query()->whereKey($event->paymentId)->lockForUpdate()->first();
            // An id we never issued, or one issued by another gateway, is not ours to act on.
            if (! $payment || $payment->gateway !== $gatewayKey) {
                Log::warning('Webhook for an unknown payment', ['gateway' => $gatewayKey, 'payment' => $event->paymentId]);

                return 'ignored';
            }
            if ($payment->external_id && $event->externalId && $payment->external_id !== $event->externalId) {
                Log::warning('Webhook external id mismatch', ['payment' => $payment->id]);

                return 'ignored';
            }

            if ($event->type === 'confirmed') {
                $this->confirm($payment, $event->amountCents, null, $event->meta);
            } else {
                $this->close($payment, $event->type === 'failed' ? PaymentStatus::Failed : PaymentStatus::Cancelled);
            }
            $record->forceFill(['processed_at' => now()])->save();

            return 'processed';
        });
    }

    /** An admin saw the transfer arrive. */
    public function confirmBankTransfer(Payment $payment, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $this->guard(! $this->gateways->get($payment->gateway)->isManual(), 'not_manual');
            $this->guard($payment->status !== PaymentStatus::Processing, 'payment_not_processing');
            $this->confirm($payment, null, $admin);

            return $payment->refresh();
        });
    }

    public function rejectBankTransfer(Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reason) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $this->guard(! $this->gateways->get($payment->gateway)->isManual(), 'not_manual');
            $this->close($payment, PaymentStatus::Failed, $reason);

            return $payment->refresh();
        });
    }

    /** Full or partial. The gateway is asked first; our books change only if it agrees. */
    public function refund(Payment $payment, int $amountCents, ?string $reason, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $amountCents, $reason, $admin) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $this->guard(! $payment->status->isPaid(), 'not_refundable');
            $this->guard($amountCents < 1 || $amountCents > $payment->amount_cents - $payment->refunded_cents, 'refund_too_much');

            try {
                $externalId = $this->gateways->get($payment->gateway)->refund($payment, $amountCents, $reason);
            } catch (PaymentException $e) {
                Log::warning('Refund refused by the gateway', ['payment' => $payment->id, 'error' => $e->getMessage()]);
                throw ValidationException::withMessages(['billing' => __('billing.gateway_error')]);
            }

            Refund::create(['payment_id' => $payment->id, 'amount_cents' => $amountCents, 'reason' => $reason, 'external_id' => $externalId, 'created_by' => $admin->id]);

            $refunded = $payment->refunded_cents + $amountCents;
            $full = $refunded >= $payment->amount_cents;
            $payment->forceFill([
                'refunded_cents' => $refunded,
                'status' => $full ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded,
            ])->save();

            // A fully refunded invoice is void. The seat is left alone: whether to keep the student is the admin's call.
            if ($full) {
                $payment->invoice->forceFill(['status' => 'void'])->save();
            }

            activity('payments')->causedBy($admin)->performedOn($payment)
                ->withProperties(['amount_cents' => $amountCents, 'reason' => $reason])->event('payment.refunded')->log('payment.refunded');

            return $payment;
        });
    }

    // ---- internals --------------------------------------------------------------------------

    /** Must run inside a transaction with the payment row locked. */
    private function confirm(Payment $payment, ?int $paidCents, ?User $admin, array $meta = []): void
    {
        if (! $payment->status->canBecome(PaymentStatus::Confirmed)) {
            return; // late or repeated message: the payment is already past this point
        }

        // Money that does not match what we asked for is never accepted silently.
        if ($paidCents !== null && $paidCents !== $payment->amount_cents) {
            Log::alert('Payment amount mismatch', ['payment' => $payment->id, 'expected' => $payment->amount_cents, 'received' => $paidCents]);
            $this->close($payment, PaymentStatus::Failed, 'amount_mismatch');

            return;
        }

        $invoice = Invoice::whereKey($payment->invoice_id)->lockForUpdate()->first();
        $alreadyPaid = $invoice->status === 'paid';

        $payment->forceFill([
            'status' => PaymentStatus::Confirmed,
            'confirmed_at' => now(),
            'confirmed_by' => $admin?->id,
            'meta' => array_filter(array_merge($payment->meta ?? [], $meta, $alreadyPaid ? ['duplicate_payment' => true] : [])),
        ])->save();

        if ($alreadyPaid) {
            // The customer paid twice (two gateways open at once). Keep the money on record and flag it for a refund.
            Log::alert('Duplicate payment for a paid invoice', ['payment' => $payment->id, 'invoice' => $invoice->id]);

            return;
        }

        $invoice->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $this->activate($invoice);

        activity('payments')->causedBy($admin)->performedOn($payment)->event('payment.confirmed')->log('payment.confirmed');
    }

    private function close(Payment $payment, PaymentStatus $to, ?string $reason = null): void
    {
        if (! $payment->status->canBecome($to)) {
            return;
        }
        $payment->forceFill(['status' => $to, 'failure_reason' => $reason])->save();
    }

    /** Paid: the seat becomes real and the monthly subscription exists. */
    private function activate(Invoice $invoice): void
    {
        if(isset($invoice->snapshot['organization_request_id'])) {
            \App\Models\OrganizationRequest::whereKey($invoice->snapshot['organization_request_id'])->where('user_id',$invoice->user_id)->where('status','approved')->update(['access_until'=>now()->addMonthNoOverflow()]);return;
        }
        if(isset($invoice->snapshot['purchase_code'])) { app(ProgrammeSales::class)->activate($invoice); return; }
        if ($invoice->membership_key) {
            app(BundleMemberships::class)->activate($invoice);
            return;
        }
        $enrollment = $invoice->enrollment;
        if ($enrollment->status === EnrollmentStatus::Pending->value) {
            $enrollment->update(['status' => EnrollmentStatus::Active->value]);
        }

        Subscription::firstOrCreate(['enrollment_id' => $enrollment->id], ['plan_id' => $invoice->plan_id]);
    }

    private function guard(bool $failed, string $reason): void
    {
        if ($failed) {
            throw ValidationException::withMessages(['billing' => __('billing.'.$reason)]);
        }
    }
}
