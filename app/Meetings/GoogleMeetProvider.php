<?php

namespace App\Meetings;

use App\Models\ClassSession;
use Illuminate\Http\Request;

/** Explicitly unavailable until an owner-approved integration is specified. */
class GoogleMeetProvider implements MeetingProvider
{
    public function __construct(array $config) {}

    public function save(ClassSession $session): array
    {
        throw new \LogicException('Google Meet is not enabled.');
    }

    public function cancel(ClassSession $session): void
    {
        throw new \LogicException('Google Meet is not enabled.');
    }

    public function event(Request $request): array
    {
        abort(503);
    }
}
