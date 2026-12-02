<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeGateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    public function key(): string
    {
        return 'stripe';
    }

    public function isAvailable(): bool
    {
        return ($this->config['enabled'] ?? false) && ! empty($this->config['secret']) && ! empty($this->config['webhook_secret']);
    }

    public function isManual(): bool
    {
        return false;
    }

    protected function client(): StripeClient
    {
        return new StripeClient($this->config['secret']);
    }

    public function createCheckout(Payment $payment, Invoice $invoice, array $urls): CheckoutResult
    {
        try {
            $session = $this->client()->checkout->sessions->create([
                'mode' => 'payment',
                'client_reference_id' => (string) $payment->id,
                'success_url' => $urls['success'],
                'cancel_url' => $urls['cancel'],
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => strtolower($payment->currency),
                        'unit_amount' => $payment->amount_cents,
                        'product_data' => ['name' => 'Sharpefy Academy '.$invoice->number],
                    ],
                ]],
                'metadata' => ['payment_id' => (string) $payment->id, 'invoice' => $invoice->number],
            ], ['idempotency_key' => 'sharpefy-pay-'.$payment->idempotency_key]);
        } catch (ApiErrorException $e) {
            throw new PaymentException($e->getMessage(), 0, $e);
        }

        return new CheckoutResult(externalId: $session->id, redirectUrl: $session->url);
    }

    public function parseWebhook(Request $request): array
    {
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                (string) $this->config['webhook_secret'],
            );
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            throw new InvalidWebhook('Stripe signature check failed.', 0, $e);
        }

        $session = $event->data->object;
        $type = match ($event->type) {
            // "completed" can still be unpaid for slow methods; only a paid session counts.
            'checkout.session.completed' => ($session->payment_status ?? null) === 'paid' ? 'confirmed' : null,
            'checkout.session.async_payment_succeeded' => 'confirmed',
            'checkout.session.async_payment_failed' => 'failed',
            'checkout.session.expired' => 'cancelled',
            default => null,
        };

        $paymentId = (int) ($session->client_reference_id ?? 0);
        if (! $type || $paymentId < 1) {
            return [];
        }

        return [new GatewayEvent(
            id: $event->id,
            type: $type,
            paymentId: $paymentId,
            amountCents: isset($session->amount_total) ? (int) $session->amount_total : null,
            externalId: $session->id ?? null,
            meta: ['payment_intent' => $session->payment_intent ?? null],
        )];
    }

    public function refund(Payment $payment, int $amountCents, ?string $reason): ?string
    {
        $intent = $payment->meta['payment_intent'] ?? null;
        if (! $intent) {
            throw new PaymentException('This payment has no Stripe payment intent to refund.');
        }

        try {
            return $this->client()->refunds->create(
                ['payment_intent' => $intent, 'amount' => $amountCents],
                ['idempotency_key' => 'sharpefy-refund-'.$payment->id.'-'.($payment->refunded_cents + $amountCents)],
            )->id;
        } catch (ApiErrorException $e) {
            throw new PaymentException($e->getMessage(), 0, $e);
        }
    }
}
