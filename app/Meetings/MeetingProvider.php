<?php

namespace App\Meetings;

use App\Models\ClassSession;
use Illuminate\Http\Request;

interface MeetingProvider
{
    public function save(ClassSession $session): array;

    public function cancel(ClassSession $session): void;

    /** Verify the raw request before returning normalized event data. */
    public function event(Request $request): array;
}
