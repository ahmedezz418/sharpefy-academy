<?php

namespace App\Services;

use App\Communication\ChannelManager;
use App\Jobs\DeliverMessage;
use App\Models\CommunicationPreference;
use App\Models\ConsentRecord;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommunicationService
{
    public const EVENTS = ['approved', 'rejected', 'seat_held', 'payment_received', 'invoice_due', 'session_reminder', 'feedback_ready', 'form_received', 'placement_received', 'placement_result', 'course_question', 'course_answer'];

    public function send(User $user, string $event, string $url, string $key, bool $marketing = false): ?Message
    {
        if (! in_array($event, self::EVENTS, true) || ! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            throw new \InvalidArgumentException('Invalid message');
        }
        if ($user->guardian_id && (str_starts_with($url, '/work/') || str_starts_with($url, '/sessions/'))) {
            $url .= (str_contains($url, '?') ? '&' : '?').'student_id='.$user->id;
        }
        $user = $user->guardian_id ? $user->guardian : $user;
        if (! $user) {
            return null;
        }
        $pref = CommunicationPreference::where('user_id', $user->id)->first();
        if ($marketing && ! $pref?->marketing) {
            return null;
        }
        $m = Message::firstOrCreate(['dedupe_key' => $user->id.':'.$key], ['id' => (string) Str::uuid(), 'user_id' => $user->id, 'event' => $event, 'locale' => $user->locale ?? 'ar', 'url' => $url, 'marketing' => $marketing]);
        if ($m->wasRecentlyCreated) {
            DeliverMessage::dispatch($m->id);
        }

        return $m;
    }

    public function preferences(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            CommunicationPreference::updateOrCreate(['user_id' => $user->id], ['channels' => $data['channels'], 'marketing' => $data['marketing']]);
            ConsentRecord::create(['user_id' => $user->id, 'purpose' => 'marketing', 'policy_version' => config('communication.policy_version'), 'accepted' => $data['marketing']]);
        });
    }

    public function deliver(string $id): void
    {
        $message = Message::find($id);
        if (! $message) {
            return;
        }
        $preferences = CommunicationPreference::where('user_id', $message->user_id)->first();
        foreach ($preferences?->channels ?? ['database', 'mail'] as $key) {
            // Commit each completed channel separately, so a later channel failure does not resend earlier ones.
            // SMTP is still at-least-once if a timeout occurs after provider acceptance but before our save.
            DB::transaction(function () use ($id, $key) {
                $m = Message::whereKey($id)->lockForUpdate()->first();
                if (! $m || ! $m->user) {
                    return;
                }
                $p = CommunicationPreference::where('user_id', $m->user_id)->first();
                if (($m->marketing && ! $p?->marketing) || ! in_array($key, $p?->channels ?? ['database', 'mail'], true)) {
                    return;
                }
                $done = $m->delivered ?? [];
                $manager = app(ChannelManager::class);
                if (in_array($key, $done, true) || ! $manager->enabled($key)) {
                    return;
                }
                $manager->get($key)->deliver($m);
                $done[] = $key;
                $m->forceFill(['delivered' => $done])->save();
            });
        }
    }

    public function markRead(Message $m): void
    {
        $m->forceFill(['read_at' => now()])->save();
    }
}
