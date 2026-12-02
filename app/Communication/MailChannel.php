<?php

namespace App\Communication;

use App\Mail\PlatformMessage;
use App\Models\Message;
use Illuminate\Support\Facades\Mail;

class MailChannel implements MessageChannel
{
    public function deliver(Message $message): void
    {
        Mail::to($message->user->email)->send(new PlatformMessage($message));
    }
}
