<?php

namespace App\Communication;

use App\Models\Message;

interface MessageChannel
{
    public function deliver(Message $message): void;
}
