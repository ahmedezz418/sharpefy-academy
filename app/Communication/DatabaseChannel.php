<?php

namespace App\Communication;

use App\Models\Message;

class DatabaseChannel implements MessageChannel
{
    public function deliver(Message $message): void
    {
        $message->forceFill(['in_app_at' => now()])->save();
    }
}
