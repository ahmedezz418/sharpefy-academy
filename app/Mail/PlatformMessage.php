<?php

namespace App\Mail;

use App\Models\Message;
use Illuminate\Mail\Mailable;

class PlatformMessage extends Mailable
{
    public function __construct(public Message $messageRecord) {}

    public function build(): static
    {
        $m = $this->messageRecord;
        $text = app(\App\Services\NotificationTemplates::class)->render($m->event, $m->locale, url($m->url));
        return $this->subject($text['subject'])->html('<!doctype html><html lang="'.e($m->locale).'" dir="'.($m->locale === 'ar' ? 'rtl' : 'ltr').'"><body><h1>'.e($text['subject']).'</h1><p>'.nl2br(e($text['body'])).'</p><a href="'.e(url($m->url)).'">'.e(__('communication.open', [], $m->locale)).'</a></body></html>')->locale($m->locale);
    }
}
