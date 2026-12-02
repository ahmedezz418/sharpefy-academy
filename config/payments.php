<?php

/*
| Payment gateways. Adding one means: a class implementing App\Payments\PaymentGateway and a line here.
| A gateway is offered to customers only while it is `enabled` AND fully configured.
| Money is always integer cents; the currency is EUR only (owner decision).
*/
return [
    'currency' => 'EUR',

    'gateways' => [
        'stripe' => [
            'class' => App\Payments\StripeGateway::class,
            'enabled' => (bool) env('STRIPE_ENABLED', false),
            'secret' => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        ],
        'mollie' => [
            'class' => App\Payments\MollieGateway::class,
            'enabled' => (bool) env('MOLLIE_ENABLED', false),
            'key' => env('MOLLIE_KEY'),
        ],
        // Wise and Payoneer are used this way: the customer transfers, an admin confirms receipt.
        'bank_transfer' => [
            'class' => App\Payments\BankTransferGateway::class,
            'enabled' => (bool) env('BANK_TRANSFER_ENABLED', true),
            'account_name' => env('BANK_ACCOUNT_NAME'),
            'iban' => env('BANK_IBAN'),
            'bic' => env('BANK_BIC'),
        ],
        // Local development and tests only. Never offered in production.
        'fake' => [
            'class' => App\Payments\FakeGateway::class,
            'enabled' => (bool) env('PAYMENTS_FAKE', false),
        ],
    ],
];
