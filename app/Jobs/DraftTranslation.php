<?php

namespace App\Jobs;

use App\Services\TranslationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DraftTranslation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $draftId)
    {
        $this->afterCommit();
    }

    public function handle(TranslationService $s): void
    {
        $s->generate($this->draftId);
    }
}
