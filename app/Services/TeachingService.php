<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\LearningLog;
use App\Models\MeetingEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TeachingService
{
    public function attendance(ClassSession $s, int $studentId, string $status): void
    {
        $a = Attendance::firstOrNew(['class_session_id' => $s->id, 'student_id' => $studentId]);
        $a->status = $status;
        $a->manual = true;
        $a->save();
    }

    public function log(ClassSession $s, int $studentId, array $data): void
    {
        LearningLog::updateOrCreate(['class_session_id' => $s->id, 'student_id' => $studentId], $data);
    }

    public function reschedule(ClassSession $s, array $data): void
    {
        app(AcademicScheduling::class)->reschedule($s, $data);
    }

    public function joinable(ClassSession $s): bool
    {
        $cohortOpen=in_array($s->cohort->status,['planned','started'],true)
            || ($s->cohort->status==='closed' && \App\Models\MakeupRequest::where('replacement_session_id',$s->id)->where('status','approved')->exists());
        return $cohortOpen && in_array($s->status, ['scheduled', 'live'], true) && $s->join_url
            && now()->gte($s->starts_at->copy()->subMinutes(10)) && now()->lt($s->ends_at);
    }

    public function event(string $provider, array $event): void
    {
        DB::transaction(function () use ($provider, $event) {
            if (! MeetingEvent::query()->insertOrIgnore(['provider' => $provider, 'event_key' => $event['id'], 'created_at' => now(), 'updated_at' => now()])) {
                return;
            }
            $s = ClassSession::where('meeting_provider', $provider)->where('meeting_id', $event['meeting_id'])->lockForUpdate()->first();
            if (! $s) {
                return;
            }
            if ($event['type'] === 'recording') {
                $url = $event['recording_url'] ?? null;
                if ($url && filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https') {
                    $s->forceFill(['recording_url' => $url])->saveQuietly();
                }

                return;
            }
            $student=\App\Models\User::find($event['student_id'] ?? 0);
            if (! in_array($event['type'], ['joined', 'left']) || !$student || !app(LearningAccess::class)->canJoin($student,$s)) {
                return;
            }
            $at = Carbon::parse($event['at'])->utc();
            $a = Attendance::firstOrNew(['class_session_id' => $s->id, 'student_id' => $event['student_id']]);
            if ($event['type'] === 'joined' && (! $a->joined_at || $at->lt(Carbon::parse($a->joined_at)))) {
                $a->joined_at = $at;
            }
            if ($event['type'] === 'left' && (! $a->left_at || $at->gt(Carbon::parse($a->left_at)))) {
                $a->left_at = $at;
            }
            if (! $a->manual) {
                $a->status = 'present';
            }
            $a->save();
        });
    }
}
