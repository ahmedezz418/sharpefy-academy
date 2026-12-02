<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

/** Manual: the customer transfers (Wise, Payoneer, a bank) and an admin confirms the money arrived. */
class BankTransferGateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    public function key(): string
    {
        return 'bank_transfer';
    }

    public function isAvailable(): bool
    {
        return ($this->config['enabled'] ?? false) && ! empty($this->config['iban']) && ! empty($this->config['account_name']);
    }

    public function isManual(): bool
    {
        return true;
    }

    public function createCheckout(Payment $payment, Invoice $invoice, array $urls): CheckoutResult
    {
        return new CheckoutResult(instructions: [
            'account_name' => $this->config['account_name'],
            'iban' => $this->config['iban'],
            'bic' => $this->config['bic'] ?? null,
            // The reference lets the admin match the transfer to the invoice.
            'reference' => $invoice->number,
            'amount_cents' => $payment->amount_cents,
            'currency' => $payment->currency,
        ]);
    }

    public function parseWebhook(Request $request): array
    {
        throw new InvalidWebhook('Bank transfers have no webhook.');
    }

    public function refund(Payment $payment, int $amountCents, ?string $reason): ?string
    {
        // The money goes back by a manual transfer made by the admin; this only records it.
        return null;
    }
}
