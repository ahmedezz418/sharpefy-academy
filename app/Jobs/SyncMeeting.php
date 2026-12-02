<?php

namespace App\Jobs;

use App\Meetings\MeetingManager;
use App\Models\ClassSession;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncMeeting implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $sessionId)
    {
        $this->afterCommit();
    }

    public function handle(MeetingManager $manager): void
    {
        $session = ClassSession::find($this->sessionId);
        if (! $session) {
            return;
        }
        $name = $session->meeting_provider ?: config('meetings.default');
        // Disabled vendors leave the session usable for tracking with no join link.
        if (! config('meetings.providers.'.$name.'.enabled') || ($name === 'fake' && app()->isProduction())) {
            return;
        }
        $provider = $manager->driver($name);
        if ($session->status === 'cancelled') {
            $provider->cancel($session);
            $session->forceFill(['join_url' => null])->saveQuietly();
        } else {
            $session->forceFill($provider->save($session) + ['meeting_provider' => $name])->saveQuietly();
        }
    }
}
