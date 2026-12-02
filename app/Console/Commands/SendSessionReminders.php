<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use App\Models\User;
use App\Services\CommunicationService;
use Illuminate\Console\Command;

class SendSessionReminders extends Command
{
    protected $signature = 'afiidah:session-reminders';

    protected $description = 'Queue one reminder per current student within the next hour';

    public function handle(CommunicationService $s): int
    {
        ClassSession::where('status', 'scheduled')->whereBetween('starts_at', [now(), now()->addHour()])->with('cohort.program')->each(function ($session) use ($s) {
            if (! in_array($session->cohort->status, ['planned', 'started']) || ! in_array($session->cohort->program->state->value, ['registration_open', 'full', 'started'])) {
                return;
            }
            foreach ($session->cohort->enrollments()->where('status', 'active')->get() as $e) {
                $u = User::find($e->student_id);
                if ($u?->isApproved()) {
                    $s->send($u, 'session_reminder', '/dashboard', 'reminder:'.$session->id.':'.$session->starts_at->timestamp);
                }
            }
        });

        return self::SUCCESS;
    }
}
