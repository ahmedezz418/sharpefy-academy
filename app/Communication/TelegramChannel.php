<?php

namespace App\Communication;

use App\Models\Message;
use Illuminate\Support\Facades\Http;

class TelegramChannel implements MessageChannel
{
    public function deliver(Message $message): void
    {
        if (! config('communication.channels.telegram.enabled')) {
            return;
        }
        // A verified chat binding is required. It is never inferred from a phone number or user input.
        $chat = config('communication.telegram.chat_ids.'.$message->user_id);
        $token = config('communication.telegram.token');
        if (! $chat || ! $token) {
            throw new \RuntimeException('Telegram has no verified chat binding');
        }
        Http::timeout(15)->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
            'chat_id' => $chat, 'text' => __('communication.'.$message->event, [], $message->locale).' '.url($message->url),
        ])->throw();
    }
}
