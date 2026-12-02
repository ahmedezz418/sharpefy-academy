<?php

namespace App\Payments;

/** One verified statement from a gateway about one of our payments. */
final class GatewayEvent
{
    /**
     * @param string $id unique per delivery; the same id twice means a retry
     * @param string $type confirmed | failed | cancelled
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly int $paymentId,
        public readonly ?int $amountCents = null,
        public readonly ?string $externalId = null,
        public readonly array $meta = [],
    ) {}
}
