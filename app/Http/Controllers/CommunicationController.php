<?php

namespace App\Http\Controllers;

use App\Models\CommunicationPreference;
use App\Models\Message;
use App\Services\CommunicationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CommunicationController extends Controller
{
    public function index(Request $r)
    {
        return Inertia::render('Messages', [
            'messages' => Message::where('user_id', $r->user()->id)->whereNotNull('in_app_at')->latest()->paginate(15)->through(fn ($m) => ['id' => $m->id, 'event' => $m->event, 'url' => $m->url, 'read_at' => $m->read_at, 'created_at' => $m->created_at, 'text' => app(\App\Services\NotificationTemplates::class)->render($m->event, $m->locale, $m->url)]),
            'preferences' => CommunicationPreference::where('user_id', $r->user()->id)->first(['channels', 'marketing']) ?? ['channels' => ['database', 'mail'], 'marketing' => false],
            'channels' => array_keys(array_filter(config('communication.channels'), fn ($c) => $c['enabled'])),
            'policyVersion' => config('communication.policy_version'),
        ]);
    }

    public function read(Request $r, Message $message, CommunicationService $s)
    {
        $this->authorize('update', $message);
        $s->markRead($message);

        return back();
    }

    public function preferences(Request $r, CommunicationService $s)
    {
        abort_if($r->user()->isChild(), 403);
        $d = $r->validate(['channels' => ['present', 'array', 'max:4'], 'channels.*' => ['string', 'distinct', Rule::in(array_keys(array_filter(config('communication.channels'), fn ($c) => $c['enabled'])))], 'marketing' => ['required', 'boolean'], 'policy_version' => ['required', Rule::in([config('communication.policy_version')])]]);
        $s->preferences($r->user(), $d);

        return back()->with('status', 'saved');
    }
}
