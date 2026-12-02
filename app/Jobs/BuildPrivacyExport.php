<?php

namespace App\Jobs;

use App\Services\PrivacyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class BuildPrivacyExport implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public function __construct(public int $requestId) {}

    public function handle(PrivacyService $privacy): void
    {
        $privacy->generate($this->requestId);
    }
}
