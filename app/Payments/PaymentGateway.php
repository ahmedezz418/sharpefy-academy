<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function key(): string;

    /** Enabled in config and fully configured (keys present). */
    public function isAvailable(): bool;

    /** True when a person must confirm receipt by hand (bank transfer). */
    public function isManual(): bool;

    /**
     * @param array{success: string, cancel: string, webhook: string} $urls
     *
     * @throws PaymentException
     */
    public function createCheckout(Payment $payment, Invoice $invoice, array $urls): CheckoutResult;

    /**
     * Verifies that the request really comes from the gateway and returns what it says.
     *
     * @return list<GatewayEvent>
     *
     * @throws InvalidWebhook when the signature or content cannot be trusted
     */
    public function parseWebhook(Request $request): array;

    /** @return string|null the gateway's refund id, if it has one. @throws PaymentException */
    public function refund(Payment $payment, int $amountCents, ?string $reason): ?string;
}
