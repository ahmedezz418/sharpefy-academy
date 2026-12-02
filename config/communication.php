<?php

use App\Communication\DatabaseChannel;
use App\Communication\MailChannel;
use App\Communication\TelegramChannel;
use App\Communication\WhatsAppChannel;

return [
    'policy_version' => env('COMMUNICATION_POLICY_VERSION', 'draft-005'),
    'channels' => [
        'database' => ['class' => DatabaseChannel::class, 'enabled' => true],
        'mail' => ['class' => MailChannel::class, 'enabled' => true],
        'whatsapp' => ['class' => WhatsAppChannel::class, 'enabled' => env('WHATSAPP_ENABLED', false)],
        'telegram' => ['class' => TelegramChannel::class, 'enabled' => env('TELEGRAM_ENABLED', false)],
    ],
    'whatsapp' => ['token' => env('WHATSAPP_TOKEN'), 'phone_id' => env('WHATSAPP_PHONE_ID'), 'template' => env('WHATSAPP_TEMPLATE')],
    'telegram' => ['token' => env('TELEGRAM_BOT_TOKEN')],
];
