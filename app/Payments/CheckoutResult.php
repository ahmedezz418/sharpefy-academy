<?php

namespace App\Payments;

/** Where to send the customer, or what to show them (bank details). */
final class CheckoutResult
{
    public function __construct(
        public readonly ?string $externalId = null,
        public readonly ?string $redirectUrl = null,
        public readonly array $instructions = [],
    ) {}
}
