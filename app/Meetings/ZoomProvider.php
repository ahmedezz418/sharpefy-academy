<?php

namespace App\Meetings;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ZoomProvider implements MeetingProvider
{
    public function __construct(private array $config)
    {
        foreach (['account_id', 'client_id', 'client_secret', 'host_id', 'secret'] as $key) {
            abort_unless(filled($config[$key] ?? null), 503);
        }
    }

    private function api()
    {
        $token = Cache::remember('zoom.token.'.hash('sha256', $this->config['account_id'].$this->config['client_id']), 3000, function () {
            return Http::timeout(15)->asForm()->withBasicAuth($this->config['client_id'], $this->config['client_secret'])
                ->post('https://zoom.us/oauth/token', ['grant_type' => 'account_credentials', 'account_id' => $this->config['account_id']])
                ->throw()->json('access_token');
        });

        return Http::timeout(15)->withToken($token)->baseUrl('https://api.zoom.us/v2');
    }

    public function save(ClassSession $session): array
    {
        $body = ['topic' => 'Sharpefy Academy '.$session->cohort_id.' / '.$session->number, 'type' => 2,
            'start_time' => $session->starts_at->utc()->format('Y-m-d\TH:i:s\Z'),
            'duration' => (int) $session->starts_at->diffInMinutes($session->ends_at), 'timezone' => 'UTC',
            'settings' => ['join_before_host' => false, 'waiting_room' => true]];
        if ($session->meeting_id) {
            $this->api()->patch('/meetings/'.rawurlencode($session->meeting_id), $body)->throw();

            return ['meeting_id' => $session->meeting_id, 'join_url' => $session->join_url];
        }
        $response = $this->api()->post('/users/'.rawurlencode($this->config['host_id']).'/meetings', $body)->throw()->json();

        return ['meeting_id' => (string) $response['id'], 'join_url' => $response['join_url']];
    }

    public function cancel(ClassSession $session): void
    {
        if ($session->meeting_id) {
            $response = $this->api()->delete('/meetings/'.rawurlencode($session->meeting_id));
            if ($response->status() !== 404) {
                $response->throw();
            }
        }
    }

    public function event(Request $request): array
    {
        $timestamp = $request->header('x-zm-request-timestamp', '0');
        abort_unless(ctype_digit($timestamp) && abs(now()->timestamp - (int) $timestamp) <= 300 && hash_equals(
            'v0='.hash_hmac('sha256', 'v0:'.$timestamp.':'.$request->getContent(), $this->config['secret']), $request->header('x-zm-signature', '')), 403);
        $data = $request->validate(['event' => 'required|string|max:100', 'event_ts' => 'nullable|integer', 'payload' => 'required|array']);
        if ($data['event'] === 'endpoint.url_validation') {
            $plain = $request->validate(['payload.plainToken' => 'required|string|max:1000'])['payload']['plainToken'];

            return ['challenge' => ['plainToken' => $plain, 'encryptedToken' => hash_hmac('sha256', $plain, $this->config['secret'])]];
        }
        $object = $data['payload']['object'] ?? [];
        $participant = $object['participant'] ?? [];
        // Match only an authenticated, known participant's email. Never trust display names or guess a child.
        $studentId = filled($participant['email'] ?? null) ? User::where('email', $participant['email'])->value('id') : null;

        return ['id' => hash('sha256', $request->getContent()), 'meeting_id' => (string) ($object['id'] ?? ''),
            'type' => match ($data['event']) {
                'meeting.participant_joined' => 'joined', 'meeting.participant_left' => 'left', 'recording.completed' => 'recording', default => 'ignored'
            },
            'student_id' => $studentId, 'at' => ($data['event'] === 'meeting.participant_left' ? ($participant['leave_time'] ?? null) : ($participant['join_time'] ?? null)) ?? now()->toIso8601String(),
            'recording_url' => $object['share_url'] ?? null];
    }
}
