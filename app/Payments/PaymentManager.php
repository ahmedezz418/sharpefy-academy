<?php

namespace App\Payments;

/** The registry. A new gateway is one class plus one entry in config/payments.php. */
class PaymentManager
{
    /** @var array<string, PaymentGateway> */
    private array $resolved = [];

    public function get(string $key): PaymentGateway
    {
        if (! isset($this->resolved[$key])) {
            $config = config("payments.gateways.{$key}");
            if (! $config) {
                throw new PaymentException("Unknown payment gateway: {$key}");
            }
            $this->resolved[$key] = new ($config['class'])($config);
        }

        return $this->resolved[$key];
    }

    /** @return list<string> keys a customer may choose right now */
    public function available(): array
    {
        return array_values(array_filter(
            array_keys(config('payments.gateways')),
            fn ($key) => $this->get($key)->isAvailable(),
        ));
    }

    /** Lets tests swap in a stub without touching config. */
    public function fake(string $key, PaymentGateway $gateway): void
    {
        $this->resolved[$key] = $gateway;
    }
}
