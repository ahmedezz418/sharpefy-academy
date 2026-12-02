<?php

namespace App\Jobs;

use App\Services\CommunicationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeliverMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $messageId)
    {
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(CommunicationService $service): void
    {
        $service->deliver($this->messageId);
    }
}
