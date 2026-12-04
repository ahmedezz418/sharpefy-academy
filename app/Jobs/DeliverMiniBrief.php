<?php

namespace App\Jobs;

use App\Models\MiniBrief;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class DeliverMiniBrief implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $briefId, public bool $feedback = false) {}

    public function uniqueId(): string
    {
        return $this->briefId.':'.(int) $this->feedback;
    }

    public function handle(): void
    {
        if (! config('academy.mail_ready') || in_array(config('mail.default'), ['log', 'array'])) {
            return;
        }
        $brief = MiniBrief::findOrFail($this->briefId);
        $field = $this->feedback ? 'feedback_delivered_at' : 'delivered_at';
        if ($brief->$field || ($this->feedback && $brief->review?->status !== 'approved_sent')) {
            return;
        }
        $locale = $brief->locale;
        $text = $this->feedback ? $brief->review->final_reply."\n\n".trans('academy.feedback_end', [], $locale) : config('mini-briefs.'.$brief->hub.'.mission.'.$locale);
        Mail::raw($text."\n\n".$brief->access_url."\n\nGet sharper.", function ($mail) use ($brief, $locale) {
            $mail->to($brief->email)->subject(trans('academy.brief_title', [], $locale).' · SHARPEFY Academy');
        });
        $brief->forceFill([$field => now()])->save();
    }
}
