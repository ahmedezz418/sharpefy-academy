<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Mollie\Api\MollieApiClient;

/**
 * Mollie's webhook carries only a payment id and no signature. That is by design: we never trust the
 * request, we ask Mollie for the payment's real state with our API key and act on that answer.
 */
class MollieGateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    public function key(): string
    {
        return 'mollie';
    }

    public function isAvailable(): bool
    {
        return ($this->config['enabled'] ?? false) && ! empty($this->config['key']);
    }

    public function isManual(): bool
    {
        return false;
    }

    protected function client(): MollieApiClient
    {
        $client = new MollieApiClient();
        $client->setApiKey($this->config['key']);

        return $client;
    }

    private static function value(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public function createCheckout(Payment $payment, Invoice $invoice, array $urls): CheckoutResult
    {
        try {
            $mollie = $this->client()->payments->create([
                'amount' => ['currency' => $payment->currency, 'value' => self::value($payment->amount_cents)],
                'description' => 'Sharpefy Academy '.$invoice->number,
                'redirectUrl' => $urls['success'],
                'cancelUrl' => $urls['cancel'],
                'webhookUrl' => $urls['webhook'],
                'metadata' => ['payment_id' => $payment->id],
            ]);
        } catch (\Throwable $e) {
            throw new PaymentException($e->getMessage(), 0, $e);
        }

        return new CheckoutResult(externalId: $mollie->id, redirectUrl: $mollie->getCheckoutUrl());
    }

    public function parseWebhook(Request $request): array
    {
        $id = (string) $request->input('id');
        if (! preg_match('/^tr_[A-Za-z0-9]+$/', $id)) {
            throw new InvalidWebhook('Not a Mollie payment id.');
        }

        try {
            $mollie = $this->client()->payments->get($id);
        } catch (\Throwable $e) {
            throw new InvalidWebhook('Mollie does not know this payment.', 0, $e);
        }

        $type = match (true) {
            $mollie->isPaid() => 'confirmed',
            $mollie->isFailed() => 'failed',
            $mollie->isCanceled(), $mollie->isExpired() => 'cancelled',
            default => null, // still open or pending: wait for the next call
        };
        $paymentId = (int) (((array) $mollie->metadata)['payment_id'] ?? 0);
        if (! $type || $paymentId < 1) {
            return [];
        }

        return [new GatewayEvent(
            // One event per (payment, state): Mollie repeats the same call, and a state change is new information.
            id: $id.'|'.$type,
            type: $type,
            paymentId: $paymentId,
            amountCents: (int) round(((float) $mollie->amount->value) * 100),
            externalId: $id,
        )];
    }

    public function refund(Payment $payment, int $amountCents, ?string $reason): ?string
    {
        try {
            $mollie = $this->client()->payments->get((string) $payment->external_id);
            $refund = $mollie->refund(['amount' => ['currency' => $payment->currency, 'value' => self::value($amountCents)], 'description' => $reason]);
        } catch (\Throwable $e) {
            throw new PaymentException($e->getMessage(), 0, $e);
        }

        return $refund->id;
    }
}
