<?php

namespace App\Console\Commands;

use App\Jobs\DeliverMiniBrief;
use App\Jobs\FounderReminder;
use App\Models\FounderSeat;
use App\Models\MiniBrief;
use App\Models\Program;
use App\Services\AcademyLaunch;
use Illuminate\Console\Command;

class AcademyTick extends Command
{
    protected $signature = 'academy:tick';

    protected $description = 'Open reviewed scheduled programmes and queue brief delivery and founder reminders.';

    public function handle(): int
    {
        $launch = app(AcademyLaunch::class);
        if ($launch->isOpen()) {
            $ready = Program::whereNotNull('programme_type')->whereNotNull('content_approved_at')->where('opening_at', '<=', now())->whereHas('lessons', fn ($q) => $q->where('status', 'published'))->get();
            foreach ($ready as $p) {
                if (in_array($p->state->value, ['draft', 'approved'], true)) {
                    $p->forceFill(['state' => 'registration_open'])->save();
                }
            }
            if ($ready->isNotEmpty()) {
                FounderSeat::whereNull('activated_at')->whereNull('cancelled_at')->update(['starts_at' => now(), 'activated_at' => now(), 'trial_ends_at' => now()->addMonthNoOverflow(), 'promotion_ends_at' => now()->addMonthsNoOverflow(13)]);
            }
        }
        if (config('academy.mail_ready')) {
            MiniBrief::whereNull('delivered_at')->limit(100)->get()->each(fn ($b) => DeliverMiniBrief::dispatch($b->id));
            MiniBrief::whereNotNull('submitted_at')->whereNull('feedback_delivered_at')->whereHas('review', fn ($q) => $q->where('status', 'approved_sent'))->limit(100)->get()->each(fn ($b) => DeliverMiniBrief::dispatch($b->id, true));
            FounderSeat::whereNotNull('activated_at')->whereNull('cancelled_at')->whereNull('reminder_sent_at')->whereBetween('trial_ends_at', [now(), now()->addDays(7)])->get()->each(fn ($s) => FounderReminder::dispatch($s->number));
        }
        $this->info('Academy schedule checked.');

        return self::SUCCESS;
    }
}
