<?php

namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Development and tests only. It behaves like a real gateway (hosted page, signed webhook), so the whole
 * flow can be exercised without keys. It refuses to run in production.
 */
class FakeGateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    public function key(): string
    {
        return 'fake';
    }

    public function isAvailable(): bool
    {
        return ($this->config['enabled'] ?? false) && ! app()->isProduction();
    }

    public function isManual(): bool
    {
        return false;
    }

    public function createCheckout(Payment $payment, Invoice $invoice, array $urls): CheckoutResult
    {
        return new CheckoutResult(
            externalId: 'fake_'.$payment->id,
            redirectUrl: URL::signedRoute('payments.fake', ['payment' => $payment->id]),
        );
    }

    public static function sign(string $body): string
    {
        return hash_hmac('sha256', $body, (string) config('app.key'));
    }

    /** Builds the request the fake "hosted page" sends back, exactly as a real gateway would. */
    public static function webhookRequest(int $paymentId, string $type, ?int $amountCents, ?string $eventId = null): Request
    {
        $body = json_encode(['id' => $eventId ?? 'evt_'.bin2hex(random_bytes(6)), 'type' => $type, 'payment_id' => $paymentId, 'amount_cents' => $amountCents]);
        $request = Request::create('/webhooks/fake', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body);
        $request->headers->set('X-Fake-Signature', self::sign($body));

        return $request;
    }

    public function parseWebhook(Request $request): array
    {
        $body = $request->getContent();
        if (! hash_equals(self::sign($body), (string) $request->header('X-Fake-Signature'))) {
            throw new InvalidWebhook('Bad fake signature.');
        }
        $data = json_decode($body, true);

        return [new GatewayEvent(
            id: (string) $data['id'],
            type: (string) $data['type'],
            paymentId: (int) $data['payment_id'],
            amountCents: $data['amount_cents'] ?? null,
            externalId: 'fake_'.$data['payment_id'],
        )];
    }

    public function refund(Payment $payment, int $amountCents, ?string $reason): ?string
    {
        return 'fake_refund_'.$payment->id.'_'.$amountCents;
    }
}
