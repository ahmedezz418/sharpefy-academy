<?php

namespace App\Meetings;

use App\Models\ClassSession;
use Illuminate\Http\Request;

class FakeProvider implements MeetingProvider
{
    public function __construct(protected array $config)
    {
        abort_if(app()->isProduction(), 503);
    }

    public function save(ClassSession $session): array
    {
        return ['meeting_id' => 'fake-'.$session->id, 'join_url' => route('meetings.fake', $session)];
    }

    public function cancel(ClassSession $session): void {}

    public function event(Request $request): array
    {
        $secret = $this->config['secret'] ?? null;
        $timestamp = $request->header('X-Meeting-Timestamp', '0');
        abort_unless($secret && ctype_digit($timestamp) && abs(now()->timestamp - (int) $timestamp) <= 300
            && hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $request->header('X-Meeting-Signature', '')), 403);

        return $request->validate(['id' => 'required|string|max:200', 'meeting_id' => 'required|string|max:255',
            'type' => 'required|in:joined,left,recording', 'student_id' => 'nullable|integer', 'at' => 'required|date',
            'recording_url' => 'nullable|url:https|max:2048']);
    }
}
