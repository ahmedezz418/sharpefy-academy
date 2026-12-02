<?php

namespace App\Communication;

use App\Models\Message;
use Illuminate\Support\Facades\Http;

class WhatsAppChannel implements MessageChannel
{
    public function deliver(Message $message): void
    {
        if (! config('communication.channels.whatsapp.enabled')) {
            return;
        }
        $c = config('communication.whatsapp');
        if (! $c['token'] || ! $c['phone_id'] || ! $c['template'] || ! $message->user->phone) {
            throw new \RuntimeException('WhatsApp is not configured');
        }
        Http::withToken($c['token'])->timeout(15)->post('https://graph.facebook.com/v22.0/'.rawurlencode($c['phone_id']).'/messages', [
            'messaging_product' => 'whatsapp', 'to' => $message->user->phone, 'type' => 'template',
            'template' => ['name' => $c['template'], 'language' => ['code' => $message->locale]],
        ])->throw();
    }
}
