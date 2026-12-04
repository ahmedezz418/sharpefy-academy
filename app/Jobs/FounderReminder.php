<?php

namespace App\Jobs;

use App\Models\FounderSeat;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class FounderReminder implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $number) {}

    public function uniqueId(): string
    {
        return 'founder-'.$this->number;
    }

    public function handle(): void
    {
        $seat = FounderSeat::with('user')->findOrFail($this->number);
        if ($seat->reminder_sent_at || $seat->cancelled_at || ! config('academy.mail_ready') || in_array(config('mail.default'), ['log', 'array'])) {
            return;
        }
        $locale = in_array($seat->user->locale, ['fr', 'en']) ? $seat->user->locale : 'fr';
        Mail::raw(trans('academy.trial_until', [], $locale).': '.$seat->trial_ends_at->format('d/m/Y')."\n".trans('academy.founder_benefits', [], $locale)."\n".trans('academy.renewal', [], $locale)."\n".url('/'.$locale.'/founders'), fn ($m) => $m->to($seat->user->email)->subject('SHARPEFY Academy · '.trans('academy.founders', [], $locale)));
        $seat->update(['reminder_sent_at' => now()]);
    }
}
